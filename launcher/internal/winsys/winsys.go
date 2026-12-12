// Package winsys is what the launcher asks of Windows (AS-025, B-LAUNCH-2, -3): the version, WSL 2, Docker Desktop —
// found, downloaded from Docker's own address, its signature checked, installed with the person's consent (UAC) — the
// browser and the console. The pure parts live here and are tested on any system; the calls are in winsys_windows.go.
package winsys

import (
	"context"
	"crypto/sha256"
	"encoding/hex"
	"fmt"
	"io"
	"net/http"
	"os"
	"os/exec"
	"regexp"
	"strconv"
	"strings"
	"time"
)

// MinBuild is the oldest Windows Docker Desktop supports: Windows 10 22H2 (build 19045); Windows 11 is 22000 and up.
const MinBuild = 19045

// DockerInstallerURL is Docker's own address of the latest Docker Desktop for Windows on x64.
const DockerInstallerURL = "https://desktop.docker.com/win/main/amd64/Docker%20Desktop%20Installer.exe"

// DockerInstallArgs install Docker Desktop silently on WSL 2, its license accepted by the person's consent.
var DockerInstallArgs = []string{"install", "--quiet", "--accept-license", "--backend=wsl-2"}

// SupportedBuild says whether a Windows build can run Docker Desktop.
func SupportedBuild(build int) bool { return build >= MinBuild }

// psSingleQuotes are the characters PowerShell reads as a single quote: ' and the typographic ‘ ’ ‚ ‛.
var psSingleQuotes = strings.NewReplacer("'", "''", "\u2018", "\u2018\u2018", "\u2019", "\u2019\u2019", "\u201a", "\u201a\u201a", "\u201b", "\u201b\u201b")

// PSQuote quotes a string for PowerShell as a literal (single quotes; each of PowerShell's single quotes doubled).
func PSQuote(s string) string { return "'" + psSingleQuotes.Replace(s) + "'" }

// ExitCouldNotStart is ElevatedScript's exit code when Start-Process failed for another reason than a refused UAC
// prompt (a missing file, a policy, an antivirus); the reason goes to stderr.
const ExitCouldNotStart = 9009

// ElevatedScript is the PowerShell that runs exe with args through UAC («Run as administrator»), waits and exits with
// its exit code; a refused UAC prompt (the Win32 error 1223, ERROR_CANCELLED, anywhere in the exception's chain) exits
// 1223, any other failure to start exits ExitCouldNotStart.
func ElevatedScript(exe string, args []string) string {
	quoted := make([]string, len(args))
	for i, a := range args {
		quoted[i] = PSQuote(a)
	}
	argList := ""
	if len(quoted) > 0 {
		argList = " -ArgumentList " + strings.Join(quoted, ",")
	}
	return "$ErrorActionPreference='Stop'; try { $p = Start-Process -FilePath " + PSQuote(exe) + argList +
		" -Verb RunAs -Wait -PassThru } catch { $e = $_.Exception; while ($e) { if ($e.NativeErrorCode -eq 1223) { exit 1223 }; $e = $e.InnerException }; [Console]::Error.WriteLine($_.ToString()); exit " + strconv.Itoa(ExitCouldNotStart) + " }; exit $p.ExitCode"
}

// SignatureScript prints a file's Authenticode status and its signer's subject, one per line.
func SignatureScript(path string) string {
	return "$s = Get-AuthenticodeSignature -LiteralPath " + PSQuote(path) +
		"; Write-Output $s.Status.ToString(); Write-Output $s.SignerCertificate.Subject"
}

var dockerOrg = regexp.MustCompile(`(?i)^Docker,?\s+Inc\.?$`)

// SplitDN reads a distinguished name («CN=…, O="Docker, Inc.", C=US») into its attributes, honouring quoted values —
// a comma or an «O=» inside quotes is part of a value, never an attribute of its own.
func SplitDN(dn string) map[string][]string {
	out := map[string][]string{}
	var parts []string
	var cur strings.Builder
	quoted := false
	for _, r := range dn {
		switch {
		case r == '"':
			quoted = !quoted
			cur.WriteRune(r)
		case r == ',' && !quoted:
			parts = append(parts, cur.String())
			cur.Reset()
		default:
			cur.WriteRune(r)
		}
	}
	parts = append(parts, cur.String())
	for _, p := range parts {
		k, v, ok := strings.Cut(strings.TrimSpace(p), "=")
		if !ok {
			continue
		}
		v = strings.TrimSpace(v)
		if len(v) >= 2 && v[0] == '"' && v[len(v)-1] == '"' {
			v = v[1 : len(v)-1]
		}
		k = strings.ToUpper(strings.TrimSpace(k))
		out[k] = append(out[k], v)
	}
	return out
}

