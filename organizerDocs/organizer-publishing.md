# Organizer — Publishing & Event States

Covers: Preview · Publish Validation · Event States · URL Rules · Post-Publish Management

---

## Preview vs Publish

These are two completely separate actions. They must never be merged.

| | Preview | Publish |
|---|---|---|
| Available when | Always — even if event is incomplete | Only when all validation passes |
| What it does | Opens event URL in draft/preview mode | Makes event publicly accessible |
| Requires complete setup | No | Yes |
| Attendees can access | No | Yes (based on registration state) |

---

## Publish Validation Rules

Organizer clicks **Publish** → system runs these checks before making the event live:

| Check | Rule |
|---|---|
| Event name | Must be filled |
| Start/end dates | Must be set |
| Location | Must be set |
| At least one ticket type | Must exist |
| Reserved-seat ticket types | Each one must be mapped to active seat inventory in the Venue Designer |
| Event URL slug | Must be valid and unique |

**If any check fails:**
- Publish is blocked
- Organizer sees which validations failed
- Preview still works — organizer can continue to preview while fixing issues

---

## Event States

Once published, the event can be in several states. These states control what the attendee sees on the public page and whether the Register button is enabled.

| State | Public Page Accessible? | Register Button | Message |
|---|---|---|---|
| `unpublished` | No (organizer preview only) | — | — |
| `published_opens_later` | Yes | Disabled | Shows registration open date/time |
| `published_open` | Yes | **Enabled** | — |
| `published_sold_out` | Yes | Disabled | Sold out |
| `published_registration_closed` | Yes | Disabled | Registration is closed |
| `published_event_ended` | Yes | Disabled | Event has ended |

### State Transition Logic

```
unpublished
    → [organizer clicks Publish + validation passes]
    → published_opens_later   (if registration start date is in the future)
    → published_open          (if registration is currently open + valid tickets exist)

published_open
    → published_sold_out      (auto — when no purchasable public tickets remain)
    → published_registration_closed  (auto — when sales end date passes on all tickets)
    → published_event_ended   (auto — when event end datetime passes)
```

---

## Event URL Rules

- **Format:** Subdomain-based → `{slug}.azeniaseating.com`
- **Not** path-based (never `/events/slug`)
- Slug is reserved the moment the event record is created (Step 3 of wizard)
- Slug is globally unique across the entire platform
- **Slug is locked after creation** — editing the event name does not change the URL
- Organizer preview uses the same subdomain — just renders in draft mode
- Public attendees access the same URL but only after publishing

---

## Private Event Toggle

Found in **Event Details**.

When enabled:
- Event URL is unlisted and unsearchable on the platform
- Organizer can still share the direct URL with intended attendees
- Attendees with the URL can still register normally
- Use case: invite-only events, private corporate events

---

## After Publishing — What Organizer Can Still Do

Publishing does not lock the event. Organizer retains full access to:

| Action | Notes |
|---|---|
| Edit event details | Name, dates, location — changes reflect on public page |
| Add/edit ticket types | Changes reflect publicly per ticket visibility rules |
| Edit public website content | About text, images, tabs — reflects immediately |
| Add sessions, speakers, sponsors | Auto-populates relevant public tabs |
| Edit venue/seating layout | Must go through draft → publish flow in Venue Designer. Warning shown if tickets are on sale. |
| Manage orders and attendees | Full operational access throughout event lifecycle |
| Unpublish event | Returns to `unpublished` state — public page becomes inaccessible |

---

## Venue Designer Publish Rules (Post-Sale)

The venue designer has its own draft/publish cycle separate from the event publish.

| Situation | Rule |
|---|---|
| No tickets sold yet | Organizer can publish layout changes freely |
| Tickets on sale but no seats sold | Warning shown before publishing layout changes |
| Seats already sold | Warning shown — existing sold seat assignments must not be broken |
| Organizer makes destructive change (deletes a sold seat) | System must block or warn prominently |

---

## Organizer Pre-Publish Checklist

Before hitting Publish, organizer should confirm:

- [ ] Event name, dates, timezone, location filled in
- [ ] Event logo/image uploaded
- [ ] About/description content written in Event Design
- [ ] At least one ticket type created with correct pricing and dates
- [ ] If reserved seating: venue designer layout created and seats mapped to ticket types
- [ ] Venue designer layout published (not in draft)
- [ ] Fee configuration set (absorbed or passed through to buyer)
- [ ] Public site tabs configured (show/hide as needed)
- [ ] Organizer contact email set for public display
- [ ] Preview reviewed and looks correct

---

## Important Rules

- Preview must always work — never gate it behind publish readiness
- Publish and Preview are separate buttons — never combine them into one action
- Slug cannot be changed post-creation — even by the organizer or admin
- Auto state transitions (sold out, registration closed, event ended) are system-driven — organizer does not need to manually change these
- Unpublishing a live event immediately removes public access — use with caution
