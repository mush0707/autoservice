// Package secret carries the read-only deploy key into the .exe (AS-025, D-AS-49, B-LAUNCH-8). bin/package-zip.sh
// copies the key into files/deploy_key just for the build and removes it after; .gitignore keeps it out of the
// repository. A build without it (a developer's) has no key: «Թարմացնել» says it is off.
package secret

import "embed"

//go:embed all:files
var files embed.FS

// DeployKey is the OpenSSH private key put in at packaging, or nil.
func DeployKey() []byte {
	b, err := files.ReadFile("files/deploy_key")
	if err != nil || len(b) == 0 {
		return nil
	}
	return b
}
