package update

import (
	"context"
	"errors"
	"slices"
	"strings"
	"testing"

	"autoservice/launcher/internal/version"
)

var (
	prev = version.Version{Number: 204, Commit: "1111111111111111111111111111111111111111"}
	next = version.Version{Number: 207, Commit: "2222222222222222222222222222222222222222"}
)

// fake records every call as "<op> <arg>" and fails the op named in failOn (once).
type fake struct {
	calls  []string
	failOn map[string]error
	target version.Version
}

func (f *fake) do(op, arg string) error {
	f.calls = append(f.calls, op+" "+arg)
	if err, ok := f.failOn[op]; ok {
		delete(f.failOn, op)
		return err
	}
	return nil
}
func (f *fake) Fetch(context.Context) (version.Version, error) { return f.target, f.do("fetch", "") }
func (f *fake) Checkout(_ context.Context, c string) error     { return f.do("checkout", c[:7]) }
func (f *fake) Build(_ context.Context, tag string) error      { return f.do("build", tag) }
func (f *fake) Migrate(_ context.Context, tag string) error    { return f.do("migrate", tag) }
func (f *fake) Up(_ context.Context, tag string) error         { return f.do("up", tag) }
func (f *fake) Healthy(context.Context) error                  { return f.do("healthy", "") }

func run(failOn map[string]error) (*fake, Result) {
	f := &fake{failOn: failOn, target: next}
	return f, Run(context.Background(), f, f, prev)
}

func TestSuccess(t *testing.T) {
	f, res := run(nil)
	want := []string{"fetch ", "checkout 2222222", "build r207-2222222", "migrate r207-2222222", "up r207-2222222", "healthy "}
	if !res.Updated || res.Err != nil || !slices.Equal(f.calls, want) {
		t.Fatalf("calls %v, res %+v", f.calls, res)
	}
}

func TestUpToDate(t *testing.T) {
	f := &fake{target: version.Version{Number: 204, Commit: "1111111"}}
	res := Run(context.Background(), f, f, prev)
	if !res.UpToDate || res.Updated || len(f.calls) != 1 {
		t.Fatalf("calls %v, res %+v", f.calls, res)
	}
}

func TestRollbackPerStep(t *testing.T) {
	boom := errors.New("boom")
	cases := []struct {
		op       string
		step     Step
		tail     []string // the calls after the failing one: the undo
		revert   bool
		restart  bool
		noChange bool
	}{
		{"fetch", StepFetch, nil, false, false, true},
		{"checkout", StepCheckout, []string{"checkout 1111111"}, true, false, false},
		{"build", StepBuild, []string{"checkout 1111111"}, true, false, false},
		{"migrate", StepMigrate, []string{"checkout 1111111"}, true, false, false},
		{"up", StepUp, []string{"checkout 1111111", "up r204-1111111"}, true, true, false},
		{"healthy", StepHealth, []string{"checkout 1111111", "up r204-1111111"}, true, true, false},
	}
	for _, c := range cases {
		f, res := run(map[string]error{c.op: boom})
		if res.Updated || res.Failed != c.step || !errors.Is(res.Err, boom) || res.UndoError != nil {
			t.Errorf("%s: res %+v", c.op, res)
			continue
		}
		if res.Plan.RevertSource != c.revert || res.Plan.RestartPrevious != c.restart || res.Plan.Reason == "" {
			t.Errorf("%s: plan %+v", c.op, res.Plan)
		}
		i := slices.IndexFunc(f.calls, func(s string) bool {
			return strings.HasPrefix(s, c.op) && (c.op != "checkout" || s == "checkout 2222222")
		})
		if got := f.calls[i+1:]; !slices.Equal(got, c.tail) {
			t.Errorf("%s: undo %v, want %v", c.op, got, c.tail)
		}
		// the steps after the failing one never ran
		for _, later := range []string{"build", "migrate", "up r207", "healthy"} {
			if c.noChange || c.step < StepUp {
				for _, call := range f.calls[i+1:] {
					if strings.HasPrefix(call, later) {
						t.Errorf("%s: %q ran after the failure", c.op, call)
					}
				}
			}
		}
		if !strings.Contains(res.Error(), res.Plan.Reason) || !strings.Contains(res.Error(), "boom") {
			t.Errorf("%s: message %q", c.op, res.Error())
		}
	}
}

func TestUndoFailureIsSaid(t *testing.T) {
	f := &fake{target: next, failOn: map[string]error{"healthy": errors.New("not healthy")}}
	// the previous image fails to come back too
	st := &upFails{fake: f}
	res := Run(context.Background(), f, st, prev)
	if res.UndoError == nil || !strings.Contains(res.Error(), "Վերադարձը նույնպես չհաջողվեց") {
		t.Fatalf("res %+v", res)
	}
}

type upFails struct{ *fake }

func (u *upFails) Up(_ context.Context, tag string) error {
	if tag == prev.String() {
		return errors.New("no image")
	}
	return u.fake.Up(context.Background(), tag)
}

func TestUnknownPreviousCommit(t *testing.T) {
	f := &fake{target: next, failOn: map[string]error{"build": errors.New("x")}}
	res := Run(context.Background(), f, f, version.Version{})
	if res.UndoError == nil || slices.Contains(f.calls, "checkout ") {
		t.Fatalf("res %+v calls %v", res, f.calls)
	}
	// an up failure with an unknown previous version brings back the image the launcher ran: «local»
	f = &fake{target: next, failOn: map[string]error{"healthy": errors.New("x")}}
	res = Run(context.Background(), f, f, version.Version{})
	if !slices.Contains(f.calls, "up local") {
		t.Fatalf("res %+v calls %v", res, f.calls)
	}
}

func TestUndoSurvivesCancel(t *testing.T) {
	ctx, cancel := context.WithCancel(context.Background())
	f := &ctxFake{fake: fake{target: next}, cancel: cancel}
	res := Run(ctx, f, f, prev)
	if res.Failed != StepBuild || res.UndoError != nil {
		t.Fatalf("res %+v", res)
	}
}

// ctxFake's build cancels the context and fails; its checkout refuses a cancelled context.
type ctxFake struct {
	fake
	cancel func()
}

func (c *ctxFake) Build(context.Context, string) error { c.cancel(); return context.Canceled }
func (c *ctxFake) Checkout(ctx context.Context, s string) error {
	if ctx.Err() != nil {
		return ctx.Err()
	}
	return c.fake.Checkout(ctx, s)
}
