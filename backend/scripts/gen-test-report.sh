#!/usr/bin/env bash
set -euo pipefail

# Generate PHPUnit/Paratest report (raw + Markdown)
# - Uses SQLite test DB at database/database.sqlite
# - Runs in parallel if vendor/bin/paratest is available, otherwise artisan test

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

RAW="tests-report-raw.txt"
OUT="tests-report.md"

# Ensure sqlite file exists
mkdir -p database
: > database/database.sqlite

# Decide runner
MODE="single"
if [ -x "vendor/bin/paratest" ]; then
  MODE="parallel"
  PROCS="${PARA_PROCESSES:-4}"
  RUN_CMD="LARAVEL_PARALLEL_TESTING=1 LARAVEL_PARALLEL_TESTING_RECREATE_DATABASES=1 DB_CONNECTION=sqlite DB_DATABASE=database/database.sqlite vendor/bin/paratest --runner='Illuminate\\Testing\\ParallelRunner' -p ${PROCS} --configuration=phpunit.xml"
else
  RUN_CMD="DB_CONNECTION=sqlite DB_DATABASE=database/database.sqlite php artisan test"
fi

# Run tests and capture raw output
echo "Running: $RUN_CMD"
bash -lc "$RUN_CMD" | tee "$RAW"

strip_ansi() { sed 's/\x1b\[[0-9;]*m//g'; }

# Determine format (Paratest vs artisan)
IS_PARATEST=$(grep -q "^ParaTest v" "$RAW" && echo 1 || echo 0)

SUMMARY_LINE=""
DURATION_LINE=""
PASSED_COUNT=""
FAILED_COUNT=""
ASSERTIONS_COUNT=""
TOTAL_COUNT=""

if [ "$IS_PARATEST" = "1" ]; then
  OK_LINE=$(strip_ansi < "$RAW" | grep -E "^OK \(.*tests.*assertions\)" | tail -n 1 | sed 's/^\s*//') || true
  if [ -n "$OK_LINE" ]; then
    SUMMARY_LINE="$OK_LINE"
    TOTAL_COUNT=$(echo "$OK_LINE" | sed -n 's/.*(\([0-9]\+\) tests, \([0-9]\+\) assertions).*/\1/p')
    ASSERTIONS_COUNT=$(echo "$OK_LINE" | sed -n 's/.*(\([0-9]\+\) tests, \([0-9]\+\) assertions).*/\2/p')
    PASSED_COUNT="$TOTAL_COUNT"
    FAILED_COUNT=0
  else
    SUMMARY_LINE=$(strip_ansi < "$RAW" | grep -E "^(FAILURES!|ERRORS!)" | tail -n 1 | sed 's/^\s*//') || true
  fi
  DURATION_LINE=$(strip_ansi < "$RAW" | grep -E "^Time: .*" | tail -n 1 | sed 's/^\s*//') || true
else
  SUMMARY_LINE=$(grep -E "^[[:space:]]*Tests:[[:space:]]+.*" "$RAW" | tail -n 1 | sed 's/^\s*//') || true
  DURATION_LINE=$(grep -E "^[[:space:]]*Duration:[[:space:]]+.*" "$RAW" | tail -n 1 | sed 's/^\s*//') || true
  FAILED_COUNT=$(printf "%s" "$SUMMARY_LINE" | sed -n 's/.*\b\([0-9]\+\) failed.*/\1/p') || true
  PASSED_COUNT=$(printf "%s" "$SUMMARY_LINE" | sed -n 's/.*failed, \([0-9]\+\) passed.*/\1/p') || true
  ASSERTIONS_COUNT=$(printf "%s" "$SUMMARY_LINE" | sed -n 's/.*(\([0-9]\+\) assertions).*/\1/p') || true
  if [ -n "$PASSED_COUNT" ] && [ -n "$FAILED_COUNT" ]; then
    TOTAL_COUNT=$((PASSED_COUNT + FAILED_COUNT))
  fi
fi

FAIL_HEADS=$(strip_ansi < "$RAW" | grep -E "^[[:space:]]*(FAIL|ERROR|WARN)\s+.*" || true)
FAIL_BLOCK=$(strip_ansi < "$RAW" | awk 'BEGIN{p=0} { if ($0 ~ /^[[:space:]]*FAILED[[:space:]]+/ || $0 ~ /^\s*There (were|was)/) p=1; if ($0 ~ /^\s*Time:/) p=0; if (p) print }' || true)

{
  echo "# PHPUnit Test Report"
  echo
  echo "- Date: $(date -u "+%Y-%m-%d %H:%M:%S UTC")"
  if [ "$IS_PARATEST" = "1" ]; then
    echo "- Command: \`LARAVEL_PARALLEL_TESTING=1 LARAVEL_PARALLEL_TESTING_RECREATE_DATABASES=1 DB_CONNECTION=sqlite DB_DATABASE=database/database.sqlite vendor/bin/paratest --runner=\\\\Illuminate\\\\Testing\\\\ParallelRunner\`"
    echo "- Mode: parallel (Paratest)"
  else
    echo "- Command: \`DB_CONNECTION=sqlite DB_DATABASE=database/database.sqlite php artisan test\`"
    echo "- Mode: single"
  fi
  echo "- Database: sqlite (file: \`database/database.sqlite\`)"
  echo
  echo "## Summary"
  [ -n "$SUMMARY_LINE" ] && echo "- $SUMMARY_LINE"
  [ -n "$DURATION_LINE" ] && echo "- $DURATION_LINE"
  [ -n "$TOTAL_COUNT" ] && echo "- Total tests: $TOTAL_COUNT"
  [ -n "$PASSED_COUNT" ] && echo "- Passed: $PASSED_COUNT"
  [ -n "$FAILED_COUNT" ] && echo "- Failed: $FAILED_COUNT"
  [ -n "$ASSERTIONS_COUNT" ] && echo "- Assertions: $ASSERTIONS_COUNT"
  echo
  if [ -n "$FAIL_HEADS" ] || [ -n "$FAIL_BLOCK" ]; then
    echo "## Failures"
    if [ -n "$FAIL_HEADS" ]; then
      echo
      echo "- Headers:"
      echo
      echo '```'
      echo "$FAIL_HEADS"
      echo '```'
    fi
    if [ -n "$FAIL_BLOCK" ]; then
      echo
      echo "- Details:"
      echo
      echo '```'
      echo "$FAIL_BLOCK"
      echo '```'
    fi
    echo
  else
    echo "## Failures"
    echo "- None"
    echo
  fi
  echo "## Raw Output"
  echo "- See \`$RAW\` for the full console output."
} > "$OUT"

echo "Wrote $OUT"
