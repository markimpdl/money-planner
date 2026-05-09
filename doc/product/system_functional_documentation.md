
# 📘 System Functional Documentation

## Overview

This document describes new functional modules to be implemented in the financial management system.
The goal is to enhance analytics, monetization, administration, and dashboard capabilities while keeping compatibility with existing users and data.

All implementations must be incremental and safe for production.

---

# 📊 Module: Firebase Analytics / GA4 Integration

## Objective

Integrate Firebase Analytics (Google Analytics 4) to monitor:

- System usage
- User regions
- Feature utilization
- Workflow start and completion
- Workflow abandonment

This data will help understand user behavior and improve product decisions.

---

## Metrics to Track

### General Access

Track:

- Total visits
- Unique users
- Sessions
- Pages accessed

---

### User Regions

Use native GA4 capabilities to collect:

- Country
- Geographic region (approximate)

Do not store IP addresses in the system database.

---

### Feature Usage

Track access to modules:

- Dashboard
- Incomes
- Expenses
- Budgets
- Reserves
- Crypto
- Projections
- Statement
- Profile
- Plans
- Financial Consultant

Each access must generate an analytics event.

---

### Workflow Tracking

Track when workflows start and finish.

Examples:

Income creation:
- income_started
- income_completed

Expense creation:
- expense_started
- expense_completed

Reserve operations:
- reserve_started
- reserve_completed

---

### Abandonment Tracking

Abandonment is calculated as:

flow_started − flow_completed

This allows measuring incomplete processes.

---

## Security Rules

Never send:

- Passwords
- Financial values
- Sensitive personal data

Only functional metadata should be sent.

---

# 💳 Module: Subscription Plans with Stripe

## Objective

Allow users to upgrade to Premium using recurring monthly subscription payments.

---

## Premium Plan

Price:

R$ 19,90 per month

Billing type:

Recurring subscription

Payment method:

Credit card

Payment gateway:

Stripe

---

## Upgrade Flow

1. User accesses Plans screen
2. User clicks Upgrade
3. User is redirected to Stripe checkout
4. User completes payment
5. Stripe sends webhook
6. System updates user status

---

## Automatic Status Updates

If payment is successful:

plan_status = active  
plan_type = premium

If payment fails:

plan_status = unpaid

If subscription is canceled:

plan_status = canceled

---

## Premium Feature Restrictions

If user is not premium:

Premium features must:

- be hidden  
OR
- show upgrade message

Example:

"This feature is available only for Premium users."

---

# 🎟️ Module: Discount Coupons

## Objective

Allow discount coupons for subscription payments.

---

## Initial Behavior

Coupons will be:

Manually inserted into database.

No UI required initially.

---

## Coupon Data

Each coupon must contain:

- Code
- Discount percentage
- Expiration date
- Active status

---

## Coupon Usage

During checkout:

User enters coupon code.

System:

- Validates coupon
- Applies discount
- Updates price

---

# 📊 Module: Dashboard Card — Current Accumulated Balance

## Objective

Add a new card to the first row of the dashboard.

This card must be the last card on that row.

---

## Card Name

Portuguese:

Saldo acumulado atual

English:

Current Balance

---

## Value Displayed

Show total accumulated financial balance up to the current date.

---

## Calculation Rule

Current Balance =

All incomes up to today  
minus  
All expenses up to today  
plus  
Reserve withdrawals  
minus  
Transfers to reserves  
plus  
Other balance-impacting operations

---

# 📅 Retroactive Transactions Rule

The system must consider past-dated entries.

Example:

Today: 15/05  
User registers expense dated: 10/04  

This expense must affect:

- Current balance
- Historical calculations

---

## Important Rule

Use:

Financial date

NOT:

Creation date

---

## Future Transactions

Future-dated records:

Must NOT affect current balance.

---

# 🛠️ Module: Administrative Panel (/admin)

## Objective

Create an administrative area accessible only to administrators.

---

# Administrator Control

Users must contain:

is_admin

Values:

true  
false

---

# Login Behavior

If user is admin:

Show Admin button in sidebar.

If user is not admin:

Hide Admin button.

---

# Admin Access URL

/admin

Only administrators can access.

Non-admin users:

Access denied.

---

# Admin Panel Structure

