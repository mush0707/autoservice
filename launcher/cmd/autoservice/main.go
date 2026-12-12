// Command autoservice is the car service's Windows launcher (AS-025, D-AS-47, -49; program/design/behaviours.md
// § 19, B-LAUNCH): a double-click checks Windows, installs WSL 2 and Docker Desktop when missing (with the person's
// consent), brings the application and its database up in containers, opens it in the browser, carries the update
// from GitHub and tells trennity the install's version and state.
//
// Beside the .exe: app/ (the project, a checkout of main), autoservice.env (written on the first run), launcher.json
// (trennity's address and token), launcher-state.json, version.txt (the zip's version), launcher.log.
package main

import (
	"context"
	"errors"
	"fmt"
	"net"
	"os"
	"path/filepath"
	"runtime"
	"strings"
	"time"

	"autoservice/launcher/internal/compose"
	"autoservice/launcher/internal/envfile"
	"autoservice/launcher/internal/secret"
	"autoservice/launcher/internal/source"
	"autoservice/launcher/internal/state"
	"autoservice/launcher/internal/trennity"
	"autoservice/launcher/internal/update"
	"autoservice/launcher/internal/version"
	"autoservice/launcher/internal/winsys"
)

// launcherVersion is set at packaging by bin/package-zip.sh (-ldflags -X); the deploy key comes from package secret.
var launcherVersion = "dev"

const (
	repository = "git@github.com:mush0707/autoservice.git"
	// singleInstance is a local port held while a launcher runs: a second double-click finds it taken.
	singleInstance = "127.0.0.1:47831"
)

type launcher struct {
	con      *console
	root     string
	cfg      state.Config
	st       state.State
	stack    compose.Stack
	git      source.Git
	trennity trennity.Client
	once     trennity.Once
	appURL   string
	osLabel  string
}

func main() {
	winsys.SetupConsole()
	exe, err := os.Executable()
	if err != nil {
		fmt.Println(err)
		os.Exit(1)
	}
	root := filepath.Dir(exe)
	con := newConsole(filepath.Join(root, state.LogFile))
	code := run(con, root)
	if code != 0 {
		con.pause()
	}
	os.Exit(code)
}

func run(con *console, root string) int {
	con.say(txtTitle, launcherVersion)
	lock, err := net.Listen("tcp", singleInstance)
	if err != nil {
		con.say(txtAlreadyRunning)
		return 1
	}
	defer lock.Close()

	l := &launcher{con: con, root: root}
	ctx := context.Background()
	if code, done := l.prepare(ctx); done {
		return code
	}
	l.start(ctx)
	l.menu(ctx)
	return 0
}

func (l *launcher) path(name string) string { return filepath.Join(l.root, name) }

