# AppSec / SecOps Case Study — Report

**Repo:** một repository duy nhất, một app PHP với **2 build — `app-vuln` (before) và `app-fixed`
(after remediation)** — chạy **chỉ với Docker**.
**Đã hoàn thành:** Task 1 + Task 2 (bắt buộc) + Task 3 + Task 4 (cả hai tự chọn).
Toàn bộ scan là **công cụ thật** (Semgrep, Trivy, kubesec, Kyverno) — output thật trong `*/reports/`.
**Repo:** https://github.com/abxst/appsec_concung ·
**Image GHCR:** `ghcr.io/abxst/appsec_concung/app-vuln`, `ghcr.io/abxst/appsec_concung/app-fixed`.

---

## 1. Cách chạy (chỉ cần Docker Desktop)

```bash
docker compose up -d                                    # 1) cluster k3s trong Docker
export KUBECONFIG=$PWD/k8s/kubeconfig/kubeconfig.yaml    # PowerShell: $env:KUBECONFIG=...
kubectl get nodes                                       #   -> Ready

bash ci/run-pipeline.sh          # 2) Task 1: build->test->Semgrep SAST->gate (FAIL) ->deploy blocked
bash k8s/load-image.sh           # 3) đưa image app vào cluster
bash k8s/scan/run-all.sh         #    Task 2: insecure->scan->hardened->scan->Kyverno block
bash sca/run-all.sh              # 4) Task 3: SCA + image + IaC scan
# Task 4 governance: governance/policy-logic.md + mở governance/dashboard-mock.html
```
Không cần cài kind/k3d/php/composer/python — mọi thứ chạy trong container.

**Thiết kế "chỉ với Docker":** cluster K8s dùng `rancher/k3s` chạy trong docker-compose thay cho
kind/k3d (vốn cần binary trên host). Security tools chạy one-shot qua official image, không phải
service thường trú. CI runner local (`ci/run-pipeline.sh`) mirror `.github/workflows/ci.yml` để
demo offline; bản CI thật chạy trên GitHub Actions khi push.

---

## 2. App — subject xuyên suốt (2 build: vuln → fixed)

Cùng 1 app PHP, 2 thư mục để thể hiện **before/after remediation**:
- **`app-vuln/`** — cố ý vulnerable → image `casestudy/shop:vuln` (root, :80).
- **`app-fixed/`** — remediated → image `casestudy/shop:fixed` (non-root, :8080).

| Lỗ hổng (app-vuln) | Vị trí | Loại | Fix ở app-fixed |
|---|---|---|---|
| SQL injection | `login.php`,`search.php` | code — verify `admin'--` bypass | PDO prepared statement |
| OS command injection | `ping.php` | code — verify `;id`→`uid=33` | validate IP + `escapeshellarg` |
| Reflected XSS | `login.php`,`search.php` | code | `htmlspecialchars` output |
| Hardcoded secrets (Stripe/AWS/DB) | `config.php` | code | đọc `getenv()` |
| Weak hashing (md5) | `db.php` | code | `password_hash`/`verify` |
| Dependency RCE (phpmailer 5.2.16) | `composer.lock` | dependency | nâng `^6.9` (v6.12) |
| Dockerfile chạy root | `Dockerfile` | misconfig | `USER www-data`, :8080 |

**Verify remediation (chạy thật):** app-fixed → login `admin'--` trả *"Invalid credentials"* (không bypass);
`ping.php?host=127.0.0.1;id` trả *"Invalid host: must be an IP address"*. Pod chạy **non-root** (`uid=33`).

---

## 3. Task 1 — CI/CD Pipeline + SAST

Pipeline `test → build`. SAST = **Semgrep** (miễn phí, offline, ruleset PHP, xuất SARIF).
Gate `ci/gate.py` parse SARIF → **error = block, warning = pass**.

**CI (GitHub Actions) — 2 pipeline dùng reusable action `abxst/actions`:**
- `app-vuln` → **`no-scan`**: build + push image "before" (cố ý không scan để giữ image tham chiếu cho Task 2).
- `app-fixed` → **`with-scan`**: source SAST → build → image scan → **gated push** GHCR (bản fixed phải qua gate mới ship).
- `ci/run-pipeline.sh` mirror local (Semgrep + `gate.py`) chạy offline chỉ-với-Docker.

**Phân tích:**
- **Vì sao Semgrep:** nhẹ, offline, SARIF chuẩn, dễ nhúng — hợp team mỏng (SonarQube nặng, cần server; CodeQL khoá GitHub).
- **Stage nào:** SAST **sau checkout, trong build, trước push** — bản fixed chỉ push khi qua gate.
- **Block vs warning:** exploitable → RCE/breach/auth-bypass = block (SQLi, cmd-injection, XSS, live secret); code-smell = warning (giảm alert fatigue).

**Kết quả thật (artifact CI GitHub Actions — `security-reports/semgrep-report.json`, ruleset `p/php`):**
| | app-vuln | app-fixed |
|---|---|---|
| Semgrep | **9 ERROR + 1 WARNING** (2 SQLi, 6 XSS, 1 cmd-injection) | **0** |
| Gate | **FAIL → không ship** | **PASS → push GHCR** |
14 file scan (cả 2 app), toàn bộ finding nằm ở `app-vuln`, `app-fixed` sạch. Bản CI (`p/php`) copy tại
`ci/reports/ci-semgrep-report.json`. Local `run-pipeline.sh` thêm `p/security-audit`+`p/secrets` → bắt thêm
hardcoded Stripe key = **10 error** (chính sách gate y hệt: error→block).

