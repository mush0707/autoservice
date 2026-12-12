package winsys

import (
	"context"
	"crypto/sha256"
	"encoding/hex"
	"net/http"
	"net/http/httptest"
	"os"
	"path/filepath"
	"strconv"
	"strings"
	"testing"
)

func TestSupportedBuild(t *testing.T) {
	for b, want := range map[int]bool{17763: false, 19044: false, 19045: true, 22000: true, 26100: true} {
		if SupportedBuild(b) != want {
			t.Errorf("build %d: %v", b, !want)
		}
	}
}

func TestElevatedScript(t *testing.T) {
	s := ElevatedScript(`C:\Users\O'Neil\Docker Desktop Installer.exe`, DockerInstallArgs)
	for _, want := range []string{
		`-FilePath 'C:\Users\O''Neil\Docker Desktop Installer.exe'`,
		`-ArgumentList 'install','--quiet','--accept-license','--backend=wsl-2'`,
		`-Verb RunAs -Wait -PassThru`, `NativeErrorCode -eq 1223) { exit 1223 }`, `exit 9009`, `exit $p.ExitCode`,
	} {
		if !strings.Contains(s, want) {
			t.Errorf("script lacks %q:\n%s", want, s)
		}
	}
	if got := PSQuote("a\u2019b'c"); got != "'a\u2019\u2019b''c'" {
		t.Errorf("PSQuote = %s", got)
	}
	if strings.Contains(ElevatedScript("wsl.exe", nil), "ArgumentList") {
		t.Error("an empty argument list written")
	}
}

func TestCheckSignature(t *testing.T) {
	ok := "CN=Docker Inc, O=Docker Inc, L=San Francisco, S=California, C=US"
	if err := CheckSignature("Valid", ok); err != nil {
		t.Fatalf("Docker's signature refused: %v", err)
	}
	if err := CheckSignature("Valid", `CN="Docker, Inc.", O="Docker, Inc.", C=US`); err != nil {
		t.Fatalf("Docker's quoted subject refused: %v", err)
	}
	for _, c := range [][2]string{
		{"NotSigned", ""},
		{"HashMismatch", ok},
		{"Valid", "CN=Evil Corp, O=Evil Corp"},
		{"Valid", "CN=Docker Inc, O=Docker Incorporated Fake"},
		{"Valid", "O=NotDocker Inc"},
		{"Valid", `CN="Evil, O=Docker Inc", O=Evil`},
		{"Valid", "O=Docker Inc, O=Evil"},
		{"Valid", ""},
	} {
		if err := CheckSignature(c[0], c[1]); err == nil {
			t.Errorf("accepted %q / %q", c[0], c[1])
		}
	}
	st, sub := ParseSignatureOutput("Valid\r\n" + ok + "\r\n")
	if st != "Valid" || sub != ok {
		t.Fatalf("parse %q %q", st, sub)
	}
}

func TestDownload(t *testing.T) {
	body := strings.Repeat("docker", 1000)
	srv := httptest.NewTLSServer(http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
		w.Header().Set("Content-Length", strconv.Itoa(len(body)))
		w.Write([]byte(body))
	}))
	defer srv.Close()
	http.DefaultTransport = srv.Client().Transport // trust the test server's certificate
	dir := t.TempDir()
	p := filepath.Join(dir, "i.exe")
	calls := 0
	sum, err := Download(context.Background(), srv.URL, p, func(done, total int64) { calls++ })
	if err != nil {
		t.Fatal(err)
	}
	want := sha256.Sum256([]byte(body))
	if sum != hex.EncodeToString(want[:]) {
		t.Fatalf("sum %s", sum)
	}
	if b, _ := os.ReadFile(p); string(b) != body || calls == 0 || calls > 10 {
		t.Fatalf("file %d bytes, %d progress calls", len(b), calls)
	}

	if _, err := Download(context.Background(), "http://example.com/x.exe", filepath.Join(dir, "plain"), nil); err == nil {
		t.Fatal("plain HTTP accepted")
	}
	missing := httptest.NewTLSServer(http.NotFoundHandler())
	defer missing.Close()
	http.DefaultTransport = missing.Client().Transport
	if _, err := Download(context.Background(), missing.URL, filepath.Join(dir, "m"), nil); err == nil {
		t.Fatal("a 404 accepted")
	}
	if _, err := os.Stat(filepath.Join(dir, "m")); err == nil {
		t.Fatal("a file left after a failed download")
	}
}