// prepare checks Windows, WSL 2 and Docker (B-LAUNCH-2, -3) and loads the launcher's files; done is true when the run
// must end here (a restart, a refusal, a failure).
func (l *launcher) prepare(ctx context.Context) (int, bool) {
	label, err := winsys.CheckOS()
	if err != nil {
		l.con.say(txtOSBad, err)
		return 1, true
	}
	l.osLabel = label
	l.con.say(txtOS, label)

	if l.cfg, err = state.LoadConfig(l.path(state.ConfigFile)); err != nil {
		l.con.say("%v", err)
		return 1, true
	}
	var first bool
	if l.st, first, err = state.Load(l.path(state.StateFile)); err != nil {
		l.con.say(txtStateBroken, err)
		return 1, true
	}
	if first {
		l.save()
	}

	if !winsys.WSLReady() {
		l.con.say(txtWSLMissing)
		if !yes(l.con.ask(txtWSLAsk)) {
			l.con.say(txtNotInstalled)
			return 1, true
		}
		l.con.say(txtWSLInstall)
		if err := winsys.InstallWSL(); err != nil {
			return l.installFailed(err), true
		}
		l.st.RestartPending = true
		l.save()
		l.con.say(txtRestart)
		l.con.pause()
		return 0, true
	}

	docker, ok := winsys.FindDocker()
	if !ok {
		l.con.say(txtDockerMiss)
		if !yes(l.con.ask(txtDockerAsk)) {
			l.con.say(txtNotInstalled)
			return 1, true
		}
		if err := l.installDocker(ctx); err != nil {
			return l.installFailed(err), true
		}
		l.st.RestartPending = true
		l.save()
		l.con.say(txtRestart)
		l.con.pause()
		return 0, true
	}

	if !winsys.DockerReady(ctx, docker) {
		l.con.say(txtDockerStart)
		if err := winsys.StartDockerDesktop(); err != nil {
			l.con.note("start Docker Desktop: %v", err)
		}
		if !winsys.WaitDocker(ctx, docker, 4*time.Minute) {
			l.con.say(txtDockerNoStart)
			return 1, true
		}
	}
	l.con.say(txtDockerReady)
	if l.st.RestartPending {
		l.st.RestartPending = false
		l.save()
	}

	l.stack = compose.Stack{Docker: docker, Dir: l.path(state.AppDir), EnvFile: l.path(state.EnvFile), Out: l.con.stream(),
		HealthMax: 3 * time.Minute}
	if _, err := os.Stat(l.path(state.EnvFile)); errors.Is(err, os.ErrNotExist) && l.stack.DataVolumeExists(ctx) {
		// a new password would never open the database made with the lost one (B-LAUNCH-4)
		l.con.say(txtEnvLost)
		return 1, true
	}
	created, err := envfile.Ensure(l.path(state.EnvFile), nil)
	if err != nil {
		l.con.say("%v", err)
		return 1, true
	}
	if created {
		l.con.say(txtEnvWritten)
	}
	env, _ := envfile.Read(l.path(state.EnvFile))
	port := env["APP_PORT"]
	if port == "" {
		port = "8000"
	}
	l.appURL = "http://localhost:" + port
	host := env["APP_BIND"]
	switch host {
	case "", "0.0.0.0", "::":
		if host != "" {
			l.con.say(txtOpenNetwork)
		}
		host = "127.0.0.1"
	default:
		if host != "127.0.0.1" && host != "localhost" {
			l.con.say(txtOpenNetwork)
			l.appURL = "http://" + host + ":" + port
		}
	}
	l.stack.HealthURL = "http://" + net.JoinHostPort(host, port) + "/up"
	l.git = source.Git{Dir: l.path(state.AppDir), URL: repository}
	if l.cfg.Repository != "" {
		l.git.URL = l.cfg.Repository
	}
	l.git.Key = secret.DeployKey()
	l.trennity = trennity.Client{Base: l.cfg.TrennityURL, Token: l.cfg.Token, InstallID: l.st.InstallID}
	l.once.Say = func(err error) {
		if errors.Is(err, trennity.ErrNotConfigured) {
			l.con.say(txtTrennityOff)
		} else {
			l.con.say(txtTrennityDown, err)
		}
	}

	if l.st.Current.IsZero() {
		l.st.Current = l.knownVersion()
		l.save()
	}
	if !l.st.UpdatingFrom.IsZero() {
		// the window was closed during an update: back to the version it started from (B-LAUNCH-9)
		l.con.say(txtUpdateInterrupted, l.st.UpdatingFrom)
		if err := l.git.Checkout(ctx, l.st.UpdatingFrom.Commit); err != nil {
			l.con.note("files back to %s: %v", l.st.UpdatingFrom, err)
		}
		l.st.Current = l.st.UpdatingFrom
		l.st.UpdatingFrom = version.Version{}
		l.save()
	}
	return 0, false
}

// knownVersion is the checkout's head, else the zip's version.txt (B-LAUNCH-10).
func (l *launcher) knownVersion() version.Version {
	if v, ok, err := l.git.Head(); err == nil && ok {
		return v
	}
	v, err := version.ReadRevision(l.path(state.RevisionFile))
	if err != nil {
		l.con.say(txtNoVersion)
		l.con.note("version.txt: %v", err)
	}
	return v
}

func (l *launcher) installFailed(err error) int {
	if errors.Is(err, errSaid) {
		return 1
	}
	if errors.Is(err, winsys.ErrDeclined) {
		l.con.say(txtDeclined)
	} else {
		l.con.say(txtInstallFail, err)
	}
	return 1
}

