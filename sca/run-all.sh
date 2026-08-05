#!/usr/bin/env bash
# Task 3: SCA + container image + IaC scanning, all via Trivy. Only Docker needed.
# Scans BOTH apps so the vuln/fixed contrast is visible (vuln has CVEs, fixed is clean).
set -u
cd "$(dirname "$0")/.." || exit 2
ROOT="$(pwd -W 2>/dev/null || pwd)"
trivy() { MSYS_NO_PATHCONV=1 docker run --rm -v "$ROOT:/src" -v /var/run/docker.sock:/var/run/docker.sock aquasec/trivy:latest "$@"; }
mkdir -p sca/reports

for app in app-vuln app-fixed; do
  tag="${app#app-}"
  echo "######################## $app ########################"
  echo "### 1. SCA — dependency vulnerabilities (composer.lock)"
  trivy fs --scanners vuln --severity HIGH,CRITICAL "/src/$app"
  trivy fs --scanners vuln -f json -o "/src/sca/reports/trivy-sca-$tag.json" "/src/$app"

  echo "### 2. Container image scan — casestudy/shop:$tag"
  trivy image --severity HIGH,CRITICAL "casestudy/shop:$tag"
  trivy image -f json -o "/src/sca/reports/trivy-image-$tag.json" "casestudy/shop:$tag"

  echo "### 3. IaC — Dockerfile"
  trivy config --severity HIGH,CRITICAL "/src/$app/Dockerfile"
  trivy config -f json -o "/src/sca/reports/trivy-iac-$tag.json" "/src/$app/Dockerfile"
done
echo "### IaC — compose + k8s manifests"
trivy config --severity HIGH,CRITICAL /src/docker-compose.yml /src/k8s/manifests
echo "Done. Reports in sca/reports/"
