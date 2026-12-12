// Package update carries «Update» (AS-025, B-LAUNCH-8, -9): fetch main → check it out → build its image beside the
// running one → migrate with the new image → bring it up → wait for its health. The database volume is never touched.
// Whatever step fails, the previous version stays (or comes back) running and the reason is said.
package update

import (
	"context"
	"errors"
	"fmt"

	"autoservice/launcher/internal/version"
)

// Source is the project's code on this computer (the git checkout in the project's folder).
type Source interface {
	// Fetch brings main from the repository and names its version; it changes no file of the project.
	Fetch(ctx context.Context) (version.Version, error)
	// Checkout puts the project's files at the commit (tracked files only; .env and the rest stay).
	Checkout(ctx context.Context, commit string) error
}

// Stack is the containers. tag is a version's label (version.String), the app image's tag.
type Stack interface {
	Build(ctx context.Context, tag string) error
	// Migrate runs the migrations in a one-off container of the image, beside the running app.
	Migrate(ctx context.Context, tag string) error
	Up(ctx context.Context, tag string) error
	Healthy(ctx context.Context) error
}

type Step int

const (
	StepFetch Step = iota
	StepCheckout
	StepBuild
	StepMigrate
	StepUp
	StepHealth
)

func (s Step) String() string {
	return [...]string{"fetch", "checkout", "build", "migrate", "up", "health"}[s]
}

// Plan is what a failure at a step leaves to undo.
type Plan struct {
	// RevertSource: the project's files go back to the previous commit (they were moved before the step).
	RevertSource bool
	// RestartPrevious: the previous image is brought up again (the new one replaced it, or tried to).
	RestartPrevious bool
	// Reason is said to the person, in English (D-AS-54), before the error itself.
	Reason string
}

// Decide is the rollback decision (B-LAUNCH-9). Before the new image is up, the running containers were never touched,
// so only the files go back; from «up» on, the previous image comes back too. A migration runs each file in its own
// transaction (PostgreSQL), so a failed one leaves no half of itself; the files that passed before it — and, when up or
// health fail, all of the new version's — stay: the database is not rolled back, so a migration must keep the previous
// version working (expand, then contract in a later version — B-LAUNCH-13); the next update runs the rest.
func Decide(step Step) Plan {
	switch step {
	case StepFetch:
		return Plan{Reason: "Could not download the new version (the internet or the GitHub key). Nothing has changed."}
	case StepCheckout:
		return Plan{RevertSource: true, Reason: "Could not put the new version's files in place. The previous version is running."}
	case StepBuild:
		return Plan{RevertSource: true, Reason: "The new version did not build. The previous version is running."}
	case StepMigrate:
		return Plan{RevertSource: true, Reason: "The database update (migration) failed. The previous version is running and the data is in place."}
	case StepUp, StepHealth:
		return Plan{RevertSource: true, RestartPrevious: true, Reason: "The new version did not start. The previous version is back (the database keeps the new structure)."}
	}
	return Plan{RevertSource: true, RestartPrevious: true, Reason: "Unknown error."}
}

// Result of one update.
type Result struct {
	From, To  version.Version
	Updated   bool  // the new version runs
	UpToDate  bool  // main is what runs
	Failed    Step  // meaningful when Err != nil
	Err       error // the step's error
	UndoError error // a rollback action that failed too (the person must hear it)
	Plan      Plan
}

// Error is what the person and trennity hear.
func (r Result) Error() string {
	if r.Err == nil {
		return ""
	}
	msg := fmt.Sprintf("%s (%s: %v)", r.Plan.Reason, r.Failed, r.Err)
	if r.UndoError != nil {
		msg += fmt.Sprintf(" Going back failed too: %v", r.UndoError)
	}
	return msg
}

// Run updates from current to main's head.
func Run(ctx context.Context, src Source, st Stack, current version.Version) Result {
	res := Result{From: current}
	target, err := src.Fetch(ctx)
	if err != nil {
		return fail(ctx, res, StepFetch, err, src, st)
	}
	res.To = target
	if version.Same(target, current) {
		res.UpToDate = true
		return res
	}
	if err := src.Checkout(ctx, target.Commit); err != nil {
		return fail(ctx, res, StepCheckout, err, src, st)
	}
	tag := target.Tag()
	if err := st.Build(ctx, tag); err != nil {
		return fail(ctx, res, StepBuild, err, src, st)
	}
	if err := st.Migrate(ctx, tag); err != nil {
		return fail(ctx, res, StepMigrate, err, src, st)
	}
	if err := st.Up(ctx, tag); err != nil {
		return fail(ctx, res, StepUp, err, src, st)
	}
	if err := st.Healthy(ctx); err != nil {
		return fail(ctx, res, StepHealth, err, src, st)
	}
	res.Updated = true
	return res
}

func fail(ctx context.Context, res Result, step Step, err error, src Source, st Stack) Result {
	res.Failed, res.Err, res.Plan = step, err, Decide(step)
	// The undo runs even when the person's context was cancelled: the previous version must come back.
	undo := context.WithoutCancel(ctx)
	var errs []error
	if res.Plan.RevertSource {
		if res.From.IsZero() {
			errs = append(errs, errors.New("the previous commit is unknown; the files stay at the new one"))
		} else if e := src.Checkout(undo, res.From.Commit); e != nil {
			errs = append(errs, fmt.Errorf("files back to %s: %w", res.From, e))
		}
	}
	if res.Plan.RestartPrevious {
		if e := st.Up(undo, res.From.Tag()); e != nil {
			errs = append(errs, fmt.Errorf("previous image up: %w", e))
		}
	}
	res.UndoError = errors.Join(errs...)
	return res
}
