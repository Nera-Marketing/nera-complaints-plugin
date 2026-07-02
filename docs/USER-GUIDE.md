# Complaints — Guide for Site Administrators

This guide is for **site administrators and support staff** on Live Life Prizes. It explains how the complaints feature works, what customers see on screen, and how to handle a complaint from start to finish.

You don't need any technical knowledge to use it — everything is done from the normal WordPress admin.

---

## What the complaints feature does

Live Life Prizes lets customers raise a complaint through a form on the website. When they do, the site:

- Sends the customer an **email confirming we've received it**, with a reference number (for example, `CMP-2026-000042`).
- Emails your team a **"new complaint" notification**.
- Saves the complaint in a private **Complaints** area in the admin, so nothing gets lost.
- Tracks two **time targets** — one for acknowledging the complaint, one for sending a full response — and emails your team a reminder if a complaint is running late.

Complaint records are **private** — they're never shown on the public website or in search results.

![The Complaints menu in the WordPress admin sidebar](screenshots/admin-menu.png)
*The Complaints area in the WordPress admin sidebar.*

---

## Setting it up (one-time)

You only need to do this once. All settings live under **Theme Settings → Nera Features → Complaints**.

![The Complaints settings screen](screenshots/settings-complaints.png)
*The Complaints settings under Theme Settings → Nera Features.*

### Step 1 — Create the complaints form

Click **Import Complaints Form**. This creates a ready-made form (name, email, phone, order reference, category, message) and links it up automatically — you don't have to build anything.

![The Import Complaints Form button and success message](screenshots/import-form.png)
*Click Import Complaints Form and the site builds and links the form for you.*

### Step 2 — Set your preferences

On the same settings screen you can set:

| Setting | What it's for | Suggested |
|---|---|---|
| **Enable Complaints** | The master on/off switch. Leave **on**. | On |
| **Acknowledgement Days** | How many working days to acknowledge a complaint. | 5 |
| **Full Response Days** | How many working days to send a full response. | 40 |
| **Bank Holidays** | Dates to skip when counting working days (one date per line). | Your UK bank holidays |
| **Notification Email** | The address that receives new-complaint alerts and late-complaint reminders. Leave blank to use the site admin email. | Your support inbox |
| **Support / dispute-resolution contact** | Details of the independent body customers can escalate to. Shown on the complaints page. | Your ADR provider |

> **Good to know:** working-day counting automatically skips **weekends** and any **bank holidays** you list, so the deadlines stay realistic.

### Step 3 — Check the Complaints page exists

The plugin automatically creates a public **Complaints** page at `/complaints`. Check it appears under **Pages** and add a link to it from your footer or help menu so customers can find it.

![The complaints page as a visitor sees it](screenshots/frontend-complaints-page.png)
*The public Complaints page customers use to get in touch.*

---

## What customers see

1. The customer opens the **Complaints page** and fills in the form: their name, email, phone, order reference, a category, and their message.

![The complaints form on the website](screenshots/frontend-form.png)
*The complaints form a customer fills in.*

2. When they submit, they get an on-screen confirmation and an **email** with the subject **"Complaint received – CMP-…"**, containing their reference number.
3. Your team gets a **"new complaint" notification** email at the same time.

> **What to tell the customer:** "Thanks — we've logged your complaint and emailed you a reference number. We aim to acknowledge it within [X] working days and give a full response within [Y] working days."

---

## Handling a complaint day to day

### Where complaints appear

Open **Complaints** in the admin sidebar to see the list. Each row shows the reference, the customer, the category, the status, when it arrived, and its deadline reminders.

![The Complaints list](screenshots/list-table.png)
*The Complaints list, with each complaint's reference, status and deadlines.*

### Reading the full complaint

Click a complaint to open it. Use **View this entry in Fluent Forms** to read the full message the customer submitted. Opening it also marks the complaint as **Read** automatically.

![A single complaint with its details and status box](screenshots/single-complaint.png)
*Opening a complaint — read the full message and set its status.*

### Marking status: New, Read, Trashed

A complaint has **three** simple statuses:

| Status | Meaning |
|---|---|
| **New** | Just arrived, nobody has opened it yet. |
| **Read** | Someone has opened/seen it. |
| **Trashed** | Set aside. (This only changes the label — it does **not** delete the complaint.) |

These stay **in sync with the form entry**: if you mark an entry read, unread, or trashed in the form's Entries screen, the matching complaint updates too, and vice versa. You don't have to update both — just use whichever screen you're on.

### Deadlines and reminders

Each complaint shows two reminders — **Ack** (acknowledgement) and **Resp** (full response) — that turn from *On track* to *Due soon* to *Overdue* as the deadline approaches. Once a day, the site emails your notification address a summary of any complaints that have gone **overdue**, so nothing slips through. Treat these as **reminders** to act — you handle the actual reply by email or phone as normal.

### Filtering and downloading

At the top of the list you can **filter** by status or category. **Export CSV** downloads the current list as a spreadsheet (references, dates, customer details and messages) — handy for records or reporting.

![The filters and Export CSV button](screenshots/list-filters-export.png)
*Filter the list, or download it as a spreadsheet with Export CSV.*

---

## Emails the system sends

| Email | Goes to | When |
|---|---|---|
| **"Complaint received"** (with reference) | The customer | As soon as they submit |
| **"New complaint" notification** | Your team | As soon as a complaint arrives |
| **Overdue reminder** | Your team | Once a day, if any complaints are running late |

> If emails aren't arriving, it's almost always the site's general email delivery — the same thing that sends order emails. A support/SMTP plugin usually fixes it.

---

## Messages customers may see

Use this to match what a customer describes to what's on screen:

- **On submitting:** an on-screen thank-you and a "Complaint received – CMP-…" email.
- **If the form doesn't appear:** the feature may be switched off, or no form is linked — check the settings screen.

---

## Common support questions

**"Where's the customer's full message?"**
Open the complaint and click **View this entry in Fluent Forms** — the full submission is stored there. The complaint record keeps the key details and the message for the spreadsheet export.

**"Can the customer see their complaint or its status?"**
No. Complaints are private to your team. You reply to the customer by email.

**"Why are there only three statuses?"**
The complaint status is kept deliberately simple — **New, Read, Trashed** — and mirrors the form's own entry status so the two never disagree.

**"A complaint keeps showing as overdue — how do I stop it?"**
The deadline reminders are just that — reminders. Once you've dealt with the complaint, you can **Trash** it to take it out of the active list. (Ask us if you'd prefer the reminders switched off entirely.)

**"Who can see and manage complaints?"**
Administrators and Shop Managers.

---

## Quick reference for support staff

- Customers raise complaints on the **Complaints page** (`/complaints`).
- Every complaint gets a **reference number** and an automatic **confirmation email**.
- New complaints appear under **Complaints** in the admin, and your team gets an **email alert**.
- Read the full message via **View this entry in Fluent Forms**; opening it marks the complaint **Read**.
- Statuses are **New / Read / Trashed** and stay in sync with the form entries.
- The site tracks **acknowledgement** and **full-response** deadlines and emails a daily **overdue reminder**.
- Use **filters** and **Export CSV** for reporting.
- Complaint records are **private** and never shown publicly.

---

*Guide for the Nera Complaints feature on Live Life Prizes. Update the screenshots and wording to match your site before sharing with staff.*
