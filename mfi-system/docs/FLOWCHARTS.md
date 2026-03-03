# LenDen MFI System – Process Flowcharts

Precise flowcharts for **Staff Portal** and **Client Portal** processes.  
Render the Mermaid diagrams in any Markdown viewer (e.g. GitHub, VS Code Mermaid extension, or [mermaid.live](https://mermaid.live)).

---

## Staff Portal

### 1. Staff Login

```mermaid
flowchart TD
    A([Staff opens /public/]) --> B{Already logged in?}
    B -->|Yes| C[Redirect to Dashboard]
    B -->|No| D[Show Login Form]
    D --> E[Enter username + password]
    E --> F[POST to User.php action=login]
    F --> G{Valid user + password_verify?}
    G -->|No| H[Show: Invalid username or password]
    H --> E
    G -->|Yes| I[Set session: user_id, username, full_name, role]
    I --> C
```

---

### 2. Staff Dashboard

```mermaid
flowchart TD
    A([Staff → Dashboard]) --> B{Logged in?}
    B -->|No| C[Redirect to index.php]
    B -->|Yes| D[Load Report::getDashboardStats]
    D --> E[Display: Active Clients, Active Loans, Pending, Monthly Collection]
    E --> F[Load Report::getLoanPortfolio]
    F --> G[Display portfolio summary]
    G --> H[Load Report::getOverdueLoans]
    H --> I[Display overdue list]
    I --> J([Dashboard view ready])
```

---

### 3. Clients (List / Search / Add / Edit / Delete)

```mermaid
flowchart TD
    A([Staff → Clients]) --> B{Logged in?}
    B -->|No| C[Redirect to index.php]
    B -->|Yes| D[GET search param optional]
    D --> E[Client::getAll search, page, limit]
    E --> F[Display table: Code, Name, Group, Phone, Email, Occupation, Status, Portal, Actions]

    F --> G{User action?}
    G -->|Search| H[GET ?search=...]
    H --> E

    G -->|Add Client| I[Open Add Client modal]
    I --> J[Fill: code, name, group, phone, email, occupation, etc.]
    J --> K[POST to ClientController / Client model]
    K --> L{Success?}
    L -->|Yes| M[Close modal, refresh list]
    L -->|No| N[Show error]

    G -->|Edit| O[Open Edit modal with client data]
    O --> P[Update fields, submit]
    P --> Q[POST update]
    Q --> L

    G -->|Delete| R[Confirm delete]
    R --> S[POST delete client_id]
    S --> T{Success?}
    T -->|Yes| M
    T -->|No| N
```

---

### 4. Groups (List / Add / Edit)

```mermaid
flowchart TD
    A([Staff → Groups]) --> B{Logged in?}
    B -->|No| C[Redirect to index.php]
    B -->|Yes| D[Group::getAll]
    D --> E[Display table: Code, Name, Description, Members, Status, Actions]

    E --> F{User action?}
    F -->|Add Group| G[Open modal: code, name, description]
    G --> H[POST create group]
    H --> I[Refresh list]

    F -->|Edit| J[Open edit modal]
    J --> K[POST update group]
    K --> I
```

---

### 5. Loans (List / New / Approve / Reject / Disburse / Record Payment)

```mermaid
flowchart TD
    A([Staff → Loans]) --> B{Logged in?}
    B -->|No| C[Redirect to index.php]
    B -->|Yes| D[GET search, status filter]
    D --> E[Loan::getAll search, status, page]
    E --> F[Display table with Actions per row]

    F --> G{User action?}

    G -->|New Loan| H[Open New Loan modal]
    H --> I[Select client, product, principal, term, rate, purpose]
    I --> J[POST create loan]
    J --> K[Loan status = pending]
    K --> L[Refresh list]

    G -->|Details| M[Open loan details / collateral modal]
    M --> L

    G -->|Approve pending| N[POST approve loan_id]
    N --> O[Status → approved]
    O --> L

    G -->|Reject pending| P[POST reject loan_id]
    P --> Q[Status → rejected]
    Q --> L

    G -->|Disburse approved| R[POST disburse loan_id]
    R --> S[Status → disbursed, set disbursement_date]
    S --> L

    G -->|Record Payment| T[Open Record Payment modal]
    T --> U[Set loan_id, enter amount, date, method]
    U --> V[POST Payment.php action=create]
    V --> W{Success?}
    W -->|Yes| X[Close modal, refresh]
    W -->|No| Y[Show error]
```

---

### 6. Payments (List / View Receipt)

```mermaid
flowchart TD
    A([Staff → Payments]) --> B{Logged in?}
    B -->|No| C[Redirect to index.php]
    B -->|Yes| D[Payment::getAll]
    D --> E[Payment::getStatistics, getDailyCollection]
    E --> F[Display: Today's Collection, Total Collected, Total Interest]
    F --> G[Display payments table: Receipt #, Loan #, Client, Amount, Interest, Date, Method]
    G --> H{Click Receipt?}
    H -->|Yes| I[Open receipt.php?id=payment_id in new tab]
    I --> J[Printable receipt HTML; Print / Save as PDF]
    H -->|No| K([Stay on Payments list])
```

---

### 7. Reports (Select Type / Generate / Download PDF)

```mermaid
flowchart TD
    A([Staff → Reports]) --> B{Logged in?}
    B -->|No| C[Redirect to index.php]
    B -->|Yes| D[Select report type: Dashboard, PAR, Cash Flow, Clients, Collection, Overdue, Client Statement]
    D --> E{Report type?}

    E -->|Dashboard| F[Report::getDashboardStats]
    F --> G[Show stats cards]

    E -->|PAR| H[Report::getPARReport]
    H --> I[Show portfolio at risk, PAR %, PAR 30 loans table]

    E -->|Cash Flow| J[Form: start_date, end_date]
    J --> K[Report::getCashFlowReport]
    K --> L[Show Cash In, Cash Out, Net]

    E -->|Clients| M[Report::getClientListReport]
    M --> N[Show clients table]

    E -->|Collection| O[Form: start_date, end_date]
    O --> P[Report::getCollectionReport]
    P --> Q[Show collection by date table]

    E -->|Overdue| R[Report::getOverdueLoans]
    R --> S[Show overdue loans table]

    E -->|Client Statement| T[Form: client_id, start_date, end_date]
    T --> U[Click Generate]
    U --> V[Report::getClientStatement]
    V --> W{Data found?}
    W -->|No| X[Show Client not found or Select client]
    W -->|Yes| Y[Show summary + Download PDF button]
    Y --> Z[Click Download PDF]
    Z --> AA[client_statement_pdf.php?client_id&start_date&end_date]
    AA --> AB[Output PDF download]
```

---

### 8. Staff Logout

```mermaid
flowchart TD
    A([Staff clicks Logout]) --> B[GET logout.php]
    B --> C[Destroy session]
    C --> D[Redirect to index.php]
    D --> E([Login page])
```

---

## Client Portal

### 1. Client Login

```mermaid
flowchart TD
    A([Client opens /customer/]) --> B{Already logged in?}
    B -->|Yes| C{must_activate?}
    C -->|Yes| D[Redirect to activate.php]
    C -->|No| E[Redirect to dashboard.php]
    B -->|No| F[Show Login Form: client_code, password]
    F --> G[POST to customer/index.php]
    G --> H{Client code found?}
    H -->|No| I[Show: Client code not found]
    I --> F
    H -->|Yes| J{Status = active?}
    J -->|No| K[Show: Account not active]
    K --> F
    J -->|Yes| L{Password set?}
    L -->|No| M[Show: No password set, link to set default]
    L -->|Yes| N{password_verify?}
    N -->|No| O[Show: Wrong password]
    O --> F
    N -->|Yes| P[Set session: client_id, client_code, names, must_activate]
    P --> Q{must_change_password?}
    Q -->|Yes| D
    Q -->|No| E
```

---

### 2. Account Activation (First-time set password)

```mermaid
flowchart TD
    A([Client → activate.php]) --> B{Logged in?}
    B -->|No| C[Redirect to index.php]
    B -->|Yes| D{Already activated?}
    D -->|Yes| E[Redirect to dashboard.php]
    D -->|No| F[Show form: new password, confirm, optional email/phone/address]
    F --> G[POST submit]
    G --> H{Validation: length ≥ 6, match?}
    H -->|No| I[Show error]
    I --> F
    H -->|Yes| J[Client::completeActivation id, new_password]
    J --> K[Optional: Client::update profile fields]
    K --> L[Set session must_activate = false]
    L --> M[Redirect to dashboard.php]
```

---

### 3. Client Dashboard

```mermaid
flowchart TD
    A([Client → Dashboard]) --> B{Logged in?}
    B -->|No| C[Redirect to index.php]
    B -->|Yes| D{must_activate?}
    D -->|Yes| E[Redirect to activate.php]
    D -->|No| F[Loan::getByClientId]
    F --> G[Payment::getPaymentsByClientId]
    G --> H[Compute: active loans, pending count]
    H --> I[Display: Active loans count, Pending count, Recent payments]
    I --> J[Links: My Loans, Payments, Profile, Apply Loan]
    J --> K([Dashboard view ready])
```

---

### 4. My Loans (List / Apply New Loan)

```mermaid
flowchart TD
    A([Client → My Loans]) --> B{Logged in?}
    B -->|No| C[Redirect to index.php]
    B -->|Yes| D{must_activate?}
    D -->|Yes| E[Redirect to activate.php]
    D -->|No| F[Loan::getByClientId]
    F --> G[Display list of loans with status]

    G --> H{Apply new loan?}
    H -->|No| I([Stay on list])
    H -->|Yes| J[Open apply form: product, principal, term, purpose]
    J --> K[POST to apply_loan.php]
    K --> L{Loan 30+ days overdue?}
    L -->|Yes| M[Return error: Clear overdue first]
    L -->|No| N{Principal in range? Term 1–60?}
    N -->|No| O[Return validation error]
    N -->|Yes| P[Loan::create client_id, product_id, principal, rate, term, purpose]
    P --> Q{Success?}
    Q -->|Yes| R[Return: Application submitted]
    Q -->|No| S[Return: Failed to submit]
```

---

### 5. Make Payment (Client)

```mermaid
flowchart TD
    A([Client → Make Payment]) --> B{Logged in?}
    B -->|No| C[Return JSON: Please log in]
    B -->|Yes| D[Select loan, enter amount, method, optional reference]
    D --> E[POST to make_payment.php]
    E --> F{loan_id, amount valid?}
    F -->|No| G[Return: Select loan and amount]
    F -->|Yes| H[Loan::getById]
    H --> I{Loan exists and client_id matches?}
    I -->|No| J[Return: Invalid loan]
    I -->|Yes| K{Loan status = disbursed?}
    K -->|No| L[Return: Payments only for disbursed loans]
    K -->|Yes| M[Payment::create loan_id, amount, method, date, notes]
    M --> N{Success?}
    N -->|Yes| O[Return: Payment recorded successfully]
    N -->|No| P[Return: Failed to record]
```

---

### 6. Profile (Update profile / Change password)

```mermaid
flowchart TD
    A([Client → Profile]) --> B{Logged in?}
    B -->|No| C[Redirect to index.php]
    B -->|Yes| D{must_activate?}
    D -->|Yes| E[Redirect to activate.php]
    D -->|No| F[Client::getById]
    F --> G[Show profile form and password form]

    G --> H{Submit which form?}

    H -->|Profile| I[POST action=profile]
    I --> J[Client::update name, email, phone, address, occupation, etc.]
    J --> K{Success?}
    K -->|Yes| L[Update session names, show success]
    K -->|No| M[Show: Failed to update]

    H -->|Password| N[POST action=password]
    N --> O{Current password correct?}
    O -->|No| P[Show: Current password incorrect]
    O -->|Yes| Q{New length ≥ 6, match confirm?}
    Q -->|No| R[Show validation error]
    Q -->|Yes| S[Client::completeActivation id, new_password]
    S --> T{Success?}
    T -->|Yes| U[Show: Password changed]
    T -->|No| M
```

---

### 7. Client Logout

```mermaid
flowchart TD
    A([Client clicks Logout]) --> B[GET customer/logout.php]
    B --> C[Destroy session]
    C --> D[Redirect to customer/index.php]
    D --> E([Client login page])
```

---

## Summary

| Portal   | Processes |
|----------|-----------|
| **Staff**  | Login, Dashboard, Clients (CRUD), Groups (list/add/edit), Loans (list/new/approve/reject/disburse/record payment), Payments (list/receipt), Reports (7 types + client statement PDF), Logout |
| **Client** | Login, Activation (first-time password), Dashboard, My Loans (list/apply), Make Payment, Profile (update/change password), Logout |

All flows assume the application base URL and existing database/config; redirects and file paths match the current codebase (`public/`, `customer/`, `web_app/`).
