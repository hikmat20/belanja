#!/usr/bin/env bash
# Commit semua perubahan lalu push ke GitHub (remote bawaan: git@github.com:hikmat20/belanja.git).
# Pemakaian:  ./scripts/push-to-github.sh ["pesan commit"] [url-remote]
# Prasyarat:  git, dan SSH key yang sudah terdaftar di GitHub (cek: ssh -T git@github.com).
set -euo pipefail

MSG="${1:-Update $(date +%F)}"
REMOTE="${2:-git@github.com:hikmat20/belanja.git}"

[ -d .git ] || git init -b main

# Pengaman: jangan pernah meng-commit .env
if [ -f .env ] && ! git check-ignore -q .env; then
  echo "ERROR: .env belum diabaikan git. Periksa .gitignore." >&2
  exit 1
fi

git add -A
if git diff --cached --quiet; then
  echo "Tidak ada perubahan untuk di-commit."
else
  git commit -m "$MSG"
fi

git remote get-url origin >/dev/null 2>&1 || git remote add origin "$REMOTE"
git push -u origin main
