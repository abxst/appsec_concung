#!/usr/bin/env bash
# Local mirror of .github/workflows/ci.yml — runs both pipelines with ONLY Docker.
# Demonstrates the SAST gate: app-vuln FAILS (blocked), app-fixed PASSES.
set -u
cd "$(dirname "$0")/.." || exit 2
ROOT="$(pwd -W 2>/dev/null || pwd)"

run_one() {
  local app="$1" tag="$2"
  echo "==================== $app ===================="
  echo "-- build --"
  docker build -t "casestudy/shop:$tag" "./$app" || { echo "build failed"; return 2; }
  echo "-- lint --"
  docker run --rm -v "$ROOT/$app:/a" -w /a php:8.2-cli \
    sh -c 'find . -name "*.php" -not -path "./vendor/*" -print0 | xargs -0 -n1 php -l' \
    || { echo "lint failed"; return 2; }
  echo "-- SAST (Semgrep) --"
  mkdir -p ci/reports
  docker run --rm -v "$ROOT:/src" -w /src semgrep/semgrep \
    semgrep scan --config=p/php --config=p/security-audit --config=p/secrets \
    --sarif --output="ci/reports/semgrep-$tag.sarif" "$app"
  echo "-- gate --"
  docker run --rm -v "$ROOT:/src" -w /src python:3-slim \
    python ci/gate.py "ci/reports/semgrep-$tag.sarif"
  return $?
}

run_one app-vuln  vuln;  VULN=$?
run_one app-fixed fixed; FIXED=$?

echo "==================== SUMMARY ===================="
echo "app-vuln  gate: $([ $VULN  -eq 0 ] && echo PASS || echo 'FAIL (blocked — expected)')"
echo "app-fixed gate: $([ $FIXED -eq 0 ] && echo 'PASS (deployable)' || echo FAIL)"
# pipeline is healthy when the vulnerable app is blocked AND the fixed app passes
[ $VULN -ne 0 ] && [ $FIXED -eq 0 ]
