//go:build !windows

package winsys

import (
	"errors"
	"os"
	"os/exec"
	"path/filepath"
)

// The launcher runs on Windows only; these stand in elsewhere so the packages build and test on the development
// machine.

var errNotWindows = errors.New("autoservice.exe runs on Windows 10 / 11 only")

// ErrDeclined: the person said no to the UAC prompt.
var ErrDeclined = errors.New("the administrator's permission was not given")

func SetupConsole()                {}
func hide(*exec.Cmd)               {}
func CheckOS() (string, error)     { return "", errNotWindows }
func WSLReady() bool               { return false }
func InstallWSL() error            { return errNotWindows }
func DockerDesktopPath() string    { return "" }
func StartDockerDesktop() error    { return errNotWindows }
func VerifyInstaller(string) error { return errNotWindows }
func InstallDocker(string) error   { return errNotWindows }
func OpenBrowser(string) error     { return errNotWindows }
func TempDir() string              { return filepath.Join(os.TempDir(), "autoservice") }
func FindDocker() (string, bool) {
	p, err := exec.LookPath("docker")
	return p, err == nil
}
