# OLTE and OLRT in lended

**OLTE (Online Transaction Entry)** = the entry of data (e.g. recording a payment, submitting a loan application, updating client info).  
**OLRT (Online Real-Time)** = the processing of that data **immediately** after entry (e.g. update loan status, eligibility, and dashboards so the next view is current).

---

## OLTE entry points

| Transaction type | Entry point(s) | Action / Notes |
|------------------|----------------|----------------|
| **Payment** | **Staff:** AJAX POST to `web_app/models/Payment.php` with `action=create` (from the payment modal on `public/pages/loans/index.php`). **Customer:** POST to `customer/make_payment.php`. | Single "record payment" action per request. |
| **Loan** | **Staff:** `public/pages/loans/index.php` — "New Loan" form (POST to `web_app/models/Loan.php` with `action=create`), and AJAX approve / reject / disburse to `Loan.php`. **Customer:** POST to `customer/apply_loan.php`. | Each of create, approve, reject, disburse is a distinct OLTE event. |
| **Client / eligibility** | **Staff:** `public/pages/clients/index.php` — create and update via `web_app/models/Client.php` (POST `action=create` or `action=update`). **Approve / reject client:** `Client.php` with `action=approve_client` or `action=reject_client`. **Customer:** registration and activation flows. | Any update that can change eligibility (client status, income, or loan state) is an OLTE event. |

Every OLTE is a single, clear action (form submit or API call) and is logged in `audit_log` with an action prefix `OLTE_` (e.g. `OLTE_PAYMENT`, `OLTE_LOAN_CREATE`, `OLTE_CLIENT_UPDATE`).

---

## OLRT guarantees

After every OLTE transaction, the system immediately:

1. **Eligibility** — Eligibility is computed on demand from the current database in `Loan::checkEligibility()`. There is no cached eligibility; the next eligibility check (same or different user) always uses the latest data.
2. **Loan status** — When a payment is recorded, `Payment::create()` calls `updateLoanStatus()` in the same request, so loan status (e.g. completed when fully paid) is updated before the response is sent. Loan create/approve/reject/disburse are plain INSERT/UPDATE in the same request.
3. **Dashboards** — Staff and customer dashboards read from the database on each page load; there is no long-lived cache of stats. After any OLTE, the next dashboard or report view shows current data. The loans page uses `location.reload()` on successful payment/loan actions so the user sees updated data immediately.

---

## Testing checklist

**OLTE (audit log):**
- Record a payment (staff, from Loans page payment modal) → check `audit_log` for `OLTE_PAYMENT`.
- Record a payment (customer portal) → check `audit_log` for `OLTE_PAYMENT`.
- Create / approve / reject / disburse a loan (staff) → check `audit_log` for `OLTE_LOAN_CREATE`, `OLTE_LOAN_APPROVE`, `OLTE_LOAN_REJECT`, `OLTE_LOAN_DISBURSE`.
- Submit a loan application (customer) → check `audit_log` for `OLTE_LOAN_CREATE`.
- Create or update a client (staff) → check `audit_log` for `OLTE_CLIENT_CREATE` or `OLTE_CLIENT_UPDATE`.
- Approve or reject a client (staff) → check `audit_log` for `OLTE_CLIENT_APPROVE` or `OLTE_CLIENT_REJECT`.

**OLRT (immediate effect):**
- Record a payment that pays off a loan → open dashboard or loan list; loan status should be "completed" and stats updated.
- Approve or disburse a loan → run eligibility for that client (e.g. New Loan modal, select client); result should reflect the new loan state.
- Change client status to inactive → run eligibility for that client; result should be ineligible.
- After any OLTE, open dashboard (or let the page reload after submit); numbers should be current.