// installDocker downloads Docker Desktop from Docker's address, resuming a dropped connection (B-LAUNCH-3, AS-028),
// checks its signature on the complete file and runs it through UAC.
func (l *launcher) installDocker(ctx context.Context) error {
	dir := winsys.TempDir()
	if err := os.MkdirAll(dir, 0o700); err != nil {
		return err
	}
	path := filepath.Join(dir, "Docker Desktop Installer.exe")
	l.con.say(txtDownloading)
	sum, err := winsys.Download(ctx, winsys.DockerInstallerURL, path, winsys.DownloadOptions{
		Progress: func(done, total int64) { l.con.say(txtProgress, done*100/total, done>>20, total>>20) },
		Resumed: func(done, total int64) {
			if total > 0 {
				l.con.say(txtResuming, done*100/total, done>>20, total>>20)
			}
		},
		Retry: func(r winsys.Retry) {
			l.con.note("download: %v", r.Err)
			secs := int(r.Wait / time.Second)
			if r.Total > 0 {
				l.con.say(txtRetryAt, r.Done*100/r.Total, secs, r.N, r.Of)
			} else {
				l.con.say(txtRetry, secs, r.N, r.Of)
			}
		},
		Check: func(p string) error {
			l.con.say(txtVerifying)
			return winsys.VerifyInstaller(p)
		},
		Recheck: func(err error) { l.con.say(txtRedownload, err) },
	})
	switch {
	case errors.Is(err, winsys.ErrGaveUp):
		l.con.note("download: %v", err)
		l.con.say(txtDownloadFail)
		return errSaid
	case errors.Is(err, winsys.ErrCheckFailed):
		l.con.note("download: %v", err)
		l.con.say(txtBadInstaller, err)
		return errSaid
	case errors.Is(err, winsys.ErrCannotCheck), ctx.Err() != nil:
		return err
	case err != nil: // refused for good (an HTTP 4xx, a redirect to plain HTTP, the disk): no retry mends it
		l.con.note("download: %v", err)
		l.con.say(txtDownloadNo, err)
		return errSaid
	}
	l.con.note("Docker Desktop installer sha256 %s", sum)
	l.con.say(txtInstalling)
	if err := winsys.InstallDocker(path); err != nil {
		winsys.KeepForNextRun(path) // a refused UAC prompt or a failed install does not cost the download
		return err
	}
	winsys.Discard(path)
	return nil
}

// errSaid: the failure was already said in full; installFailed adds nothing.
var errSaid = errors.New("said")

func (l *launcher) tag() string { return l.st.Current.Tag() }

func (l *launcher) save() {
	if err := state.Save(l.path(state.StateFile), l.st); err != nil {
		l.con.note("save state: %v", err)
	}
}

func (l *launcher) fail(err error) {
	l.st.LastError = err.Error()
	l.save()
}

// start brings the app up (B-LAUNCH-6): up, health, migrations, the seed on the first run only, the access sync, the demo
// data once (B-DEMO-8); then
// the browser and trennity.
func (l *launcher) start(ctx context.Context) {
	if err := l.bringUp(ctx); err != nil {
		l.con.say(txtStartFail, err)
		l.con.say(txtStartHint)
		l.fail(err)
		l.report(ctx, "start")
		return
	}
	l.st.LastError = ""
	l.save()
	l.con.say(txtRunning, l.st.Current)
	l.open()
	l.report(ctx, "start")
	l.offer(ctx)
}

func (l *launcher) bringUp(ctx context.Context) error {
	tag := l.tag()
	if !l.st.Seeded {
		l.con.say(txtFirstBuild)
	}
	l.con.say(txtStarting)
	if err := l.stack.Up(ctx, tag); err != nil {
		return err
	}
	l.con.say(txtWaiting)
	if err := l.stack.Healthy(ctx); err != nil {
		return err
	}
	l.con.say(txtMigrating)
	if err := l.stack.Migrate(ctx, tag); err != nil {
		return err
	}
	if !l.st.Seeded {
		has, err := l.stack.HasData(ctx, tag)
		if err != nil {
			return err
		}
		if !has {
			// B-DEMO-8: planned before the seed, so a window closed in between still loads the demo at the next start
			l.st.PlanDemo()
			l.save()
			l.con.say(txtSeeding)
			if err := l.stack.Seed(ctx, tag); err != nil {
				return err
			}
		}
		l.st.Seeded = true
		l.save()
	}
	if err := l.stack.SyncAccess(ctx, tag); err != nil {
		return err
	}
	l.loadDemo(ctx, tag)
	return nil
}

// loadDemo loads the demo data once (D-AS-53, B-DEMO-8): a failure is said and the app runs on; the next start tries again.
func (l *launcher) loadDemo(ctx context.Context, tag string) {
	if !l.st.DemoDue() {
		return
	}
	l.con.say(txtDemoLoading)
	if err := l.stack.SeedDemo(ctx, tag); err != nil {
		l.con.say(txtDemoFail, err)
		return
	}
	l.st.DemoLoaded()
	l.save()
}

func (l *launcher) open() {
	if err := winsys.OpenBrowser(l.appURL); err != nil {
		l.con.say(txtOpenBrowserNo, l.appURL)
		return
	}
	l.con.say(txtOpened, l.appURL)
}

// offer asks trennity for the latest version and says when it is newer (B-LAUNCH-11).
func (l *launcher) offer(ctx context.Context) {
	ctx, cancel := context.WithTimeout(ctx, 10*time.Second)
	defer cancel()
	rel, err := l.trennity.Latest(ctx)
	if err != nil {
		l.once.Report(err)
		return
	}
	if version.Newer(rel.AsVersion(), l.st.Current) {
		// asked at the start and after an update: a version newer still is said again
		l.con.say(txtNewVersion, rel.AsVersion())
		if notes := strings.TrimSpace(rel.Notes); notes != "" {
			l.con.say(txtNewNotes, notes)
		}
	}
}