Menus:

- Dashboard
- Users
- Analytics

---

# Back Button

Inside admin panel:

Add:

"Back to platform"

This returns to main system.

---

# 📊 Admin Dashboard

## Objective

Display system metrics.

---

## Required Cards

- Total users
- Free users
- Premium users

---

## Future Enhancements

Possible additions:

- New users per month
- Premium conversion rate
- Growth indicators

---

# 👤 Users Management

## Objective

Allow administrators to manage user accounts.

---

## User List Fields

Display:

- Name
- Email
- Phone
- Plan
- Status
- Creation date
- Plan expiration

---

## Allowed Actions

Administrator can:

- Activate user
- Deactivate user
- Change plan (Free/Premium)
- Edit expiration date
- Update user status

---

# 📈 Analytics Menu

## Objective

Provide quick access to Firebase Analytics.

Initial behavior:

External link placeholder.

Future:

Possible integration into internal dashboard.

---

# 🔒 Security Requirements

Admin access must:

- Be validated in backend
- Not rely only on UI
- Prevent unauthorized access

---

# 🚀 Future Admin Enhancements

Planned possible expansions:

- Coupon management
- Plan management
- Payment logs
- System audit logs
- Platform financial reports

---



# 🔔 Module: Internal Notifications Center

## Objective

Add an internal notifications system to the platform.

A bell icon must be displayed in the top bar so users can view notifications generated by the system.

This module will support both:

- automatic internal notifications generated by future system events
- manual notifications sent by administrators

---

## Notification Entry Point

A bell icon must be added to the top bar.

This bell must:

- be visible to logged-in users
- display an unread notifications indicator
- allow quick access to the notification list

The unread indicator may be shown as:

- a badge with quantity
or
- a dot indicator

If there are unread notifications, the indicator must be visually noticeable.

---

## User Experience

When the user clicks the bell icon:

- open the notifications panel, dropdown, or page
- list recent notifications
- clearly indicate which notifications are unread
- allow deletion of notifications

Unread notifications should be visually highlighted.

Suggested visual behavior:
- unread notifications shown in bold
- read notifications shown in normal style

---

## Notification Data

Each notification should contain, at minimum:

- title
- message
- target user
- created date/time
- read/unread status
- optional link/action destination
- optional sender/source type

Examples of source type:
- system
- admin

---

## Read / Unread Behavior

The system must support read and unread states.

Expected behavior:
- new notifications are created as unread
- unread notifications increase the bell indicator
- when the user opens or marks a notification as read, unread count decreases
- read notifications remain visible until deleted, unless future retention rules are added

---

## Deletion

Users must be able to delete their own notifications.

Deletion rules:
- user can delete only their own notifications
- deleting a notification removes it from their list
- admin notifications sent to many users should still be deletable individually by each user

---

## Future Automatic Notifications

This module must be designed to support future internal notifications generated by system events.

Examples of future events:
- payment success
- payment failure
- premium expiration warning
- backup failure
- budget alert
- reserve alert
- AI recommendation
- premium upgrade success

These events do not all need to be implemented now, but the notification module must be ready to receive them later.

---

## Administrative Notifications

In the administrative panel, the administrator must be able to send notifications manually.

Supported targets:

- all users
- a specific user

This means the admin panel will later need a notification sending screen, with at least:

- title
- message
- target type
- target user (when applicable)

For now, the notification data model and architecture must already support this future use.

---

## Administrative Use Cases

Examples:

### Broadcast notification
Administrator sends a message to all users.

Example:
“We will perform maintenance tonight at 11 PM.”

### Direct notification
Administrator sends a message to one specific user.

Example:
“Your premium plan has been manually updated.”

---

## UI Requirements

The notifications feature should integrate naturally into the current system layout.

Requirements:
- bell icon in top bar
- clean and compact interface
- responsive behavior
- unread indicator visible
- unread messages distinguishable
- delete action available
- consistent with Bootstrap 5 design

If a dropdown is not enough, a “View all notifications” page may be added later.

---

## Multi-user Rules

This is a multi-user production system.

Rules:
- users can see only their own notifications
- users cannot access notifications from other users
- unread count must be calculated per logged-in user
- admin can send notifications, but normal users cannot

---