---

## 4. Task 2 — Kubernetes Deploy & Hardening

Deploy image Task 1 lên k3s. `insecure` (image `:vuln`, root, :80) → scan → `hardened`
(image `:fixed`, non-root, :8080).

| # | Misconfig | Risk / khai thác | Fix |
|---|---|---|---|
| 1 | root | compromise = root, dễ escape | `runAsNonRoot`, uid 33 |
| 2 | privileged + priv-esc | container escape, mount host | `privileged:false`, drop ALL caps, readOnlyRootFS, seccomp |
| 3 | no limits | DoS noisy-neighbour | requests/limits |
| 4 | default SA + token mount | token lộ khi RCE | SA riêng, `automountServiceAccountToken:false` |
| 5 | SA = cluster-admin | **verify:** `can-i '*' '*'` → `yes`; RCE = chiếm cluster | Role namespaced least-priv |
| 6 | secret plain env | lộ trong git/manifest | `Secret` object + `secretKeyRef` |
| 7 | no NetworkPolicy | lateral movement | default-deny + allow tối thiểu |

**Least-privilege RBAC:** SA riêng mỗi workload, không mount token nếu app không gọi API, cấp Role
namespaced đúng `resource+verb+resourceName` tối thiểu — không ClusterRole/`*`.

**Rollout NetworkPolicy cho brownfield (visibility trước, enforcement sau):**
① quan sát traffic (Hubble/Calico flow) → ② viết allow theo quan sát → ③ audit/dry-run → ④ default-deny
từng namespace ít rủi ro trước → ⑤ enforce toàn bộ + alert khi có deny mới.

**Kết quả thật:** Trivy config `insecure` HIGH 3 → `hardened` HIGH **0**; kubesec `-37` → đạt PSS
`restricted`. **Bonus Kyverno:** pod privileged bị `admission webhook ... denied`, pod thường được tạo
→ defense-in-depth 2 lớp (PSS + Kyverno). App hardened (image `:fixed`) chạy **non-root** (`uid=33`),
listen :8080 nên **drop ALL caps, không cần NET_BIND_SERVICE** (least-privilege thật), health OK qua NodePort.

---

## 5. Task 3 — SCA + Container + IaC (đủ 3/3, dùng Trivy)

Chạy trên **cả 2 app** để thấy remediation đóng lỗ hổng (before/after):
| Scan | app-vuln | app-fixed |
|---|---|---|
| SCA (`composer.lock`) | phpmailer 5.2.16 → **6 CVE (2 CRITICAL RCE, 4 HIGH)** | phpmailer 6.12 → **0 HIGH/CRIT** |
| IaC (`Dockerfile`) | **DS-0002 HIGH** (no USER → root) | **0** (có `USER www-data`) |
| Image | **18 CRITICAL, 86 HIGH** (phần lớn base image `php:8.2-apache`) | giảm (multi-tag base + non-root) |

**Phân biệt & root cause:**
- **Do code** (SQLi/XSS) → SAST bắt → fix ở **code** (prepared stmt, escape).
- **Do dependency** (phpmailer RCE) → SCA bắt → fix ở **dependency** (nâng `^6.9`).
- **Misconfig** (root) → IaC bắt → fix ở **Dockerfile/manifest** (`USER`, securityContext).
- **CRITICAL của image** → do **base image** → fix bằng đổi/pin **digest** base mới + rebuild định kỳ.
Bản `app-fixed` đóng 3/4 nhóm ngay trong repo; nhóm base-image là quy trình rebuild định kỳ.
Nguyên tắc: fix "gần gốc nhất" theo nguồn CVE.

---

## 6. Task 4 — Policy Enforcement & Governance

Scenario 1 Critical/2 High/2 Medium: **Critical+High = BLOCK**, **Medium = warn+ticket**. Waiver
time-boxed, approver theo severity (Critical→CISO, High→Security Lead). SLA: Critical ≤48h, High ≤7d,
Medium ≤30d. Owner fix = dev team sở hữu service; Security triage/hỗ trợ. Dashboard mock 2 view
(CISO/BOD xem KPI+rủi ro; Dev xem finding+SLA+build status). Chi tiết: `governance/policy-logic.md`,
`governance/dashboard-mock.html`.

---

## 7. Giả lập gì / giới hạn (minh bạch)
- **Không mock:** k3s là Kubernetes thật; Semgrep/Trivy/kubesec/Kyverno chạy thật, output thật.
- **Giả lập:** CI runner local mirror GitHub Actions để chạy offline; single-node cluster (không test
  multi-node scheduling), dùng NodePort thay LoadBalancer/Ingress thật.
- `app-vuln` cố ý giữ lỗ hổng để demo chuỗi phát hiện; `app-fixed` là bản đã đóng lỗ hổng.

## 8. KPI đề xuất (BOD)
① % namespace có NetworkPolicy default-deny · ② MTTR Critical/High (SLA ≤48h) · ③ % truy cập đặc quyền qua ZTNA+MFA.
