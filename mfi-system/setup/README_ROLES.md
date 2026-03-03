# Roles and Default Accounts

## Roles

| Role | Description | Access |
|------|-------------|--------|
| **Admin** | System owner / full control | Create users, all settings, all data, reports, approve loans, manage groups |
| **Manager** | Loan approver | View all clients/loans/payments, approve/reject/disburse loans, all reports. Cannot create users or manage groups (can view groups). |
| **Loan Officer** | Data entry / field staff | Register clients, create loans, record payments. Sees **only clients they registered** and their loans/payments. Cannot approve loans or access Reports. |

## Create Manager and Loan Officer accounts

1. **Allow the new role in the database** (run once in phpMyAdmin):
   - Open `setup/add_roles_and_seed_users.sql` and run it (adds `loan_officer` to the `users.role` enum).

2. **Create the default Manager and Loan Officer users** (run once):
   - From project root: `php setup/seed_manager_and_officer.php`
   - Or in browser: `http://localhost/mfi-system/setup/seed_manager_and_officer.php`

Default logins after running the seed:

| Username | Password    | Role         |
|----------|-------------|--------------|
| manager  | manager123  | Manager      |
| officer  | officer123  | Loan Officer |

Admin remains: **admin** / **admin123** (from main schema).

## Adding more users

Log in as **admin**, go to **Users**, and click **Add User**. Choose role: Admin, Manager, or Loan Officer.
