# LenDen MFI System – Use Case Diagrams

Detailed use case diagrams for **Client** and **Staff** actors. The system boundary is **LenDen MFI System** (Staff Portal + Client Portal).  
Render with any Mermaid-capable viewer (e.g. GitHub, VS Code, [mermaid.live](https://mermaid.live)).

---

## 1. Overview – Both Actors and System Boundary

```mermaid
flowchart TB
    subgraph system[" System Boundary: LenDen MFI System "]
        subgraph staff_uc[" Staff use cases "]
            S1(("Login"))
            S2(("View Dashboard"))
            S3(("Manage Clients"))
            S4(("Manage Groups"))
            S5(("Manage Loans"))
            S6(("Record Payment"))
            S7(("View Payments & Receipts"))
            S8(("Generate Reports"))
            S9(("Logout"))
        end
        subgraph client_uc[" Client use cases "]
            C1(("Login"))
            C2(("Activate Account"))
            C3(("View Dashboard"))
            C4(("View My Loans"))
            C5(("Apply for Loan"))
            C6(("Make Payment"))
            C7(("View Payments"))
            C8(("Manage Profile"))
            C9(("Change Password"))
            C10(("Logout"))
        end
    end

    Staff((Staff)) --> S1 & S2 & S3 & S4 & S5 & S6 & S7 & S8 & S9
    Client((Client)) --> C1 & C2 & C3 & C4 & C5 & C6 & C7 & C8 & C9 & C10
```

---

## 2. Staff – Detailed Use Case Diagram

```mermaid
flowchart LR
    Staff((Staff))

    subgraph auth[" Authentication "]
        UC_S1(("Login to Staff Portal"))
        UC_S2(("Logout"))
    end

    subgraph dashboard[" Dashboard "]
        UC_S3(("View Dashboard"))
    end

    subgraph clients[" Client Management "]
        UC_S4(("View Clients List"))
        UC_S5(("Search Clients"))
        UC_S6(("Add Client"))
        UC_S7(("Edit Client"))
        UC_S8(("Delete Client"))
    end

    subgraph groups[" Group Management "]
        UC_S9(("View Groups List"))
        UC_S10(("Add Group"))
        UC_S11(("Edit Group"))
    end

    subgraph loans[" Loan Management "]
        UC_S12(("View Loans List"))
        UC_S13(("Filter Loans by Status"))
        UC_S14(("Create New Loan"))
        UC_S15(("View Loan Details & Collateral"))
        UC_S16(("Approve Loan"))
        UC_S17(("Reject Loan"))
        UC_S18(("Disburse Loan"))
    end

    subgraph payments[" Payment & Receipts "]
        UC_S19(("Record Payment"))
        UC_S20(("View Payments List"))
        UC_S21(("View Payment Statistics"))
        UC_S22(("Print / Save Receipt as PDF"))
    end

    subgraph reports[" Reports "]
        UC_S23(("View Dashboard Report"))
        UC_S24(("View PAR Report"))
        UC_S25(("View Cash Flow Report"))
        UC_S26(("View Clients Report"))
        UC_S27(("View Collection Report"))
        UC_S28(("View Overdue Loans Report"))
        UC_S29(("Generate Client Statement PDF"))
    end

    Staff --> auth & dashboard & clients & groups & loans & payments & reports
```

**Staff use cases – brief description**

| Use case | Description |
|----------|-------------|
| Login to Staff Portal | Authenticate with username and password; redirect to dashboard. |
| Logout | End session; redirect to staff login. |
| View Dashboard | See active clients, active loans, pending loans, monthly collection, portfolio, overdue. |
| View Clients List | List all clients with code, name, group, contact, status, portal status. |
| Search Clients | Filter list by search term. |
| Add Client | Create client (code, name, group, phone, email, occupation, etc.). |
| Edit Client | Update client details. |
| Delete Client | Remove client (with confirmation). |
| View Groups List | List groups (code, name, description, members, status). |
| Add Group | Create group (code, name, description). |
| Edit Group | Update group. |
| View Loans List | List loans with client, principal, rate, term, status. |
| Filter Loans by Status | Filter by pending / approved / disbursed. |
| Create New Loan | Create loan for a client (client, product, principal, term, rate, purpose). |
| View Loan Details & Collateral | Open loan details and collateral info. |
| Approve Loan | Set loan status from pending to approved. |
| Reject Loan | Set loan status from pending to rejected. |
| Disburse Loan | Set approved loan to disbursed; set disbursement date. |
| Record Payment | Enter payment for a loan (amount, date, method) from Loans or Payments. |
| View Payments List | List all payments with receipt #, loan, client, amount, date, method. |
| View Payment Statistics | See today’s collection, total collected, total interest. |
| Print / Save Receipt as PDF | Open printable receipt; use browser Print/Save as PDF. |
| View Dashboard Report | Summary stats on reports page. |
| View PAR Report | Portfolio at risk, PAR %, PAR 30 loans. |
| View Cash Flow Report | Cash in/out/net for date range. |
| View Clients Report | Client list with total loans and borrowed. |
| View Collection Report | Collections by date (count, total, principal, interest). |
| View Overdue Loans Report | List of overdue loans. |
| Generate Client Statement PDF | Select client and period; download structured PDF statement. |

---

## 3. Client – Detailed Use Case Diagram

```mermaid
flowchart LR
    Client((Client))

    subgraph auth[" Authentication "]
        UC_C1(("Login to Client Portal"))
        UC_C2(("Activate Account"))
        UC_C3(("Logout"))
    end

    subgraph dashboard[" Dashboard "]
        UC_C4(("View Dashboard"))
    end

    subgraph loans[" Loans "]
        UC_C5(("View My Loans"))
        UC_C6(("Apply for Loan"))
    end

    subgraph payments[" Payments "]
        UC_C7(("View My Payments"))
        UC_C8(("Make Payment"))
    end

    subgraph profile[" Profile "]
        UC_C9(("View Profile"))
        UC_C10(("Update Profile"))
        UC_C11(("Change Password"))
    end

    Client --> auth & dashboard & loans & payments & profile
```

**Client use cases – brief description**

| Use case | Description |
|----------|-------------|
| Login to Client Portal | Enter client code and password; redirect to activation if first time, else dashboard. |
| Activate Account | First-time: set new password and optionally update email/phone/address; then access full portal. |
| Logout | End session; redirect to client login. |
| View Dashboard | See active loans count, pending count, recent payments, links to loans/payments/profile. |
| View My Loans | List own loans with status (pending, approved, disbursed, completed, etc.). |
| Apply for Loan | Submit new loan (product, amount, term, purpose); blocked if 30+ days overdue. |
| View My Payments | List own payment history (receipt, loan, amount, date). |
| Make Payment | Choose disbursed loan, enter amount and method; record payment (client portal). |
| View Profile | See own profile (name, contact, address, occupation, etc.). |
| Update Profile | Edit name, email, phone, address, occupation, employer, income, emergency contact, dependents. |
| Change Password | Change password (current password, new, confirm). |

---

## 4. Include / Extend (Summary)

| Relationship | Use case | Included / Extended use case |
|--------------|----------|------------------------------|
| **Include** | Record Payment (Staff) | View Loans List (staff selects loan to record payment) |
| **Include** | Generate Client Statement PDF | View Reports, Select client & period |
| **Include** | Apply for Loan (Client) | View My Loans (client sees loans before applying) |
| **Include** | Make Payment (Client) | View My Loans (client selects disbursed loan) |
| **Extend** | Login (Client) | Activate Account (extends when must_change_password = true) |
| **Extend** | Update Profile (Client) | Change Password (alternative action on same Profile screen) |

---

## 5. Single-Page View – Staff Use Cases (Compact)

```mermaid
flowchart TB
    A((Staff))
    A --> B(("Login"))
    A --> C(("View Dashboard"))
    A --> D(("Manage Clients: List / Search / Add / Edit / Delete"))
    A --> E(("Manage Groups: List / Add / Edit"))
    A --> F(("Manage Loans: List / Filter / Create / Details / Approve / Reject / Disburse"))
    A --> G(("Record Payment"))
    A --> H(("View Payments & Receipts"))
    A --> I(("Generate Reports: Dashboard, PAR, Cash Flow, Clients, Collection, Overdue, Client Statement PDF"))
    A --> J(("Logout"))
```

---

## 6. Single-Page View – Client Use Cases (Compact)

```mermaid
flowchart TB
    A((Client))
    A --> B(("Login"))
    A --> C(("Activate Account"))
    A --> D(("View Dashboard"))
    A --> E(("View My Loans"))
    A --> F(("Apply for Loan"))
    A --> G(("View My Payments"))
    A --> H(("Make Payment"))
    A --> I(("View / Update Profile"))
    A --> J(("Change Password"))
    A --> K(("Logout"))
```

---

## 7. Actor–System Context

```mermaid
flowchart LR
    subgraph external[" External Actors "]
        Staff((Staff))
        Client((Client))
    end

    subgraph lenden[" LenDen MFI System "]
        direction TB
        SP[Staff Portal]
        CP[Client Portal]
        DB[(Database)]
        SP --- DB
        CP --- DB
    end

    Staff -->|Uses| SP
    Client -->|Uses| CP
```

Staff interacts only with the Staff Portal; Client only with the Client Portal. Both portals use the same database (clients, loans, payments, users, groups, etc.).

---

*Use case names and groupings match the current codebase (public/, customer/, web_app/).*
