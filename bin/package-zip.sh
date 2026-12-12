#!/usr/bin/env bash
# The hand-over zip (AS-025, D-AS-47, -49): dist/autoservice-<git describe>.zip =
#   autoservice/autoservice.exe   the Windows launcher, the read-only deploy key inside it
#   autoservice/app/              the project at HEAD (git archive: no .env, no vendor, no node_modules)
#   autoservice/version.txt       `<commit> <number>` — the version the launcher starts from
#   autoservice/launcher.json     trennity's address (the second argument) and an empty token, filled per install
#   autoservice/ԿԱՐԴԱ.txt         the three steps, in Armenian
#
# Usage: bin/package-zip.sh <deploy-key-path> [trennity-url]
# The key is the private half of a read-only deploy key of git@github.com:mush0707/autoservice.git, kept outside the
# repository. It is copied into launcher/internal/secret/files/ for the one build and removed after (B-LAUNCH-8).
set -euo pipefail

die() { echo "package-zip: $*" >&2; exit 1; }
warn() { echo "package-zip: WARNING: $*" >&2; }

[ $# -ge 1 ] && [ $# -le 2 ] || die "usage: bin/package-zip.sh <deploy-key-path> [trennity-url]"
key=$1
trennity_url=${2:-}

root=$(git -C "$(dirname "$0")" rev-parse --show-toplevel)
cd "$root"

# --- the key: a private OpenSSH key without a passphrase, outside the repository ---
[ -f "$key" ] || die "no key file at $key"
key_abs=$(realpath "$key")
case "$key_abs" in "$root"/*) die "the key is inside the repository ($key_abs) — keep it outside";; esac
head -n1 "$key_abs" | grep -q -- '-----BEGIN OPENSSH PRIVATE KEY-----' || die "$key is not an OpenSSH private key"
if command -v ssh-keygen >/dev/null; then
  ssh-keygen -y -P '' -f "$key_abs" >/dev/null 2>&1 || die "the key has a passphrase or is broken (the launcher needs one without)"
fi
if [ -n "$trennity_url" ]; then
  case "$trennity_url" in https://*) ;; *) die "trennity's address must start with https://";; esac
fi

# --- what is packed: HEAD, and it should be on GitHub's main (the first update rolls back to it) ---
[ -z "$(git status --porcelain --untracked-files=no)" ] || warn "the working tree has changes; the zip takes HEAD only"
if git rev-parse -q --verify origin/main >/dev/null; then
  git merge-base --is-ancestor HEAD origin/main || warn "HEAD is not on origin/main: push it first, or a failed first update on the client cannot go back to this version"
else
  warn "no origin/main here: make sure HEAD is pushed to GitHub's main before the zip is handed over"
fi

go=${GO:-}
if [ -z "$go" ]; then
  if command -v go >/dev/null; then go=$(command -v go); else go="$HOME/.local/go/bin/go"; fi
fi
[ -x "$go" ] || die "no Go (install it under ~/.local/go from go.dev, or set GO=)"
command -v python3 >/dev/null || die "python3 is needed to write the zip"

describe=$(git describe --tags --always)
commit=$(git rev-parse HEAD)
number=$(git rev-list --count HEAD)

stage=$(mktemp -d)
secret_file="$root/launcher/internal/secret/files/deploy_key"
cleanup() {
  rm -f -- "$secret_file"
  if [ -n "$stage" ] && [ -d "$stage" ]; then chmod -R u+w "$stage" 2>/dev/null || true; rm -r -- "$stage"; fi
}
trap cleanup EXIT
out_dir="$stage/autoservice"
mkdir -p "$out_dir"

# --- the launcher, the key embedded (never on a command line). A build cache of its own, inside the stage: Go keeps
# the compiled package `secret` — the key's bytes — in its cache, which must not outlive this run ---
(umask 077 && cp -- "$key_abs" "$secret_file")
(cd launcher && GOCACHE="$stage/gocache" GOOS=windows GOARCH=amd64 CGO_ENABLED=0 "$go" build -trimpath \
  -ldflags "-s -w -X main.launcherVersion=$describe" -o "$out_dir/autoservice.exe" ./cmd/autoservice)
rm -f -- "$secret_file"
chmod -R u+w "$stage/gocache" 2>/dev/null || true
rm -r -- "$stage/gocache"
grep -q -- '-----BEGIN OPENSSH PRIVATE KEY-----' "$out_dir/autoservice.exe" || die "the key did not reach the .exe"

# --- the project at HEAD ---
git archive --format=tar --prefix=app/ HEAD | tar -x -C "$out_dir"
printf '%s %s\n' "$commit" "$number" > "$out_dir/version.txt"
python3 - "$out_dir/launcher.json" "$trennity_url" <<'PY'
import json, sys
with open(sys.argv[1], 'w', encoding='utf-8') as f:
    json.dump({"trennity_url": sys.argv[2], "token": ""}, f, indent=2)
    f.write("\n")
PY

# Notepad reads it as UTF-8 by the BOM; Windows line ends.
python3 - "$out_dir/ԿԱՐԴԱ.txt" <<'PY'
import sys
text = """Ավտոսերվիս — ինչպես գործարկել

1. Բացեք այս zip-ը (աջ սեղմում → «Extract All…») պարզ թղթապանակի մեջ, օրինակ՝ C:\\autoservice
   (ոչ Desktop-ի կամ OneDrive-ի մեջ)։

2. Կրկնակի սեղմեք autoservice.exe-ի վրա։ Եթե Windows-ը գրի «Windows protected your PC»,
   սեղմեք «More info» → «Run anyway»։ Եթե Docker-ը կամ WSL 2-ը չկան, ծրագիրը կհարցնի և
   կտեղադրի դրանք (Windows-ը կխնդրի ադմինիստրատորի թույլտվություն), հետո կխնդրի
   վերագործարկել համակարգիչը․ վերագործարկելուց հետո նորից կրկնակի սեղմեք autoservice.exe-ի վրա։

3. Առաջին գործարկումը տևում է 10–20 րոպե (ծրագիրը հավաքվում է այս համակարգչում)։
   Հետո բրաուզերում կբացվի http://localhost:8000 — մուտք գործեք մատակարարի տված հաշվով։
   Հետագայում՝ նույն autoservice.exe-ն․ նրա ցանկում են «Բացել», «Թարմացնել»,
   «Կանգնեցնել», «Մատյան» և «Ելք»։

Մի ջնջեք autoservice.env ֆայլը՝ այնտեղ է բազայի գաղտնաբառը։
"""
with open(sys.argv[1], 'w', encoding='utf-8-sig', newline='\r\n') as f:
    f.write(text)
PY

# --- the zip (UTF-8 names: Windows' own unzip reads ԿԱՐԴԱ.txt) ---
mkdir -p dist
zip_path="$root/dist/autoservice-$describe.zip"
rm -f -- "$zip_path"
python3 - "$stage" "$zip_path" <<'PY'
import os, sys, zipfile
stage, out = sys.argv[1], sys.argv[2]
with zipfile.ZipFile(out, 'w', zipfile.ZIP_DEFLATED, compresslevel=9) as z:
    for dirpath, dirnames, filenames in os.walk(stage):
        dirnames.sort()
        for name in sorted(filenames):
            full = os.path.join(dirpath, name)
            z.write(full, os.path.relpath(full, stage))
PY

# --- the listing checked: no secret file, no private key text outside the .exe ---
python3 - "$zip_path" <<'PY'
import re, sys, zipfile
z = zipfile.ZipFile(sys.argv[1])
bad_name = re.compile(r'(^|/)(\.env|autoservice\.env|deploy_key[^/]*|id_(rsa|ed25519|ecdsa)[^/]*|[^/]*\.(pem|key|p12|pfx))$')
bad = [n for n in z.namelist() if bad_name.search(n)]
# a key's text: its header line, then its base64 body (this script names the header alone, which is no key)
key_text = re.compile(rb'-----BEGIN [A-Z ]*PRIVATE KEY-----\r?\n[A-Za-z0-9+/=]{20,}')
leaks = [n for n in z.namelist() if not n.endswith('.exe') and key_text.search(z.read(n))]
for part in ('autoservice/autoservice.exe', 'autoservice/version.txt', 'autoservice/launcher.json', 'autoservice/ԿԱՐԴԱ.txt',
             'autoservice/app/docker-compose.yml', 'autoservice/app/docker/app/Dockerfile', 'autoservice/app/artisan'):
    if part not in z.namelist():
        sys.exit(f'package-zip: {part} is missing from the zip')
for forbidden in ('autoservice/app/vendor/', 'autoservice/app/node_modules/'):
    if any(n.startswith(forbidden) for n in z.namelist()):
        sys.exit(f'package-zip: {forbidden} is in the zip')
if bad or leaks:
    sys.exit(f'package-zip: secret files in the zip: {bad} {leaks}')
print(f'{len(z.namelist())} files checked: no secret file, no private key outside autoservice.exe')
PY

ls -l "$zip_path"
echo "version r$number-${commit:0:7} ($describe)"
