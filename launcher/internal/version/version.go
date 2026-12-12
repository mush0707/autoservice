// Package version names one version of the car service (AS-025, B-LAUNCH-10): the number of commits on main up to it
// (`git rev-list --count`, growing with every commit) and the commit itself. Written `r<number>-<commit 7>`, e.g.
// `r204-9d3976f` — the image's tag, what trennity hears and shows.
package version

import (
	"fmt"
	"os"
	"regexp"
	"strconv"
	"strings"
)

type Version struct {
	Number int    `json:"number"`
	Commit string `json:"commit"`
}

func (v Version) Short() string {
	if len(v.Commit) > 7 {
		return v.Commit[:7]
	}
	return v.Commit
}

func (v Version) String() string {
	if v.IsZero() {
		return "unknown"
	}
	return fmt.Sprintf("r%d-%s", v.Number, v.Short())
}

func (v Version) IsZero() bool { return v.Commit == "" }

// Tag is the app image's tag of the version: its label, or «local» while the version is unknown.
func (v Version) Tag() string {
	if v.IsZero() {
		return "local"
	}
	return v.String()
}

var label = regexp.MustCompile(`^r(\d+)-([0-9a-f]{7,40})$`)

// Parse reads the label `r<number>-<commit>`.
func Parse(s string) (Version, error) {
	m := label.FindStringSubmatch(strings.TrimSpace(s))
	if m == nil {
		return Version{}, fmt.Errorf("not a version label: %q", s)
	}
	n, err := strconv.Atoi(m[1])
	if err != nil {
		return Version{}, err
	}
	return Version{Number: n, Commit: m[2]}, nil
}

// Same is true for one commit, whichever of the two carries the longer hash.
func Same(a, b Version) bool {
	if a.Commit == "" || b.Commit == "" {
		return false
	}
	return strings.HasPrefix(a.Commit, b.Commit) || strings.HasPrefix(b.Commit, a.Commit)
}

// Newer says whether latest should be offered over current: a higher number. The same number with another commit is
// main rewritten — not offered as new (the person may still update by hand); an unknown current is always behind.
func Newer(latest, current Version) bool {
	if latest.IsZero() {
		return false
	}
	if current.IsZero() {
		return true
	}
	return latest.Number > current.Number
}

// ReadRevision reads the file the packaging writes beside the project (`<commit> <number>`, bin/package-zip.sh).
func ReadRevision(path string) (Version, error) {
	b, err := os.ReadFile(path)
	if err != nil {
		return Version{}, err
	}
	f := strings.Fields(string(b))
	if len(f) != 2 || !regexp.MustCompile(`^[0-9a-f]{40}$`).MatchString(f[0]) {
		return Version{}, fmt.Errorf("%s: want `<commit> <number>`, got %q", path, strings.TrimSpace(string(b)))
	}
	n, err := strconv.Atoi(f[1])
	if err != nil || n <= 0 {
		return Version{}, fmt.Errorf("%s: bad number %q", path, f[1])
	}
	return Version{Number: n, Commit: f[0]}, nil
}
