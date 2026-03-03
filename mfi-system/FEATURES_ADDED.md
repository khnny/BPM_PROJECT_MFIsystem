# MFI System – Features Added (Foundational & BPM)

This document lists the features that were added to match the foundational modules and BPM differentiators. **Run the schema migration first** (see below).

---

## 1. Schema migration (run first)

**File:** `setup/mfi_schema_v2_migration.sql`

Run this in phpMyAdmin (after your existing schema). It creates:

- **groups** – Solidarity circles for joint liability; clients can be assigned to a group.
- **loan_products** – Product catalog (Individual, Group, Emergency, SME) with interest rate, min/max amount, term, schedule type.
- **collateral** – Assets held as security against a loan.
- **audit_log** – Immutable audit trail (who did what, when).
- **client_documents** – Store document type and file path for IDs, proof of address, etc.
- New **client** columns: `group_id`, `emergency_contact_name`, `emergency_contact_phone`, `dependents_count`, `photo_path`.
- New **loan** column: `product_id` (optional link to product).
- Extended **loan** status: `draft`, `under_review`, `pending`, `approved`, `rejected`, `disbursed`, `completed`, `defaulted`.

If you get “duplicate column” or “duplicate key” errors, skip those lines (they were already applied).

---

## 2. Foundational modules added

### Client management (CRM)

- **Group / solidarity circle:** Tables and models for groups; clients can be linked to a group (`group_id`). Use the new **Group** model and add group selection to the client form when you integrate.
- **Dependents & emergency contact:** Schema has `emergency_contact_name`, `emergency_contact_phone`, `dependents_count`. Add these fields to the client add/edit form and **Client** model create/update.
- **Documents:** Table `client_documents` and optional `photo_path` on clients. You can add an upload form that saves file path and type (ID, proof of address, photo).

### Loan management

- **Product catalog:** Table `loan_products` and **LoanProduct** model. Default products are inserted by the migration (Individual, Group, Emergency, SME). Use `LoanProduct::getActiveForDropdown()` and link loans to `product_id`; use product’s rate and term when creating a loan.
- **Workflow statuses:** Loan status now includes `draft` and `under_review`. You can use: Draft → Under Review → Approved → Disbursed, or Rejected.
- **Collateral:** Table **collateral** and **Collateral** model. Add collateral rows per loan (description, type, estimated value). Use `Collateral::getByLoanId($loanId)` and a small form to add/remove collateral on the loan screen.

### Payment processing

- **Receipt:** **Printable receipt** at `public/receipt.php?id=<payment_id>`. Use “Print / Save as PDF” in the browser. The Payments list has a **Receipt** link per payment.

### Reporting & analytics

- **PAR (Portfolio at Risk):** In **Reports** → **PAR**: total disbursed portfolio, amount at risk, PAR %, and list of loans 30+ days overdue.
- **Client statement:** In **Reports** → **Client Statement**: choose client and date range; view loans and payments. Use “Print statement” for a printable version.
- **Cash flow:** In **Reports** → **Cash Flow**: choose date range; see Cash In (repayments), Cash Out (disbursements), and Net Cash Flow.

---

## 3. BPM / automation added

- **Audit trail:** Function `auditLog($db, $action, $entityType, $entityId, $details)` in `config.php`. Call it from controllers when approving loans, recording payments, etc. Writes to `audit_log` (if the table exists).
- **Overdue escalation (freeze new loans):** In the **customer portal**, if the client has any disbursed loan **30+ days overdue**, they cannot submit a new loan application; they see a message to clear the overdue loan first.
- **Loan constants:** `LOAN_STATUS_DRAFT` and `LOAN_STATUS_UNDER_REVIEW` are defined in config for workflow use.

---

## 4. Models and helpers added

| File | Purpose |
|------|--------|
| `web_app/models/Group.php` | CRUD and dropdown for groups. |
| `web_app/models/LoanProduct.php` | Product catalog and dropdown. |
| `web_app/models/Collateral.php` | List/add/delete collateral by loan. |
| `config.php` | `auditLog($db, ...)` for audit_log. |
| `Report.php` | `getPARReport()`, `getCashFlowReport()`, `getClientStatement()`. |
| `public/receipt.php` | Printable payment receipt (HTML → Print/PDF). |
| `customer/apply_loan.php` | Check: block new application if client has loan 30+ days overdue. |

---

## 5. What you still need to do in the UI

1. **Run** `setup/mfi_schema_v2_migration.sql` in phpMyAdmin.
2. **Client form:** Add fields for emergency contact, dependents count, and group (dropdown from **Group::getActiveForDropdown()**). Optionally add document/photo upload and save to `client_documents` / `photo_path`.
3. **Loan form:** Add product dropdown (**LoanProduct::getActiveForDropdown()**); on select, fill interest rate and default term from the product. Optionally add “Draft” / “Under review” and a collateral section (list + add/remove using **Collateral** model).
4. **Reports:** PAR, Cash flow, and Client statement are already on the Reports page; use the new tabs.
5. **Audit:** Where you want logging, call `auditLog($db, 'LOAN_APPROVE', 'loan', $loanId, 'Approved LN-xxx');` (and similar for other actions).

---

## 6. Not implemented (for future work)

- Automated SMS/Email (would need a provider or mailer).
- In-app messaging.
- Automated loan eligibility scoring (e.g. auto-approve under $500 if good history).
- Automated disbursement trigger to accounting.
- Day 1 / Day 7 automated reminders (need cron + SMS/email).
- Predictive alerts dashboard.
- Loan officer performance dashboard.
- Full document management (expiry alerts, etc.).
- Mobile/offline interface.
- Smart loan restructuring workflow (multi-step approval + new schedule + SMS).

These can be added later with the current schema and models as a base.
