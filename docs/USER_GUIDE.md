# DFMS User and Administrator Guide

Dairy Farm Management System — a multi-farm, double-entry application for
livestock, milk, health, breeding, feed, inventory, sales, finance, employees,
reports and IoT sensors.

The interface is available in English, Bangla and Hindi; switch language from
the top bar. Every screen is permission-driven, so menu items you cannot use
are hidden automatically.

> A printable HTML edition of this guide ships at
> [`public/user-guide.html`](../public/user-guide.html) and is served at
> `/user-guide.html`. It covers the same features with screenshots-free,
> print-friendly styling.

## 1. Signing in and farm context

1. Open the site URL (for example `http://localhost/dfms/`).
2. Sign in with your email and password. Sessions expire after a period of
   inactivity; use **Profile** to change your password or details.
3. Use the **farm switcher** in the top bar to change the active farm. Every
   list, form, report and API call is limited to the selected farm unless your
   role also grants cross-farm access.
4. Administrators can open **Dashboard → Farm comparison** to compare several
   farms side by side.

If you have no farm assigned, ask an administrator to add you to a farm and a
role.

## 2. Roles and permissions

Permissions follow the pattern `<module>.view/create/edit/delete` or
`<module>.manage`. Notable ones:

| Permission | Allows |
| --- | --- |
| `finance.view` | Read chart of accounts, journals, registers and reports |
| `finance.journal.create` | Create draft journals |
| `finance.journal.post` | Post drafts (immutable afterwards) |
| `finance.journal.reverse` | Reverse a posted journal |
| `finance.account.manage` | Manage accounts and reconcile bank statements |
| `payroll.process` | Generate payroll drafts |
| `payroll.approve` | Approve, post and pay payroll |
| `iot.view` / `iot.manage` | Read devices/readings/alerts / register and rotate secrets |
| `iot.ingest` | Send readings through the ingestion API |

Administrators manage users, roles and farms under **Admin**. Sensitive
payroll and finance data should only be granted to the staff who need it.

## 3. Livestock

- **Animals**: register an animal with code, tag, breed, shed, sex, birth date,
  status and purchase details. Open an animal to see its timeline (milk, health,
  breeding, transfers, sales, mortality).
- **Sheds, breeds, species**: master data used by animals and milk records.
- **Transfers** move an animal between sheds with an effective date.
- **Sales** and **mortality** close the animal's productive life and keep the
  history visible; they cannot be silently deleted.

Codes must be unique within a farm. The app blocks invalid dates (for example a
birth date in the future) and inconsistent sex/status combinations.

## 4. Milk

- **Production**: record morning/evening/other session litres per animal, with
  fat, protein, SNF, density and temperature. One record per animal, date and
  session; duplicates are rejected. Session totals reconcile to the dashboard.
- **Quality tests**: capture adulteration, temperature, somatic cell count and
  other checks. The collection workflow only accepts tested milk.
- **Collections**: allocate animal production to a collection batch and record
  measured volume. Allocation and measured volume must reconcile within the
  configured tolerance before a batch can be closed.
- **Rejections**: record rejected quantity and reason; rejected milk never posts
  to sales.
- **Products**: milk products (toned, full cream, curd, etc.) used by sales.

## 5. Health

- **Vaccines** and **medicines** are master data with withdrawal periods,
  reorder levels and expiry tracking.
- **Vaccinations**: record animal, vaccine, date, dose and next due date. The
  due list (and the daily reminder job) derives the next dose per animal and
  vaccine, so a later dose clears the earlier reminder.
- **Treatments**: capture diagnosis, medicine lines, dosage and duration.
  Medicine issue reduces inventory at batch cost and posts the consumption
  journal; expired batches are never used.
- **Clinical exams / deworming** and other records keep the animal timeline
  complete.

## 6. Breeding

- **Heat / insemination** records capture heat date, method, bull/semen and
  technician.
- **Pregnancy diagnosis** sets the result and expected calving date; invalid
  sequences are rejected.
- **Calving** registers the calf (or calves), updates the dam's status and
  creates the calf animal record.
- Due reminders for pregnancy checks and calving appear in notifications.

## 7. Feed

- **Feed products** and **recipes** (with recipe items) define rations.
- **Feed consumption** records recipe/product quantity per shed or animal;
  consumption reduces the stock ledger first-expiry-first-out and posts cost to
  the feed expense account.
- **Feed cost** reports reconcile to the stock ledger and journals.

## 8. Inventory and purchasing

- **Products, categories and batches**: products carry SKU, unit, reorder level
  and batch tracking. Batches carry received/available quantity, unit cost and
  expiry.
- **Suppliers** and **purchase orders**: raise an order, then receive it through
  a **goods receipt (GRN)**. Receiving creates batches, updates stock and posts
  the purchase journal.
- **Stock ledger** shows every movement; opening balances and adjustments are
  supported.
