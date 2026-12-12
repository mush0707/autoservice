//go:build windows

package winsys

import (
	"errors"
	"fmt"
	"os"
	"os/exec"
	"path/filepath"
	"strconv"
	"strings"
	"syscall"

	"golang.org/x/sys/windows"
	"golang.org/x/sys/windows/registry"
)

// SetupConsole switches the console to UTF-8, so every line prints as written (the texts are ASCII since D-AS-54).
func SetupConsole() {
	_ = windows.SetConsoleOutputCP(65001)
	_ = windows.SetConsoleCP(65001)
}

// hide keeps a helper (PowerShell, docker info) from flashing a window of its own.
func hide(c *exec.Cmd) {
	if c.SysProcAttr == nil {
		c.SysProcAttr = &syscall.SysProcAttr{}
	}
	c.SysProcAttr.HideWindow = true
}

// CheckOS refuses what Docker Desktop cannot run on: not 64-bit x86, or a build before MinBuild.
func CheckOS() (string, error) {
	arch := os.Getenv("PROCESSOR_ARCHITEW6432")
	if arch == "" {
		arch = os.Getenv("PROCESSOR_ARCHITECTURE")
	}
	if !strings.EqualFold(arch, "AMD64") {
		return "", fmt.Errorf("the processor is %s; 64-bit x86 (AMD64) is needed", arch)
	}
	k, err := registry.OpenKey(registry.LOCAL_MACHINE, `SOFTWARE\Microsoft\Windows NT\CurrentVersion`, registry.QUERY_VALUE)
	if err != nil {
		return "", err
	}
	defer k.Close()
	b, _, err := k.GetStringValue("CurrentBuildNumber")
	if err != nil {
		return "", err
	}
	build, err := strconv.Atoi(b)
	if err != nil {
		return "", err
	}
	name, _, _ := k.GetStringValue("ProductName")
	label := fmt.Sprintf("%s (build %d)", name, build)
	if build >= 22000 {
		// ProductName still says «Windows 10» on Windows 11
		label = fmt.Sprintf("Windows 11 (build %d)", build)
	}
	if !SupportedBuild(build) {
		return label, fmt.Errorf("%s is older than Windows 10 22H2 (build %d)", label, MinBuild)
	}
	return label, nil
}

// WSLReady says whether WSL answers (`wsl --status` exits 0 once WSL 2 is installed).
func WSLReady() bool {
	c := exec.Command("wsl.exe", "--status")
	hide(c)
	return c.Run() == nil
}

// InstallWSL installs WSL 2 without a distribution, through UAC; Windows restarts after it.
func InstallWSL() error { return runElevated("wsl.exe", []string{"--install", "--no-distribution"}) }

func programFiles() string {
	if p := os.Getenv("ProgramW6432"); p != "" {
		return p
	}
	if p := os.Getenv("ProgramFiles"); p != "" {
		return p
	}
	return `C:\Program Files`
}

// FindDocker returns docker.exe: on PATH, or where Docker Desktop puts it.
func FindDocker() (string, bool) {
	if p, err := exec.LookPath("docker"); err == nil {
		return p, true
	}
	p := filepath.Join(programFiles(), "Docker", "Docker", "resources", "bin", "docker.exe")
	if _, err := os.Stat(p); err == nil {
		return p, true
	}
	return "", false
}

// DockerDesktopPath is Docker Desktop's program.
func DockerDesktopPath() string {
	return filepath.Join(programFiles(), "Docker", "Docker", "Docker Desktop.exe")
}

// StartDockerDesktop starts Docker Desktop (it brings the engine up in a minute or two).
func StartDockerDesktop() error {
	p := DockerDesktopPath()
	if _, err := os.Stat(p); err != nil {
		return fmt.Errorf("Docker Desktop is not at %s", p)
	}
	return exec.Command(p).Start()
}

// VerifyInstaller checks the downloaded installer's Authenticode signature: valid, by Docker Inc.
func VerifyInstaller(path string) error {
	c := exec.Command("powershell.exe", "-NoProfile", "-NonInteractive", "-Command", SignatureScript(path))
	hide(c)
	out, err := c.Output()
	if err != nil {
		return fmt.Errorf("%w: reading the signature: %v", ErrCannotCheck, err)
	}
	return CheckSignature(ParseSignatureOutput(string(out)))
}

// InstallDocker runs the checked installer through UAC and waits for it.
func InstallDocker(installer string) error { return runElevated(installer, DockerInstallArgs) }

// ErrDeclined: the person said no to the UAC prompt.
var ErrDeclined = errors.New("the administrator's permission was not given")

func runElevated(exe string, args []string) error {
	c := exec.Command("powershell.exe", "-NoProfile", "-NonInteractive", "-Command", ElevatedScript(exe, args))
	hide(c)
	var stderr strings.Builder
	c.Stderr = &stderr
	err := c.Run()
	var ee *exec.ExitError
	if errors.As(err, &ee) {
		switch ee.ExitCode() {
		case 1223:
			return ErrDeclined
		case ExitCouldNotStart:
			return fmt.Errorf("%s could not be started (%s)", filepath.Base(exe), strings.TrimSpace(stderr.String()))
		case 3010: // ERROR_SUCCESS_REBOOT_REQUIRED
			return nil
		}
		return fmt.Errorf("%s exited with %d", filepath.Base(exe), ee.ExitCode())
	}
	return err
}

// OpenBrowser opens url in the default browser.
func OpenBrowser(url string) error {
	return exec.Command("rundll32.exe", "url.dll,FileProtocolHandler", url).Start()
}

// TempDir is where the installer is downloaded.
func TempDir() string { return filepath.Join(os.TempDir(), "autoservice") }
