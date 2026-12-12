package main

import (
	"bufio"
	"fmt"
	"io"
	"os"
	"strings"
	"time"
)

// console prints the person's lines (English, plain — D-AS-54) and keeps them in launcher.log with the time.
type console struct {
	out io.Writer
	log io.Writer
	in  *bufio.Reader
}

func newConsole(logPath string) *console {
	// one old log is kept beside the current one
	if st, err := os.Stat(logPath); err == nil && st.Size() > 2<<20 {
		os.Rename(logPath, logPath+".1")
	}
	c := &console{out: os.Stdout, log: io.Discard, in: bufio.NewReader(os.Stdin)}
	if f, err := os.OpenFile(logPath, os.O_CREATE|os.O_APPEND|os.O_WRONLY, 0o600); err == nil {
		c.log = f
	}
	return c
}

func (c *console) say(format string, a ...any) {
	line := fmt.Sprintf(format, a...)
	fmt.Fprintln(c.out, line)
	fmt.Fprintf(c.log, "%s  %s\n", time.Now().Format("2006-01-02 15:04:05"), line)
}

// note goes to the log only (technical details the person does not need on screen).
func (c *console) note(format string, a ...any) {
	fmt.Fprintf(c.log, "%s  %s\n", time.Now().Format("2006-01-02 15:04:05"), fmt.Sprintf(format, a...))
}

// stream is where a command's own output goes: the screen and the log.
func (c *console) stream() io.Writer { return io.MultiWriter(c.out, c.log) }

func (c *console) ask(prompt string) string {
	fmt.Fprint(c.out, prompt+" ")
	s, _ := c.in.ReadString('\n')
	return strings.TrimSpace(s)
}

// yes reads a consent: «y», «yes» or 1 — the prompt says [y/n] (D-AS-54); the Armenian «ա», «այո» are still accepted.
func yes(answer string) bool {
	switch strings.ToLower(strings.TrimSpace(answer)) {
	case "ա", "այո", "y", "yes", "1":
		return true
	}
	return false
}

func (c *console) pause() { c.ask(txtPressEnter) }