- **Supplier payments** reduce the payable and post a cash/bank journal.
- Low-stock and expiry reminders are generated by the daily reminder job and
  shown on the dashboard.

## 9. Sales and distribution

- **Customers** hold contact, credit limit and opening balance.
- **Sales invoices** support multiple lines, discounts (approval required above
  the limit), tax and totals. Posting creates the receivable journal; drafts can
  be edited, posted invoices cannot.
- **Customer receipts** allocate payments to open invoices; the customer balance
  reconciles to posted invoices less receipts.
- **Deliveries** and **subscriptions** schedule recurring routes and quantities;
  completing a delivery records the drop and updates the schedule.

## 10. Finance

- **Chart of accounts** groups assets, liabilities, equity, income and expense.
  The seeded chart includes cash `1000`, bank `1010`, receivables `1100`,
  payables `2000`, tax `2200` and salaries `6200`.
- **Fiscal years and periods**: posting is only allowed in an open period; a
  closed period rejects postings.
- **Journals**: create a draft with balanced debit/credit lines, then post it.
  Posted journals are immutable; corrections are made by **reversing** the
  entry, which creates an equal and opposite posted journal. Both remain
  visible for audit.
- **Cash/bank registers** group the accounts used by receipts, payments and
  reconciliation.
- **Expense vouchers** record operating expenses; **budgets** track planned
  amounts.
- **Bank reconciliation**: capture the statement closing balance for a register
  and date, compare it with the posted ledger balance, then mark it reconciled.
  Reconciled statements are permanent; drafts can be discarded.
- **Statements**: trial balance, profit & loss and balance sheet are generated
  from posted ledger lines and reconcile to the ledger.

## 11. Employees and payroll

- **Employees**: maintain code, name, contact, designation, department, salary
  type, basic salary and status.
- **Attendance**: one record per employee and date (duplicates are rejected);
  statuses include present, absent, leave, half day, holiday and transfer.
- **Payroll runs**: choose a period; the system generates draft items for active
  employees, prorating attendance where configured.
  1. **Generate** creates a draft (multiple drafts are allowed).
  2. **Approve** locks the draft and blocks a second run for the same period.
  3. **Post** creates the accrual journal: debit salaries, credit net payable
     and deductions payable.
  4. **Pay** records salary payment from cash or bank and marks the run paid.
  5. **Discard** removes a draft only.
- Payroll data is restricted to `payroll.process` and `payroll.approve`.

## 12. Reports and exports

Reports cover milk, livestock, health, feed, inventory, sales, finance and
payroll, plus financial statements. Use the date range controls; totals are
computed server-side.

Any on-screen table can be exported to CSV, XLSX, PDF or printed from the
export control. Exports respect the current filters and farm scope.

## 13. IoT devices

- **Devices**: register a sensor or gateway with a code, type, name and status.
  The secret is generated automatically and shown **once**; copy it into the
  device configuration. If it is lost, rotate it from the device screen.
- **Readings**: the ingestion API accepts authenticated readings and stores the
  latest values. Duplicate payloads (same device, metric and time) are treated
  idempotently.
- **Alerts**: readings outside the configured thresholds create alerts and
  notifications. A later reading inside the threshold resolves the open alert.
- Devices that stop reporting create offline reminders based on
  `last_seen_at`.

Device credentials determine the farm; a device can only write to its own farm.

### Ingestion API

```
POST /api/v1/iot/ingest
Content-Type: application/json

{
  "device_code": "SENSOR-001",
  "secret": "…",
  "metric": "temperature_c",
  "value": 38.5,
  "unit": "C",
  "recorded_at": "2026-12-08 10:20:00"
}
```

Responses: `201` created, `200` duplicate, `401` bad credentials,
`422` validation (unknown metric/unit, out-of-bounds value, stale timestamp).

## 14. REST API

The versioned API lives under `/api/v1`. Obtain a bearer token:

```
POST /api/v1/auth/login
{ "email": "user@example.com", "password": "…" }
```

Send `Authorization: Bearer <token>` on subsequent calls. Select a farm with
`X-Farm-Id` (only farms the user belongs to are accepted). Resources follow
`/api/v1/<resource>` with server-side pagination, filtering and sorting
allowlists, and the same permissions as the web UI.

## 15. Notifications and search

- The bell shows unread notifications scoped to the active farm.
- Global search finds animals, customers, invoices and other records you can
  access.
- Scheduled reminders cover low stock, expiring batches, overdue invoices,
  vaccinations and offline devices.

## 16. Tips and troubleshooting

- If a button is missing, your role lacks the permission; ask an administrator.
- If a posting fails, check that the date falls in an open fiscal period.
- If you cannot see a record, confirm you are in the correct farm.
- Use **Profile → change password** after first login; never share accounts.
- For data corrections on posted finance entries, reverse and re-post rather
  than editing history.
