package winsys

import (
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