## Suggested Data Structure

The system should support notifications with concepts such as:

- recipient user
- sender/source
- title
- message
- is_read
- read_at
- created_at
- deleted flag or deletion behavior
- optional broadcast logic

If broadcast notifications are implemented efficiently, the architecture may support:
- a notification master record
- user notification deliveries
or
- direct per-user notification rows

The implementation may choose the safest and simplest structure.

---

## Integration with Admin Panel

The admin panel must be prepared for a future menu or section related to notifications.

Even if the sending screen is not fully implemented now, the architecture should consider:

- admin-created notifications
- broadcast notifications
- per-user notifications

---

## Expected Results

After this functionality is implemented, the platform should support:

- top bar bell notification access
- unread notification indicator
- clear read/unread distinction
- user-side notification deletion
- future automatic notification generation
- future admin-to-user and admin-to-all messaging

---

# 📋 Module: Audit Log (AUDIT)

GitHub epic: #94

## Objective

Provide users with full transparency over their CUD (create / update / delete) actions across the platform. Each operation is recorded with module, action type, before snapshot, after snapshot, and timestamp. Records are visible in **Tools → Auditoria** with filters and a 30-day retention enforced via cron.

This module is also the **source of truth for the UNDO module** — a user clicks "Desfazer" and the platform restores state from `audit_log.data_before`.

## Decisions

- **Feature gate:** free for all users (transparency / security baseline).
- **Scope v1:** Income, Expense, Reserve, Asset, Crypto/BtcHolding, Budget, Person, Profile.
- **Retention:** 30 days, hard delete via daily cron.
- **Auto-generated entries** (recurrences, reserve movements) are NOT audited (noise).

## Schema

```sql
CREATE TABLE audit_log (
    id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id       INT UNSIGNED NOT NULL,
    module        VARCHAR(50) NOT NULL,
    action        ENUM('create','update','delete') NOT NULL,
    entity_id     INT UNSIGNED NULL,
    entity_label  VARCHAR(255) NULL,
    data_before   JSON NULL,
    data_after    JSON NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_audit_user_created (user_id, created_at),
    INDEX idx_audit_user_module_created (user_id, module, created_at)
);
```

## UI

- Page `/audit.php` with DataTables.
- Filters: range (1 / 7 / 30 days), action (create/update/delete/all), module (all CRUD modules).
- Row expand → diff view (only changed fields for `update`; full snapshot for `create`/`delete`).
- Sidebar: new entry "Auditoria" under **Tools** group.

## Cron purge

Daily script `scripts/cron/purge-audit-log.php` runs `DELETE FROM audit_log WHERE created_at < NOW() - INTERVAL 30 DAY`. Scheduled in cPanel cron at 03:00.

---

# ↩️ Module: Undo (UNDO)

GitHub epic: #103

## Objective

After every CUD operation on Income or Expense, show a Bootstrap toast at the bottom-right corner with a 10-second countdown and an "Desfazer" button. Clicking the button reverts the operation.

This module is **dependent on AUDIT** — it uses `audit_log.data_before` / `data_after` to revert.

## Decisions

- **Architecture:** commit immediately, revert via audit log (not deferred-commit queue).
- **Window:** 10 seconds from `audit_log.created_at`. Expired tokens return "Tempo esgotado".
- **Scope v1:** Income and Expense only. Endpoint accepts any module — extending later is just adding handlers.

## Reversal table

| Original action | Reversal |
|---|---|
| `create` | `DELETE` by `entity_id` (if still exists) |
| `update` | `UPDATE` applying `data_before` |
| `delete` | `INSERT` from `data_before` (preserving `id` when possible) |

## UX

- Toast with `aria-live=polite`.
- Text: "Se arrependeu? Você pode desfazer (Xs)" — `X` decreases each second.
- Auto-dismiss at 10s; manual dismiss available.
- Hidden form POST to `/undo.php` carrying CSRF token + `audit_id`.

---

# 📌 Expected Results

After implementation, the system will support:

- Usage analytics
- Recurring subscription payments
- Premium feature control
- Accurate accumulated balance
- Secure administrative control
- Scalable SaaS architecture
- Full audit trail per user (30-day retention)
- 10-second undo window for income/expense CUD operations

---
