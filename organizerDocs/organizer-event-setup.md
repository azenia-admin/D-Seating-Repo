# Organizer — Event Setup

Covers: Event Creation Wizard → Event Details → Event Design → Website Builder

---

## 1. Event Creation Wizard

Multi-step wizard that scaffolds the event before the organizer reaches the dashboard. The event record and subdomain URL are reserved at **Step 3** — not earlier.

---

### Step 1 — Select Event Elements

Organizer picks one or more modules. These are not decorative — they control what appears in the organizer dashboard nav and what tabs are visible on the public event site.

| Module | Enables in Dashboard | Enables on Public Site |
|---|---|---|
| Registration | Tickets, Orders, Check-in | Register button + ticket flow |
| Fundraising | Fundraising sub-modules (triggers Step 2) | Donate tab |
| Expo | Exhibitor management | Exhibitors tab |
| Sessions / Main Stage | Agenda & session management | Agenda tab |
| Networking | Networking content | Networking tab |

**Validation:** At least one element must be selected before proceeding.

---

### Step 2 — Fundraising Tools *(conditional — only if Fundraising was selected)*

Options to choose from:
- Donation Page
- Auction
- Fund a Need
- Raffle
- Text to Give
- Select All

Selections persist to event config. This step is skipped entirely if Fundraising was not selected in Step 1.

---

### Step 3 — Event Details *(event record created here)*

| Field | Rules |
|---|---|
| Event Name | required, string, max 255 |
| Event URL Slug | required, auto-generated from name, lowercase, hyphens only, globally unique, editable before save |
| Start Date & Time | required |
| End Date & Time | required, must be after start |
| Timezone | required |
| Location | required |

**URL format:** `{slug}.azeniaseating.com` — subdomain-based, never path-based.

**Slug rules:**
- Lowercase only
- Hyphens as separators — no spaces, no special characters
- Globally unique across the platform
- **Locked after creation** — changing event name does NOT change the slug

> Event record is saved and subdomain reserved the moment Step 3 is submitted. The URL is live in preview mode immediately — even before publishing.

---

### Wizard Output

After wizard completes:
1. Event record created in DB
2. Selected modules persisted to `event_modules`
3. Subdomain reserved
4. Organizer redirected to **Event Overview Dashboard**
5. Event status set to `unpublished`

---

## 2. Event Details Module

Accessible from the left nav after event creation. Organizer can edit all core event metadata here.

### Editable Fields

| Field | Notes |
|---|---|
| Event Name | Updates display name only — slug does not change |
| Organizer | Organizer display name shown on public page |
| Start Date & Time | — |
| End Date & Time | — |
| Timezone | — |
| Event Format | In-person / Virtual / Hybrid |
| Event Type | Optional categorization |
| Location | Venue name + address |
| Event Logo | Image upload |
| Private Event toggle | Makes URL unlisted and unsearchable |
| Pre-event access start time | When attendees can access event hub before start |
| Post-event access toggle | Whether attendees can access after event ends |

### Feature Card Configuration

The Event Details page shows which modules are active for this event. These cards stay synchronized with:
- Original wizard selections
- Any later configuration updates in their respective modules

---

## 3. Event Design Module — Website Builder

Controls the attendee-facing public event landing page. Organizer builds and previews the public site from here.

### What the Organizer Can Do

| Action | Details |
|---|---|
| Edit About/Description | Rich text editor — text formatting, links, images, video embeds |
| Change hero/header image | Main banner shown at top of public event page |
| Change event card image | Thumbnail shown in listings and social shares |
| Select base theme/template | Visual styling of the public event page |
| Configure visible tabs | Choose which tabs appear on public site nav |
| Preview public page | Live preview of how the attendee-facing site looks |

### Configurable Public Site Tabs

Organizer can show/hide each tab:
- About *(always on — content comes from rich text editor here)*
- Agenda *(content auto-populated from Sessions module)*
- Speakers *(content auto-populated from Speakers module)*
- Sponsors *(content auto-populated from Sponsors module)*
- Exhibitors *(content auto-populated from Expo module — only if Expo was enabled)*
- Donate *(only if Fundraising was enabled)*
- Venue Map

### Data Sync Rule

Organizer does NOT enter the same data twice. Content entered in other dashboard modules auto-populates the relevant public site tab:

| Public Tab | Data Source |
|---|---|
| Agenda | Sessions / Agenda module |
| Speakers | Speakers module |
| Sponsors | Sponsors module |
| Exhibitors | Expo / Exhibitor module |
| Donate | Fundraising module |

### Public Contact Display

The public event site shows:
- Organizer name (required)
- Support email (required)
- Phone number (optional)

### Public Registration States

The Register button on the public site changes behavior based on event state:

| State | Register Button | Message Shown |
|---|---|---|
| Unpublished | Not accessible | — (organizer preview only) |
| Published — Opens Later | Disabled | Shows registration open date/time |
| Published — Registration Open | **Enabled** | — |
| Published — Sold Out | Disabled | Sold out message |
| Published — Registration Closed | Disabled | Registration closed message |
| Published — Event Ended | Disabled | Event ended message |

**Price display rule:** Public page shows a price **range** (min to max across all visible ticket types) — not just the cheapest ticket.

---

## 4. Venue Designer (Under Event Design → Setup Tickets)

The venue designer is a drag-and-drop seating layout tool. It is the source of truth for reserved seat inventory.

> **Seat Planner module is handled separately — do not modify it as part of general UI work.**

### What Organizer Does Here

- Creates venue layout: sections, rows, individual seats
- Assigns seats or sections to specific ticket types
- Saves layout as draft before publishing
- Publishes layout when ready to go live

### Key Rules

- Layout changes stay in **draft** until explicitly published by organizer
- If tickets are already on sale: system warns before allowing destructive changes
- Existing sold seat assignments must never be broken by layout edits
- Reserved-seat ticket types **cannot be published** unless they have active seat mapping here

---

## Important Rules

- Slug is locked after creation — it cannot be changed even if the event name changes
- Event preview is always available regardless of how incomplete the setup is
- Module selections from the wizard are the source of truth — they drive both dashboard nav and public site structure
- Organizer can return and edit event details at any point before or after publishing
