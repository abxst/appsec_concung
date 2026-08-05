#!/usr/bin/env bash
# Task 2 end-to-end demo: deploy insecure -> scan -> deploy hardened -> scan -> policy block.
# Requires: docker compose up -d  (cluster running) and KUBECONFIG exported.
set -u
cd "$(dirname "$0")/../.." || exit 2
ROOT="$(pwd -W 2>/dev/null || pwd)"
export KUBECONFIG="${KUBECONFIG:-$PWD/k8s/kubeconfig/kubeconfig.yaml}"
trivy() { MSYS_NO_PATHCONV=1 docker run --rm -v "$ROOT:/src" aquasec/trivy:latest "$@"; }

echo "### 0. Load app image into cluster"
bash k8s/load-image.sh

echo "### 1. Deploy INSECURE + scan"
kubectl apply -f k8s/manifests/insecure/deployment.yaml
kubectl -n shop rollout status deploy/shop --timeout=90s
trivy config --quiet -f json -o /src/k8s/scan/reports/trivy-insecure.json /src/k8s/manifests/insecure
echo "Proof of over-permissioned SA:"
kubectl auth can-i '*' '*' -A --as=system:serviceaccount:shop:default

echo "### 2. Deploy HARDENED + rescan"
kubectl delete clusterrolebinding shop-default-admin --ignore-not-found
kubectl apply -f k8s/manifests/hardened/deployment.yaml
kubectl -n shop rollout status deploy/shop --timeout=90s
trivy config --quiet -f json -o /src/k8s/scan/reports/trivy-hardened.json /src/k8s/manifests/hardened

echo "### 3. (Bonus) Kyverno admission policy blocks privileged"
kubectl apply -f k8s/policy/kyverno-disallow-privileged.yaml
sleep 5
echo "Trying to launch a privileged pod (expect REJECTED):"
kubectl -n shop run evil --image=busybox --privileged --restart=Never --command -- sleep 1 \
  && echo "!! policy did NOT block" || echo ">> blocked by Kyverno (expected)"

echo "Done. Reports in k8s/scan/reports/"
