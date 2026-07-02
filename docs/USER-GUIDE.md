# Nera – Complaints — User Guide

**Plugin:** Nera – Complaints
**Version:** 1.0.2
**Audience:** Site administrators / shop managers (setup & handling) and customers (submitting a complaint)

---

## Table of contents

1. [What this plugin does](#1-what-this-plugin-does)
2. [Requirements](#2-requirements)
3. [How the pieces fit together](#3-how-the-pieces-fit-together)
4. [Part A — Administrator setup](#part-a--administrator-setup)
   - [A1. Activation (what happens automatically)](#a1-activation-what-happens-automatically)
   - [A2. Open the settings screen](#a2-open-the-settings-screen)
   - [A3. Create the complaints form (Import Form)](#a3-create-the-complaints-form-import-form)
   - [A4. Settings reference](#a4-settings-reference)
   - [A5. Publish the Complaints page](#a5-publish-the-complaints-page)
5. [Part B — The customer experience](#part-b--the-customer-experience)
6. [Part C — Handling complaints (day-to-day)](#part-c--handling-complaints-day-to-day)
   - [C1. The Complaints list](#c1-the-complaints-list)
   - [C2. Opening a complaint](#c2-opening-a-complaint)
   - [C3. Changing status & the audit trail](#c3-changing-status--the-audit-trail)
   - [C4. Filtering & CSV export](#c4-filtering--csv-export)
7. [Part D — SLA tracking & overdue alerts](#part-d--sla-tracking--overdue-alerts)
8. [Part E — Emails](#part-e--emails)
9. [Part F — GDPR, retention & uninstall](#part-f--gdpr-retention--uninstall)
10. [Shortcode reference](#shortcode-reference)
11. [Status & category reference](#status--category-reference)
12. [Troubleshooting](#troubleshooting)
13. [FAQ](#faq)

---

## 1. What this plugin does

Nera – Complaints implements a **UK voluntary-code complaints-handling workflow** for the site:

- Publishes a public **Complaints page** with your process, timeframes and (optionally) an independent dispute-resolution (ADR) provider.
- Captures complaints through a **Fluent Form**.
- Logs every submission as a **private Complaint record** with a unique reference (e.g. `CMP-2026-000042`).
- Tracks two **SLA deadlines** per complaint — *acknowledgement* and *full response* — counted in **working days** (weekends and your configured bank holidays are skipped).
- Emails an **acknowledgement to the customer** and a **notification to staff** on every new complaint, plus a daily **overdue digest** to staff.
- Provides simple **status tracking** (New / Read / Trashed, synced with the Fluent Forms entry status), **filtering**, and **CSV export** in the admin.
- Supports **GDPR** data export/erase and optional full data removal on uninstall. *(The time-based retention purge targets resolved/closed complaints and is inert under the narrowed status set — see [Part F](#part-f--gdpr-retention--uninstall).)*

---

## 2. Requirements

| Requirement | Notes |
|---|---|
| WordPress 6.0+ | Tested on current WordPress. |
| PHP 7.4+ | |
| **Fluent Forms** (free) | Required to display and capture the complaints form. The plugin can create the form for you. |
| **Advanced Custom Fields (ACF)** | Used to render the settings screen under *Theme Settings → Nera Features*. |
| Roles | Capabilities are granted to **Administrator** and **Shop Manager** on activation. |

> If Fluent Forms is not active, the complaints form cannot be shown and the *Import Form* button will report an error.

---

## 3. How the pieces fit together

```
Customer fills in the Fluent Form  ─┐
                                    │  (Fluent Forms submission)
                                    ▼
        Nera Complaints "bridge" captures the submission
                                    │
                                    ▼
   Creates a private "Complaint" record  ──►  CMP-2026-000001
        • customer name / email / phone / order ref / category / message
        • SLA due dates calculated (ack + full response)
        • Reference number assigned
                                    │
              ┌─────────────────────┼─────────────────────┐
              ▼                     ▼                     ▼
   Acknowledgement email     Staff notification     Appears in the
   to the customer           email                  Complaints admin list
```

The **full submitted content stays in Fluent Forms**; the Complaint record stores the key fields and links back to the original entry.

---

# Part A — Administrator setup

## A1. Activation (what happens automatically)

When the plugin is activated it:

1. Registers the **Complaints** menu (a private *Complaint* post type) — look for the **feedback icon** in the admin sidebar.
2. Seeds the default **statuses** and **categories** (see [reference](#status--category-reference)).
3. Grants complaint capabilities to **Administrator** and **Shop Manager**.
4. Schedules two daily background jobs: **SLA overdue check** and **retention purge**.
5. Auto-creates a published **Complaints page** (slug `/complaints`) containing the `[nera_complaints_page]` shortcode — unless a page with that slug already exists.

![Complaints menu item in the WordPress admin sidebar](screenshots/admin-menu.png)
*The **Complaints** menu item (feedback icon) in the WordPress admin sidebar.*

---

## A2. Open the settings screen

Go to **Theme Settings → Nera Features**, then scroll to the **Complaints** section.

![Complaints settings section under Theme Settings → Nera Features](screenshots/settings-complaints.png)
*The Complaints settings panel under Theme Settings → Nera Features.*

---

## A3. Create the complaints form (Import Form)

The fastest way to get a working form:

1. Make sure **Fluent Forms** is active.
2. In the Complaints settings, click **Import Complaints Form**.
3. The plugin creates a ready-made Fluent Form with the fields *name, email, phone, order reference, category, message*, selects it in the **Complaints Form** dropdown, and fills the **Field Map** for you.
4. You'll see a success notice. Copy the form's `[fluentform id="…"]` shortcode if you want to place the form manually — otherwise the Complaints page renders it automatically.

![Import Complaints Form button and success notice](screenshots/import-form.png)
*The **Import Complaints Form** button and the "imported" success notice.*

> **Already have a form?** Skip the import: just pick your existing form in the **Complaints Form** dropdown and make sure each **Field Map** value matches the input **name** attributes in your form.

---

## A4. Settings reference

| Setting | What it controls | Default |
|---|---|---|
| **Enable Complaints** | Master switch. When off, submissions are **not** captured. | On |
| **Complaints Form** | The Fluent Form used to capture complaints. | — |
| **Import Complaints Form** | One-click creation of the ready-made form (see A3). | — |
| **Field Map: Customer Name** | Fluent Form field *name* for the customer's full name. | `names` |
| **Field Map: Email** | Field *name* for the email address. | `email` |
| **Field Map: Phone** | Field *name* for the phone number. | `phone` |
| **Field Map: Order Reference** | Field *name* for the order reference. | `order_ref` |
| **Field Map: Category** | Field *name* for the complaint category. | `complaint_category` |
| **Field Map: Message** | Field *name* for the complaint details. | `message` |
| **Acknowledgement Days** | Working days to acknowledge a complaint (SLA #1). | `5` |
| **Full Response Days** | Working days to send a full response (SLA #2). | `40` |
| **Bank Holidays** | One `YYYY-MM-DD` date per line; excluded from working-day counts. | empty |
| **Notification Email** | Where staff notifications & overdue digests go. Blank = site admin email. | site admin |
| **ADR Body Name / URL / Email / Phone** | Independent dispute-resolution provider shown on the Complaints page. | empty |
| **Retention Period (months)** | Intended to auto-purge resolved/closed complaints older than this. **Inert** with the narrowed status set (no resolved/closed status exists) — see [Part F](#part-f--gdpr-retention--uninstall). | `0` |
| **Purge All Data on Uninstall** | If on, **uninstalling** deletes all complaint records, terms and options. | Off |

> **Important — the Field Map must match your form.** The bridge reads submitted values by the field *name* attribute. If names don't match, the complaint record will be created but some fields (name/email/etc.) may be blank.

---

## A5. Publish the Complaints page

The plugin auto-creates a **Complaints** page at `/complaints`. Confirm it exists under **Pages**, and that it contains `[nera_complaints_page]` (which renders the process, timeframes, ADR block and the form together).

If you'd rather build the page yourself, use any of the [shortcodes](#shortcode-reference) — for example, place `[nera_complaints_form]` where you want just the form.

Finally, link the page from your footer / policies menu so customers can find it.

![Front-end Complaints page](screenshots/frontend-complaints-page.png)
*The published Complaints page as a visitor sees it.*

---

# Part B — The customer experience

1. The customer opens the **Complaints page** and reads your process and timeframes.
2. They complete the form: name, email, phone, order reference, category and message.
3. On submit, the plugin:
   - Creates a Complaint record with a unique reference.
   - Sends the customer an **acknowledgement email** (subject: `[Site] Complaint received – CMP-YYYY-NNNNNN`) if a valid email was provided.
4. Staff receive a **new-complaint notification** email.

![Complaints form as seen by a customer](screenshots/frontend-form.png)
*The complaints form fields on the front end.*

---

# Part C — Handling complaints (day-to-day)

## C1. The Complaints list

Open **Complaints** in the sidebar. The list shows:

| Column | Meaning |
|---|---|
| **Reference** | The `CMP-YYYY-NNNNNN` reference. Click it to open the original Fluent Forms entry (this also marks the complaint **Read**). |
| **Customer** | Name and (obfuscated) email. |
| **Category** | Payment / Prize / Conduct / Technical / Other. |
| **Status** | Current status — *New*, *Read* or *Trashed*. |
| **Received** | Date/time the complaint arrived. |
| **SLA** | Two badges — **Ack** and **Resp** — showing *On track*, *Due soon* or *Overdue* (reminders only — see [Part D](#part-d--sla-tracking--overdue-alerts)). |

![Complaints list with SLA badges](screenshots/list-table.png)
*The Complaints list showing the Reference, Status and SLA badge columns.*

## C2. Opening a complaint

Click a complaint's title to open it. On the right you'll find:

- **Form submission** box — a button to *View this entry in Fluent Forms* (where the full message lives) and a link to all entries. Opening the entry marks the complaint **Read** automatically (first time only).
- **Complaint Status** box — a single-select dropdown to set the complaint's status (*New / Read / Trashed*).

![Single complaint screen with Form submission and Status boxes](screenshots/single-complaint.png)
*A single complaint's edit screen with the Form submission and Complaint Status boxes.*

## C3. Changing status & the audit trail

A complaint has just **three** statuses, which mirror the **Fluent Forms entry status** one-for-one:

| Fluent Forms entry status | Complaint status |
|---|---|
| **Unread** | **New** |
| **Read** | **Read** |
| **Trashed** | **Trashed** |

You can change the status from either side, and they stay in sync:

- **From the complaint:** open it under **Complaints**, choose a status in the **Complaint Status** box, and click **Update**.
- **From Fluent Forms:** marking an entry *read / unread / trashed* on the Fluent Forms **Entries** screen updates the linked complaint to the matching status above. Opening a complaint's entry (clicking its **Reference**, or *View this entry in Fluent Forms*) marks it **Read** on first view.

Every status change:

- Records an **audit note** ("Status changed from X to Y") against the complaint.
- Stores **who** changed it and **when**.

> **Note:** *Trashed* only changes the complaint's **status** — it does **not** delete the complaint record. Permanent removal stays a deliberate action from the list (**Trash → Delete Permanently**).

## C4. Filtering & CSV export

At the top of the list you can filter by **Status** and **Category**. The **Export CSV** button downloads the currently filtered set, including references, dates, SLA due dates, customer details and the message. (Cells are protected against spreadsheet formula injection.)

![Filters and Export CSV button](screenshots/list-filters-export.png)
*The Status/Category filter dropdowns and the Export CSV button.*

---

# Part D — SLA tracking & overdue alerts

- When a complaint is created, two due dates are calculated in **working days** from receipt:
  - **Acknowledgement due** = *Acknowledgement Days* (default 5).
  - **Full response due** = *Full Response Days* (default 40).
- **Weekends and your Bank Holidays are skipped** in the count.
- The **SLA** column badges reflect live state:
  - **On track** — plenty of time.
  - **Due soon** — within 24 hours of the deadline.
  - **Overdue** — deadline passed.
- A **daily background check** finds overdue complaints and emails a single **overdue digest** to the notification address. Each breach is emailed **once** (ack and response tracked separately) so staff aren't spammed.

> **⚠️ SLA is reminder-only with the narrowed status set.** Because the statuses are limited to *New / Read / Trashed*, there is **no status that marks an SLA "complete"**, so badges never show *Done* and the overdue digest will flag any complaint not handled within the deadlines (still capped at one email per breach). Treat the deadlines as reminders. If you don't want SLA reminders at all, ask us to disable the SLA feature.

---

# Part E — Emails

| Email | Sent to | When |
|---|---|---|
| **Acknowledgement** | Customer | On new complaint (if a valid email was supplied). |
| **New-complaint notification** | Staff (Notification Email) | On new complaint. |
| **Overdue digest** | Staff (Notification Email) | Daily, if any complaints have breached ack or response deadlines. |

**Customising email content:** copy a template from the plugin's `templates/` folder (`email-acknowledgement.php`, `email-notification.php`) into your theme at `your-theme/nera-complaints/` and edit it there. Theme copies override the plugin's.

---

# Part F — GDPR, retention & uninstall

- **Retention Period (months)** — this setting targets **resolved/closed** complaints, but those statuses have been removed from the narrowed status set, so the automatic retention purge currently **has nothing to act on** and effectively does nothing. Delete old complaints manually (Trash) if you need to, or ask us to rework retention for the New/Read/Trashed model.
- **Purge All Data on Uninstall** — when **on**, deleting the plugin removes **all** complaint records, taxonomy terms and options. Leave **off** to preserve records if you ever remove/reinstall the plugin.
- Complaint records are **private** (never shown publicly or in search).

> ⚠️ Retention purging and uninstall purging are **irreversible**. Export a CSV first if you need an archive.

---

## Shortcode reference

| Shortcode | Renders |
|---|---|
| `[nera_complaints_page]` | The full styled complaints page: process, timeframes, ADR block and the form. *(Used on the auto-created page.)* |
| `[nera_complaints_form]` | Just the linked Fluent Form. |
| `[nera_complaints_timeframes]` | The acknowledgement/response timeframe cards. Accepts an optional `class=""`. |
| `[nera_complaints_adr]` | The ADR provider contact card. Renders nothing if no ADR details are set. |

---

## Status & category reference

**Statuses.** A complaint has three statuses, each mirroring the Fluent Forms entry status:

| Status | Meaning | Mirrors Fluent entry |
|---|---|---|
| **New** | Received, not yet viewed. | *Unread* |
| **Read** | Opened/seen (set automatically on first view). | *Read* |
| **Trashed** | Set aside. Changes status only — does **not** delete the record. | *Trashed* |

Changing the status on either side (the WordPress **Complaint Status** box, or the Fluent Forms **Entries** screen) keeps the two in sync — see [C3](#c3-changing-status--the-audit-trail).

**Categories:** Payment · Prize · Conduct · Technical · Other

**Reference format:** `CMP-<year>-<6-digit sequence>`, e.g. `CMP-2026-000042`. The sequence resets to `000001` at the start of each year.

---

## Troubleshooting

| Symptom | Likely cause / fix |
|---|---|
| Form doesn't appear on the page | Fluent Forms inactive, **Enable Complaints** is off, or no form selected. Admins see an inline notice explaining which. |
| Submissions aren't creating complaint records | **Enable Complaints** off, or the wrong form selected in **Complaints Form**. |
| Complaint records created but name/email/etc. blank | **Field Map** values don't match your form's input *name* attributes. |
| No acknowledgement email to customer | The customer's email field wasn't captured (check Field Map), or site email delivery is failing (test with an SMTP plugin). |
| No staff notifications / digests | Check **Notification Email**, and that the site can send mail. |
| Import Form button errors | Fluent Forms not active, or the bundled form template is missing. |
| SLA dates look off | Check **Acknowledgement/Full Response Days** and your **Bank Holidays** list (`YYYY-MM-DD`, one per line). |
| "Resolved / Closed / Acknowledged aren't available" | Correct — the status set is intentionally narrowed to **New / Read / Trashed** only. Those workflow statuses were removed. |
| SLA badge never shows "Done" / overdue emails won't stop | Expected with the narrowed status set: no status marks an SLA complete (see [Part D](#part-d--sla-tracking--overdue-alerts)). Ask us to disable the SLA feature if the reminders aren't wanted. |

---

## FAQ

**Where is the full complaint message?**
In Fluent Forms. Use the *View this entry in Fluent Forms* button on the complaint. The record stores key fields and a copy of the message for the CSV export.

**Can customers see their complaint or its status?**
No. Records are private to staff. Communication with the customer happens by email.

**Who can manage complaints?**
Administrators and Shop Managers (capabilities are granted on activation).

**Can I change the timeframes later?**
Yes — update *Acknowledgement/Full Response Days*. Existing complaints keep the due dates set when they were created; new complaints use the new values.

**Does it work with WooCommerce HPOS?**
Yes — the plugin declares HPOS (custom order tables) compatibility.

---

*Guide for Nera – Complaints v1.0.2. Update the screenshots and adjust wording to match your site before sharing with staff.*
