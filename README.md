# AppSec / SecOps Engineer — Case Study Repo

Một repo, một app PHP (2 build: **vuln** và **fixed**), chạy **chỉ với Docker**. Bao gồm CI/CD + SAST,
Kubernetes deploy & hardening, và SCA / Container / IaC scanning — thể hiện rõ **before/after remediation**.

> Report chấm điểm: `report/AppSec_SecOps_CaseStudy_Report.pdf`.

## TL;DR — chạy toàn bộ

```bash
# 0. Cần: Docker Desktop đang chạy (WSL2 backend). Không cần cài kind/k3d/php/composer.
# 1. Dựng cluster Kubernetes (k3s trong Docker)
docker compose up -d
export KUBECONFIG=$PWD/k8s/kubeconfig/kubeconfig.yaml    # PowerShell: $env:KUBECONFIG="$PWD\k8s\kubeconfig\kubeconfig.yaml"
kubectl get nodes                                        # -> Ready

# 2. Task 1 — CI/CD pipeline + SAST (build, test, Semgrep, gate)
bash ci/run-pipeline.sh

# 3. Task 2 — deploy insecure -> scan -> hardened -> scan -> Kyverno block
bash k8s/scan/run-all.sh

# 4. Task 3 — SCA + image + IaC scanning
bash sca/run-all.sh
```

## Cấu trúc

| Đường dẫn | Nội dung |
|---|---|
| `app-vuln/` | PHP app **cố ý vulnerable** — image `casestudy/shop:vuln` (root, :80) |
| `app-fixed/` | Bản **remediated** — image `casestudy/shop:fixed` (non-root, :8080) |
| `.github/workflows/ci.yml` | 2 pipeline: vuln→`no-scan`, fixed→`with-scan` (abxst/actions), push GHCR |
| `ci/` | runner local (mirror CI) + SAST gate (`gate.py`) + reports |
| `k8s/manifests/insecure` · `hardened` | Task 2 — before(:vuln) / after(:fixed) |
| `k8s/policy/` | Kyverno admission policy (bonus) |
| `k8s/scan/` | kubesec / trivy k8s scripts + reports |
| `sca/` | Task 3 — trivy SCA/image/IaC scripts + reports |
| `report/` | PDF report chấm điểm |

## Tasks đã hoàn thành
Task 1 + Task 2 (bắt buộc) + **Task 3 và Task 4** (tự chọn — làm cả hai). Tổng 4/4.

| Task | Nội dung | Bằng chứng chạy thật |
|---|---|---|
| 1 | CI/CD + SAST (Semgrep) | `10 error → gate FAIL`, SQLi/cmd-inject verify khai thác được |
| 2 | K8s deploy + hardening | Trivy HIGH 3→0, kubesec -37→restricted, Kyverno chặn privileged |
| 3 | SCA + image + IaC (Trivy) | phpmailer 6 CVE, image 18 CRITICAL, Dockerfile DS-0002 |
| 4 | Policy governance | `governance/policy-logic.md` + `dashboard-mock.html` |

## Nộp (checklist)
- [x] Repo Phần 2 (cùng app, 2 build vuln/fixed, chỉ Docker)
- [x] PDF report — `report/AppSec_SecOps_CaseStudy_Report.pdf`
- [ ] Slide Phần 1 — nộp riêng (ngoài repo)
- [ ] Push GitHub public + gửi link email (thủ công)

## Giả lập những gì (minh bạch)

- **Cluster**: k3s thật chạy trong Docker (không phải mock) — thay cho kind/k3d để chỉ cần Docker.
- **CI**: `.github/workflows/ci.yml` chạy thật trên GitHub Actions — vuln dùng `no-scan`, fixed dùng `with-scan` (SAST+image scan+gated push GHCR). `ci/run-pipeline.sh` mirror local (Semgrep + `gate.py`) để chạy offline chỉ-với-Docker: app-vuln FAIL, app-fixed PASS.
- **Security tools**: Semgrep, Trivy, kubesec đều **chạy thật** qua official image, output thật trong `*/reports/`.
- Giới hạn: single-node cluster, không có external LB/ingress controller (dùng NodePort).