// CheckSignature accepts only a valid signature whose signer's organisation is exactly Docker Inc (the installer is
// checked before it runs, B-LAUNCH-3).
func CheckSignature(status, subject string) error {
	if strings.TrimSpace(status) != "Valid" {
		return fmt.Errorf("the installer's signature is %q, not Valid", strings.TrimSpace(status))
	}
	orgs := SplitDN(strings.TrimSpace(subject))["O"]
	if len(orgs) != 1 || !dockerOrg.MatchString(orgs[0]) {
		return fmt.Errorf("the installer is signed by %q, not Docker Inc", strings.TrimSpace(subject))
	}
	return nil
}

// ParseSignatureOutput splits SignatureScript's two lines.
func ParseSignatureOutput(out string) (status, subject string) {
	lines := strings.Split(strings.ReplaceAll(strings.TrimSpace(out), "\r\n", "\n"), "\n")
	if len(lines) > 0 {
		status = strings.TrimSpace(lines[0])
	}
	if len(lines) > 1 {
		subject = strings.TrimSpace(lines[1])
	}
	return status, subject
}

// Download fetches url into path over HTTPS only, saying the progress every tenth, and returns the file's SHA-256
// (for the log). A broken download leaves no file.
func Download(ctx context.Context, url, path string, progress func(done, total int64)) (string, error) {
	if !strings.HasPrefix(url, "https://") {
		return "", fmt.Errorf("refusing a download over plain HTTP: %s", url)
	}
	req, err := http.NewRequestWithContext(ctx, http.MethodGet, url, nil)
	if err != nil {
		return "", err
	}
	client := &http.Client{Timeout: 60 * time.Minute, CheckRedirect: func(r *http.Request, via []*http.Request) error {
		if r.URL.Scheme != "https" {
			return fmt.Errorf("redirected to plain HTTP: %s", r.URL)
		}
		if len(via) > 10 {
			return fmt.Errorf("too many redirects")
		}
		return nil
	}}
	resp, err := client.Do(req)
	if err != nil {
		return "", err
	}
	defer resp.Body.Close()
	if resp.StatusCode != http.StatusOK {
		return "", fmt.Errorf("GET %s: HTTP %d", url, resp.StatusCode)
	}
	f, err := os.Create(path)
	if err != nil {
		return "", err
	}
	h := sha256.New()
	pw := &progressWriter{total: resp.ContentLength, report: progress}
	_, err = io.Copy(io.MultiWriter(f, h, pw), resp.Body)
	if cerr := f.Close(); err == nil {
		err = cerr
	}
	if err != nil {
		os.Remove(path)
		return "", err
	}
	return hex.EncodeToString(h.Sum(nil)), nil
}

type progressWriter struct {
	done, total int64
	lastTenth   int64
	report      func(done, total int64)
}

func (p *progressWriter) Write(b []byte) (int, error) {
	p.done += int64(len(b))
	if p.report != nil && p.total > 0 {
		if tenth := p.done * 10 / p.total; tenth > p.lastTenth {
			p.lastTenth = tenth
			p.report(p.done, p.total)
		}
	}
	return len(b), nil
}

// DockerReady says whether the Docker engine answers (`docker info`).
func DockerReady(ctx context.Context, docker string) bool {
	ctx, cancel := context.WithTimeout(ctx, 20*time.Second)
	defer cancel()
	c := exec.CommandContext(ctx, docker, "info", "--format", "{{.ServerVersion}}")
	hide(c)
	return c.Run() == nil
}

// WaitDocker polls DockerReady until it answers or max passes.
func WaitDocker(ctx context.Context, docker string, max time.Duration) bool {
	deadline := time.Now().Add(max)
	for {
		if DockerReady(ctx, docker) {
			return true
		}
		if time.Now().After(deadline) {
			return false
		}
		select {
		case <-ctx.Done():
			return false
		case <-time.After(3 * time.Second):
		}
	}
}
