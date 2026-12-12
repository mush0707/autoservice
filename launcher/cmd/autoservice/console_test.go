package main

import "testing"

func TestYes(t *testing.T) {
	for _, a := range []string{"ա", "Ա", " այո ", "y", "YES", "1"} {
		if !yes(a) {
			t.Errorf("%q is a yes", a)
		}
	}
	for _, a := range []string{"", "ո", "ոչ", "n", "2", "այոո"} {
		if yes(a) {
			t.Errorf("%q is not a yes", a)
		}
	}
}
