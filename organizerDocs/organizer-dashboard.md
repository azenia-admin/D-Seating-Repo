# Organizer — Dashboard & Navigation

## What Is the Organizer Dashboard?

After login, the organizer lands on an **Event Listing Dashboard** — a bird's eye view of all their events. From here they can enter any event's individual dashboard, or create a new one.

Each event has its own **Event Overview Dashboard** — the organizer's home base for configuring and operating that specific event.

---

## Event Listing Dashboard (Post-Login Screen)

**What it shows:**
- All events created by this organizer
- Default view: active/upcoming events sorted chronologically
- Separate view/tab for past events
- Empty state with "Create Event Now" CTA when no events exist

**Actions available:**
- Create new event
- Click into any existing event → goes to that event's overview dashboard

---

## Event Overview Dashboard

Reached after event creation, or by clicking an event from the listing.

### Summary Panel (left/top area)
| Element | Detail |
|---|---|
| Event name | Editable from Event Details |
| Event logo/image | Uploaded from Event Details |
| Date & time | Start → End with timezone |
| Event format | In-person / virtual / hybrid |
| Organizer name | Pulled from organizer profile |
| Event URL | `{slug}.azeniaseating.com` |

### Primary Actions (always visible)
| Action | Behavior |
|---|---|
| **Preview Event Site** | Opens public event URL in draft/preview mode — works even if event is incomplete |
| **Publish** | Makes event publicly accessible — blocked if publish validation fails |

> Preview and Publish are distinct. Preview never requires the event to be complete.

### Quick Action Shortcuts
These are contextual shortcuts to the most common setup tasks:
- Create Tickets → goes to Registration → Ticket Types
- Customize Landing Page → goes to Event Design
- Add Session → goes to Event Content → Sessions
- Add Speakers → goes to Event Content → Speakers
- Add Team Members → goes to Settings → Team

### Registration Metrics Panel
Updates in real time as orders come in:
- Total ticket count (capacity)
- Tickets sold
- Total attendees registered
- Add-ons (if applicable)
- Agenda/session status

### Feature/Module Status Panel
Shows which modules are active for this event (based on wizard selections). Each module card reflects its setup status — configured, incomplete, or disabled.

---

## Left Navigation Structure (Per Event)

Persistent left nav inside every event dashboard. Items may be enabled/disabled based on modules selected during event creation.

```
Overview
Analytics
Event Details
Event Design
  └─ Website Builder
  └─ Setup Tickets & Venue Designer
Registration
  └─ Ticket Types
  └─ Discount & Access Codes
Attendees
  └─ Orders
  └─ Add Attendees
  └─ Check In
Event Content
  └─ Sessions
  └─ Speakers
  └─ Agenda
Text to Give
Sponsors
Meetings
Engage
Settings
  └─ Team Members
  └─ Integrations
```

**Rules:**
- Active section is visually highlighted
- Disabled modules are either hidden or shown as locked (not clickable)
- Nav is persistent — does not collapse when moving between sub-pages

---

## Analytics (Left Nav Item)

Provides event-level reporting. In MVP scope this includes:
- Registration over time
- Ticket type breakdown
- Revenue summary
- Payment status breakdown (paid vs pending vs expired)

---

## Team Members

Organizer can invite team members per event. Team members get limited operational access:

| Permission | Team Member | Organizer |
|---|---|---|
| View Orders | ✅ | ✅ |
| Attendee Lookup | ✅ | ✅ |
| Check In | ✅ | ✅ |
| Refunds | ❌ | ✅ |
| Event Settings | ❌ | ✅ |
| Billing | ❌ | ✅ |

---

## Important Rules

- Organizer only sees their own events — no cross-organizer visibility
- Platform Admin can view all events (read-only for support)
- Overview dashboard metrics update as orders are created — no manual refresh needed
- Quick action shortcuts are context-aware — they reflect what still needs setup
