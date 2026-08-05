# Task 4 — Policy Enforcement & Security Governance

Scenario (đề): pipeline phát hiện **1 Critical, 2 High, 2 Medium**.

## 1. Policy enforcement — điều kiện block/allow

```
                 ┌─────────────────────────────┐
   scan results  │  Severity gate (per finding) │
   ───────────►  └─────────────────────────────┘
                              │
      ┌───────────────────────┼───────────────────────┐
      ▼                       ▼                       ▼
   CRITICAL                 HIGH                   MEDIUM / LOW
   → BLOCK build          → BLOCK build            → WARN (allow)
   (fail pipeline)        (fail pipeline)          (ticket, không chặn)
      │                       │
      └──────────┬────────────┘
                 ▼
        Có exception hợp lệ?  ── no ──►  pipeline FAILS, không deploy
                 │ yes
                 ▼
        Time-boxed waiver (approved) ─► deploy được, kèm hạn xử lý + theo dõi
```

**Áp cho scenario:**
| Finding | Quyết định |
|---|---|
| 1 Critical | **BLOCK** — không deploy tới khi fix hoặc có waiver CISO |
| 2 High | **BLOCK** — như trên (approver Security Lead) |
| 2 Medium | **ALLOW + WARN** — tạo ticket, đưa vào backlog theo SLA |

Đây đúng chính sách gate đã hiện thực ở Task 1 (`ci/gate.py`: error→block, warning→pass) và Task 3 (SCA/image), chỉ khác đây mô tả ở tầng governance.

## 2. Exception / waiver — ai approve?
- **Có cho phép**, nhưng phải **time-boxed** (vd tối đa 14 ngày cho High, 7 ngày cho Critical) và có compensating control.
- Approver theo severity:
  | Severity | Approver | Điều kiện |
  |---|---|---|
  | Critical | **CISO** (hoặc uỷ quyền) | Phải có lý do business + compensating control + ngày hết hạn |
  | High | **Security Lead** | Lý do + kế hoạch fix |
  | Medium/Low | **Team Lead** | Ghi nhận vào backlog |
- Waiver ghi dạng **as-code** (file trong repo / annotation) → audit được, tự hết hạn, không "miệng".

## 3. Quy trình xử lý
| Câu hỏi | Trả lời |
|---|---|
| **Ai fix?** | Owner của service (dev team sở hữu code/dependency). Security team hỗ trợ triage & tư vấn fix, không fix hộ. |
| **SLA** | Critical ≤ **48h** · High ≤ **7 ngày** · Medium ≤ **30 ngày** · Low: best-effort/backlog |
| **Giao tiếp với Product** | Critical/High → thông báo ngay PO + Eng Manager, đưa vào sprint hiện tại (có thể phải hoãn feature). Dùng chung ticketing (Jira), 1 kênh Slack `#sec-findings`. Báo cáo trend hằng tuần. |

## 4. Vòng đời một finding
```
detect (CI scan) → triage (severity + exploitability) → assign owner
   → fix hoặc waiver(approved) → verify (rescan) → close → report (dashboard/KPI)
```
