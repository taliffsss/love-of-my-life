#!/usr/bin/env bash
# Copies the settings of a dotenv file into the Vercel project's environment variables, without ever printing a value.
#
#   bin/vercel-env-push.sh <dotenv-file> <production|preview> [--dry-run]
#
# The file is a copy of the server's deploy/.env.production with the Vercel changes of deploy/.env.vercel.example (see DEPLOY.md, "Vercel").
# Keep it outside this repository and delete it afterwards. Values go to `vercel env add` on its standard input, so they never appear in
# a process list or in the terminal; names that look secret (KEY, SECRET, PASSWORD, TOKEN, DSN) are stored as Vercel "sensitive" variables,
# which nobody can read back from the dashboard.
#
# It refuses a file that would put the app on SQLite, on a database's all-powerful account (doadmin, postgres), on Supabase's direct address
# (IPv6-only on the free plan) or on its transaction pooler (port 6543): Vercel containers keep no files, and DEPLOY.md uses the session pooler.
set -euo pipefail

file="${1:-}"
target="${2:-}"
dry=false
[ "${3:-}" = "--dry-run" ] && dry=true

if [ -z "$file" ] || [ ! -f "$file" ] || { [ "$target" != "production" ] && [ "$target" != "preview" ]; }; then
  echo "usage: $0 <dotenv-file> <production|preview> [--dry-run]" >&2
  exit 2
fi
case "$(cd "$(dirname "$file")" && pwd)/" in
  "$(cd "$(dirname "$0")/.." && pwd)/"*) echo "refusing: keep the file outside the repository so it cannot be committed." >&2; exit 2 ;;
esac

# value of NAME in the file: the last line wins, matching quotes are removed
value_of() {
  local line
  line="$(grep -E "^$1=" "$file" | tail -n 1 || true)"
  line="${line#*=}"
  case "$line" in
    \"*\") line="${line#\"}"; line="${line%\"}" ;;
    \'*\') line="${line#\'}"; line="${line%\'}" ;;
  esac
  printf '%s' "$line"
}

[ "$(value_of DB_CONNECTION)" = "pgsql" ] || { echo "refusing: DB_CONNECTION must be pgsql (SQLite cannot live in a Vercel container)." >&2; exit 2; }
case "$(value_of DB_USERNAME)" in
  ""|doadmin|postgres) echo "refusing: DB_USERNAME must name this app's own login (Supabase: postgres.<project ref>), not doadmin or postgres." >&2; exit 2 ;;
esac
case "$(value_of DB_HOST)" in
  ""|127.0.0.1|localhost) echo "refusing: DB_HOST is empty or local." >&2; exit 2 ;;
  db.*.supabase.co) echo "refusing: db.<ref>.supabase.co is IPv6-only on the free plan: use the session pooler host (aws-N-<region>.pooler.supabase.com)." >&2; exit 2 ;;
esac
[ "$(value_of DB_PORT)" != "6543" ] || { echo "refusing: port 6543 is Supabase's transaction pooler; use the session pooler, port 5432." >&2; exit 2; }
[ -n "$(value_of APP_KEY)" ] || { echo "refusing: APP_KEY is empty (use the server's, or payment data cannot be read)." >&2; exit 2; }
[ "$(value_of SESSION_DRIVER)" = "database" ] || { echo "refusing: SESSION_DRIVER must be database." >&2; exit 2; }

# names that must not reach the project: a DigitalOcean API token is for the operator's machine, never for the running app
skip=" DO_AUTH_TOKEN DB_DATABASE_FILE "

count=0
while IFS= read -r name; do
  case "$skip" in *" $name "*) continue ;; esac
  value="$(value_of "$name")"
  [ -n "$value" ] || continue
  kind="--no-sensitive"
  case "$name" in *KEY*|*SECRET*|*PASSWORD*|*TOKEN*|*DSN*) kind="--sensitive" ;; esac
  if $dry; then
    echo "would set $name ($target)"
  else
    printf '%s' "$value" | vercel env add "$name" --environment "$target" --force "$kind" >/dev/null
    echo "set $name ($target)"
  fi
  count=$((count + 1))
done < <(grep -E '^[A-Za-z_][A-Za-z0-9_]*=' "$file" | cut -d= -f1 | awk '!seen[$0]++')

echo "$count variable(s) $($dry && echo 'would be ')set for $target."
