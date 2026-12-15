#!/bin/sh
set -eu

script_dir=${0%/*}
script_dir=$(CDPATH= cd -- "$script_dir" && pwd -P)
repo_root=$(/usr/bin/git -C "$script_dir" rev-parse --show-toplevel)
lock_file="${XDG_RUNTIME_DIR:-/tmp}/quizzeo-sync.lock"

exec 9>"$lock_file"
/usr/bin/flock -n 9 || exit 0

if [ -n "$(/usr/bin/git -C "$repo_root" status --porcelain --untracked-files=normal)" ]; then
    printf '%s\n' 'Quizzeo sync skipped: local changes are present.'
    exit 0
fi

/usr/bin/git -C "$repo_root" fetch --quiet origin main
/usr/bin/git -C "$repo_root" merge --ff-only --quiet origin/main