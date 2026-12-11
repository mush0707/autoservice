#!/usr/bin/env bash
# Start a ticket's build chat (`claude -p`, visible in VS Code among this repository's sessions) — D-AS-1.
#   bin/ticket-chat.sh AS-004 "the orders' backend"
# The chat runs the ticket by program/tasks/README.md (its own worktree /home/mush/projects/.work/as-<nnn>/wt).
# Its id → /home/mush/projects/.work/runs/<AS>.session, its output → /home/mush/projects/.work/runs/<AS>.log.
# Wait for it: tail --pid=<pid> -f /dev/null (never a pgrep -f loop). Resume: claude -p -r "$(cat …/<AS>.session)" "…".
set -euo pipefail
ROOT=$(cd "$(dirname "$0")/.." && pwd)
AS=$1; TITLE=$2
RUNS=/home/mush/projects/.work/runs; mkdir -p "$RUNS"
TASK=$(ls -d "$ROOT"/program/tasks/*/"$AS" "$ROOT"/program/backlog/"$AS" 2>/dev/null | head -1 || true)  # ls fails on the folder that is not there
[ -n "$TASK" ] || { echo "no ticket folder for $AS" >&2; exit 1; }
SID=$(python3 -c 'import uuid; print(uuid.uuid4())'); echo "$SID" > "$RUNS/$AS.session"
cd "$ROOT"
exec claude -p --session-id "$SID" -n "$AS — $TITLE" --permission-mode auto --output-format text \
  "You run the car service's ticket $AS: ${TASK#$ROOT/}/task.md. Read CLAUDE.md and program/tasks/README.md first and follow that protocol to the end (its working folder, the tests, the review, the report with its landing block, the ledger). Do not land on main. Answer the owner in Armenian." \
  < /dev/null > "$RUNS/$AS.log" 2>&1
