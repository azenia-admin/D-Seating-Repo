# Events Module — Azenia Platform

## Overview

Events are the core entity of the platform. An **Event Organizer** creates and manages events through a multi-step wizard. Once created, the event gets its own persistent dashboard with a left-nav for all configuration modules.

---

## Event Creation — Multi-Step Wizard

The creation flow is a **3-step wizard** (Step 2 is conditional). The event record and subdomain URL are reserved at **Step 3** — not before.

### Step 1 — Select Event Elements (required)

Organizer selects one or more modules. These are not decorative — they control which dashboard modules and public site tabs get enabled.

| Element | What it enables |
|---|---|
| Registration | Ticketing, checkout, attendee/order flows |
| Fundraising | Fundraising tools (triggers Step 2) |
| Expo | Exhibitor content and navigation tab |
| Sessions / Main Stage | Agenda and session areas |
| Networking | Networking content areas |

**Validation:** At least one element must be selected.

---

### Step 2 — Fundraising Tools (conditional)

Only shown if **Fundraising** was selected in Step 1.

Options: `Donation Page`, `Auction`, `Fund a Need`, `Raffle`, `Text to Give`, `Select All`

These selections persist to the event configuration and enable future fundraising modules.

---

### Step 3 — Event Details (required)

| Field | Rules |
|---|---|
| `name` | required, string, max:255 |
| `slug` | required, lowercase, hyphen-separated, globally unique, auto-generated from name (editable) |
| `start_datetime` | required, datetime |
| `end_datetime` | required, datetime, after:start_datetime |
| `timezone` | required, valid timezone string |
| `location` | required, string |

**URL format:** Subdomain-based — `{slug}.azeniaseating.com`
**Slug rules:** lowercase, hyphens only (no spaces), globally unique across the platform.

> The event record is created and subdomain is reserved immediately when Step 3 is submitted. The event URL is live (in preview mode) right after creation even before publishing.

---

## Event Creation Output

After wizard completes:
1. Event record saved to DB with selected modules and details
2. Subdomain reserved
3. Organizer redirected to **Event Overview Dashboard**
4. Event is in `unpublished` state

---

## Event States

| State | Description |
|---|---|
| `unpublished` | Not publicly accessible. Organizer preview works. |
| `published_opens_later` | Public page accessible, Register button disabled, shows opening date |
| `published_open` | Public page accessible, Register button enabled (if valid tickets exist) |
| `published_sold_out` | Register button disabled, no purchasable tickets available |
| `published_registration_closed` | Register button disabled, message shown |
| `published_event_ended` | Register button disabled, event ended message shown |

---

## Event Overview Dashboard

Displayed after event creation or when organizer clicks an existing event.

**Visible elements:**
- Event name and logo/image
- Date/time summary
- Event format
- Organizer summary
- **Publish** action (blocked if validation fails)
- **Preview Event Site** action (always available)
- Quick actions: Create Tickets, Customize Landing Page, Add Session, Add Speakers, Add Team Members
- Registration metrics: ticket count, tickets sold, attendees, add-ons
- Feature/module status panel

**Preview vs Publish:**
- Preview always works, even if the event is incomplete
- Preview renders the event URL in draft mode
- Publish is a distinct action with validation requirements (see Publish Validation)

---

## Event Details (Editable After Creation)

These fields can be edited post-creation from the **Event Details** module in the left nav:

- Event Name
- Organizer
- Start/End datetime
- Timezone
- Event Format
- Event Type
- Location
- Event Logo image
- Private Event toggle (makes URL unlisted/unsearchable)
- Pre-event access start timing
- Post-event app access toggle
- Feature cards (reflect enabled modules, stay in sync with original selections)

---

## Left Navigation Structure (Per Event)

Each event dashboard has a persistent left nav. Modules may be enabled/disabled based on elements selected during creation.

```
Overview
Analytics
Event Details
Event Design
Registration
Attendees
Event Content
Text to Give
Sponsors
Meetings
Engage
Settings
```

---

## Publish Validation Rules

The event **cannot publish** if any of these conditions are unmet:

- No valid ticket types exist
- Reserved-seat ticket types exist but are not mapped to active seat inventory in the venue designer
- Required event details (name, dates, location) are missing
- Slug/subdomain is invalid or conflicts

Publish validation failure does **not** block the organizer from previewing the event.

---

## Event URL Rules

- Format: `{slug}.azeniaseating.com` (subdomain, not path-based)
- Slug is globally unique across the platform
- Slug is lowercase and hyphen-separated — no spaces, no uppercase
- Slug is reserved at the moment the event record is created (Step 3 of wizard)
- Public event pages are accessible without organizer login
- Preview URL uses the same subdomain but renders in draft/preview mode

---

## Invited Team Members

Organizer can invite team members to an event for operational access.

**Team member permissions (MVP):**
- Access Orders
- Attendee lookup
- Check-in workflows

**Blocked for team members (MVP):**
- Billing, refunds, event settings (future formal roles will restrict these)

---

## Database — Key Fields (Reference)

```
events
  id
  organizer_id (FK → users)
  name
  slug (unique)
  subdomain_url
  start_datetime
  end_datetime
  timezone
  location
  event_format
  status (enum: unpublished, published...)
  is_private
  pre_event_access_at
  post_event_access
  created_at
  updated_at

event_modules
  id
  event_id (FK → events)
  module (enum: registration, fundraising, expo, sessions, networking, ...)
  enabled (boolean)

event_fundraising_tools
  id
  event_id (FK → events)
  tool (enum: donation_page, auction, fund_a_need, raffle, text_to_give)
```

---

## Important Business Rules

- An organizer can only access their own events (and events they've been invited to as team members)
- Platform Admin can access all events in read mode for support
- Slug must be validated for uniqueness before the event record is saved
- Changing the event name does NOT automatically change the slug (slug is locked after creation to preserve the reserved URL)
- Module selections from the wizard persist to the event and drive what the dashboard shows — they are not cosmetic
