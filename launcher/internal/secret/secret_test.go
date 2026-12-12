package secret

import (
	"os"
	"testing"
)

// A developer's build carries no key; a key file left in the folder fails this test, so it is never forgotten there.
func TestNoKeyInTheTree(t *testing.T) {
	if _, err := os.Stat("files/deploy_key"); err == nil {
		t.Fatal("files/deploy_key exists outside a packaging run — remove it")
	}
	if DeployKey() != nil {
		t.Fatal("a key is embedded")
	}
}