// report sends the heartbeat (B-LAUNCH-11); a failure is said once a run, never stops the launcher.
func (l *launcher) report(ctx context.Context, event string) {
	ctx, cancel := context.WithTimeout(ctx, 15*time.Second)
	defer cancel()
	if !l.trennity.Enabled() {
		l.once.Report(trennity.ErrNotConfigured)
		return
	}
	containers, err := l.stack.PS(ctx, l.tag())
	if err != nil {
		l.con.note("compose ps: %v", err)
	}
	var lastErr *string
	if l.st.LastError != "" {
		e := l.st.LastError
		lastErr = &e
	}
	l.once.Report(l.trennity.Heartbeat(ctx, trennity.Beat{
		InstallID: l.st.InstallID, Version: l.st.Current.String(), Number: l.st.Current.Number, Commit: l.st.Current.Commit,
		Launcher: launcherVersion, OS: l.osLabel + " " + runtime.GOARCH, Containers: containers, LastError: lastErr, Event: event,
	}))
}

func (l *launcher) menu(ctx context.Context) {
	for {
		l.con.say(txtMenu)
		switch l.con.ask(txtChoose) {
		case "1":
			l.menuOpen(ctx)
		case "2":
			l.menuUpdate(ctx)
		case "3":
			l.menuStop(ctx)
		case "4":
			if err := l.stack.Logs(ctx, l.tag(), 200, l.con.out); err != nil {
				l.con.say(txtLogsFail, err)
			}
		case "":
		case "5":
			l.con.say(txtBye, l.appURL)
			l.report(ctx, "exit")
			return
		default:
			l.con.say(txtWrong)
		}
	}
}

func (l *launcher) menuOpen(ctx context.Context) {
	quick, cancel := context.WithTimeout(ctx, 3*time.Second)
	healthy := compose.WaitHTTP(quick, l.stack.HealthURL, 3*time.Second, time.Second) == nil
	cancel()
	if !healthy {
		if err := l.bringUp(ctx); err != nil {
			l.con.say(txtStartFail, err)
			l.con.say(txtStartHint)
			l.fail(err)
			return
		}
		l.st.LastError = ""
		l.save()
	}
	l.open()
}

func (l *launcher) menuStop(ctx context.Context) {
	if err := l.stack.Stop(ctx, l.tag()); err != nil {
		l.con.say(txtStopFail, err)
		return
	}
	l.con.say(txtStopped)
	l.report(ctx, "stop")
}

// menuUpdate is «Թարմացնել» (B-LAUNCH-8, -9).
func (l *launcher) menuUpdate(ctx context.Context) {
	if len(l.git.Key) == 0 && l.cfg.Repository == "" {
		l.con.say(txtUpdateOff)
		return
	}
	l.con.say(txtUpdateFetch)
	if !l.st.Current.IsZero() {
		l.st.UpdatingFrom = l.st.Current
		l.save()
	}
	res := update.Run(ctx, l.git, &announcing{Stack: l.stack, l: l}, l.st.Current)
	l.st.UpdatingFrom = version.Version{}
	switch {
	case res.UpToDate:
		l.save()
		l.con.say(txtUpToDate, l.st.Current)
		return
	case res.Err != nil:
		l.con.say(txtUpdateFail, res.Error())
		l.fail(errors.New(res.Error()))
		// the failed version's image is not kept: two images only, the running and the previous (B-LAUNCH-9)
		if !res.To.IsZero() && res.Failed >= update.StepBuild && !version.Same(res.To, l.st.Current) && !version.Same(res.To, l.st.Previous) {
			if err := l.stack.RemoveImage(context.WithoutCancel(ctx), res.To.Tag()); err != nil {
				l.con.note("remove image %s: %v", res.To.Tag(), err)
			}
		}
		l.report(ctx, "update_failed")
		return
	}
	drop := l.st.Advance(res.To)
	l.st.LastError = ""
	l.save()
	if err := l.stack.SyncAccess(ctx, l.tag()); err != nil {
		l.con.note("access sync after the update: %v", err)
	}
	if drop != "" {
		if err := l.stack.RemoveImage(ctx, drop); err != nil {
			l.con.note("remove image %s: %v", drop, err)
		}
	}
	l.con.say(txtUpdated, l.st.Current)
	l.report(ctx, "update")
	l.offer(ctx)
}

// announcing says the update's start once main is fetched (the build is where the minutes go).
type announcing struct {
	compose.Stack
	l *launcher
}

func (a *announcing) Build(ctx context.Context, tag string) error {
	a.l.con.say(txtUpdating, a.l.st.Current, tag)
	return a.Stack.Build(ctx, tag)
}
