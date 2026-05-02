---
name: Event team members (detailed)
overview: >-
  Full specification for event-level team invites on `event_team_members`, including DB review,
  schema additions, invite lifecycle, authorization matrix, edge cases, and phased delivery.
  Companion to the Cursor plan; keep in sync when scope changes.
todos:
  - id: schema-role-model
    content: Migration(s) for role, indexes, optional invited_by; EventTeamMember model + Event relations
    status: pending
  - id: owner-team-crud
    content: Invite/revoke/resend/list APIs + AJAX Team UI (validation, toasts, loading states)
    status: pending
  - id: invite-accept-mail
    content: Mailable, signed accept URL, register/login bridge, atomic accept transaction
    status: pending
  - id: authz-refactor
    content: EventPolicy or middleware groups; replace assertOwner with role-aware checks per route
    status: pending
  - id: team-dashboard-nav
    content: Dashboard query for owned + team events; nav visibility by capability
    status: pending
  - id: tests
    content: Feature + unit tests from edge-case matrix; authorization smoke per role
    status: pending
isProject: true
---

# Event team members — detailed plan (DB-reviewed)

This document is grounded in **actual migrations** in this repository, not only `schema.md`.

---

## 1. Current database structure (verified)

### 1.1 `users` — [`2025_04_06_100001_create_users_and_auth_tables.php`](database/migrations/2025_04_06_100001_create_users_and_auth_tables.php)

| Column | Notes |
|--------|--------|
| `id` | UUID PK |
| `first_name`, `last_name` | max 100 |
| `email` | **191** chars, **unique** (case handling must be application-level; MySQL unique is case-insensitive for default collation on many installs) |
| `password` | nullable |
| `email_verified_at`, `timezone`, `last_login_at`, `remember_token`, `timestamps` | |

**Relevant follow-up:** [`2026_04_09_212536_drop_role_column_from_users_table.php`](database/migrations/2026_04_09_212536_drop_role_column_from_users_table.php) removes `role`. **Platform roles are not stored on `users`.** Organizer-wide “admin” is **out of scope** for `event_team_members` unless a new table is introduced later.

### 1.2 `events` — [`2025_04_06_100002_create_events_table.php`](database/migrations/2025_04_06_100002_create_events_table.php) + later alters

- **Ownership:** `organizer_id` → `users.id`, **`constrained(...)->cascadeOnDelete()`** — deleting the organizer user deletes all their events.
- **Identity:** `id` UUID PK; `slug` unique (50).
- Subsequent migrations add design fields, `design_type`, cover/carousel fields, and **drop** some registration window columns — **team feature does not depend on those** except that “publish” and “design” are product capabilities tied to `events.status` and design routes.

### 1.3 `event_team_members` — [`2025_04_06_100003_create_event_team_members_table.php`](database/migrations/2025_04_06_100003_create_event_team_members_table.php)

| Column | Type / FK | Behavior |
|--------|-----------|----------|
| `id` | UUID PK | |
| `event_id` | FK → `events` | **cascade on delete** — team rows removed when event is deleted |
| `user_id` | FK → `users`, **nullable** | **nullOnDelete** — if a user is deleted, `user_id` becomes null; row may still exist for audit |
| `invite_email` | string **191** | must align with invite UX and `users.email` length |
| `invite_token` | nullable string | **not hashed in DB today** — treat as secret in transit; consider hashing at rest (see §4.3) |
| `invite_sent_at`, `accepted_at`, `revoked_at` | nullable timestamps | |
| `created_at` | nullable timestamp | **no `updated_at`** — append-only style; role changes (if allowed) may need a new migration adding `updated_at` or audit log |

**Constraints:** `unique(['event_id', 'invite_email'])` — **one row per email per event** (pending or accepted; see edge cases).

**Missing for product:** **`role`** (staff vs event-level admin), optional **`invited_by`**, and possibly **`updated_at`** if you allow post-accept edits.

### 1.4 Related FK pattern (orders)

[`orders.event_id`](database/migrations/2025_04_06_100016_create_orders_table.php) → `events` **cascadeOnDelete**. Team members need **read/manage orders for that `event_id` only**, not other events.

---

## 2. Proposed schema additions (new migration)

**Minimum:**

- `role` — `enum('staff','event_admin')` (or names you standardize on). **NOT NULL** for new rows after backfill.
  - Backfill existing rows: if any exist in production, set default (e.g. `staff`) or delete orphan test rows first.

**Strongly recommended:**

- `invited_by` — nullable `foreignUuid` → `users`, **nullOnDelete** — audit who sent the invite.
- Composite **index** `(user_id, revoked_at, accepted_at)` — fast “list events I can access as team member” (filter `user_id IS NOT NULL`, `accepted_at IS NOT NULL`, `revoked_at IS NULL`).
- Optional: index `(event_id, revoked_at)` for listing members on settings page.

**Optional (if product allows changing role after accept):**

- `updated_at` + touch model on role change, or store changes in `audit_logs` if that table exists and is used.

**Token storage (security hardening):**

- Either keep single opaque token in `invite_token` and **treat as password-equivalent**, or store **`invite_token_hash`** (bcrypt/SHA-256 of random bytes) and drop raw token after generation — accept flow verifies against hash. Plan for **one-time use**: clear token fields on successful accept.

**Do not add** organizer-wide billing flags to this table — that belongs to a future organizer-entity model.

---

## 3. Conceptual model and state machine

### 3.1 Roles (event-scoped)

| Role | Typical capabilities (to be frozen before build) |
|------|---------------------------------------------------|
| **Owner** | `events.organizer_id === auth()->id()` — full control including billing, delete event, team management |
| **event_admin** | Broad **single-event** admin (content, sessions, analytics, many settings) — **exclude** what you mark owner-only (see §3.3) |
| **staff** | Narrow: orders, attendees, check-in per [`schema.md`](schema.md) |

### 3.2 Invite / membership states

Derived from columns:

| State | Condition |
|-------|-----------|
| **Pending invite** | `accepted_at` null, `revoked_at` null, (`user_id` null or pre-linked policy — prefer null until accept) |
| **Active member** | `accepted_at` not null, `revoked_at` null, `user_id` not null |
| **Revoked** | `revoked_at` not null — **cannot** use invite link; **should not** access organizer routes (even if `user_id` still set — enforce in policy) |
| **Orphan after user delete** | `user_id` null per FK — treat as **inactive**; optionally allow organizer to “re-invite” same email (new row or update — unique constraint forces **update same row** if same email) |

**Recommended rule:** On accept, set `user_id`, `accepted_at`, **null `invite_token`**, set `invite_sent_at` unchanged or append resend history in audit only.

```mermaid
stateDiagram-v2
  [*] --> Pending: organizer_invites
  Pending --> Active: accept_valid_token_matching_email
  Pending --> Revoked: organizer_revokes
  Active --> Revoked: organizer_revokes
  Revoked --> [*]
  Pending --> Pending: resend_email
```

### 3.3 Owner-only vs role matrix (must be decided explicitly)

Resolve tension between [`team.blade.php` copy](resources/views/organizer/events/settings/team.blade.php) (“Event Admins” configure event, sessions, speakers) and [`schema.md`](schema.md) (team: orders, attendee lookup, check-in **only**).

**Suggested default matrix (adjust in product sign-off):**

| Capability | Owner | event_admin | staff |
|------------|-------|-------------|-------|
| Team settings (invite/revoke) | Yes | No | No |
| Billing / payment / widgets / integrations | Yes | No | No |
| Publish / unpublish / cancel event | Yes | No* | No |
| Venue / seat designer, ticket types, discount codes | Yes | Yes* | No |
| Orders, attendees, check-in, refunds (if in scope) | Yes | Yes | Yes |
| Event website / design / content pages | Yes | Yes* | No* |

\*Cells marked “decide” — pick **Yes** or **No** once; implementation follows the table exactly.

---

## 4. Edge cases and required behavior

### 4.1 Invites and uniqueness

- **Duplicate invite (same email, same event):** DB unique constraint prevents second row — API must return **422** with friendly message (“Already invited or a member”).
- **Invite organizer’s own email:** Reject — they are already owner (`organizer_id`). **422** with clear copy.
- **Invite email that already belongs to an accepted member:** Covered by unique `(event_id, invite_email)` if email is stable; if member was removed by revoke, **same email could theoretically be re-added** — either reuse row (update `revoked_at` to null, new token) or require new migration to allow history; **simplest:** allow **new invite only if previous row is revoked** by updating that row (clears `accepted_at`/`user_id` is wrong — better: **new row** requires dropping unique or soft-delete pattern). **Practical approach:** On revoke, keep row; **re-invite** = set new token, clear `accepted_at`/`user_id`, clear `revoked_at` — **only if business allows re-invite same email**. If unique includes only non-revoked rows, MySQL cannot partial-unique — **application rule:** one logical membership per email per event; use **single row** lifecycle (pending → active → revoked → organizer “reopens” invite by clearing revoke and reissuing token on **same row**).
- **Whitespace / unicode in email:** Trim; normalize to lowercase before compare/storage.
- **Email length > 191:** Reject validation (match column).

### 4.2 Acceptance and authentication

- **Not logged in:** Accept URL lands on login/register; after auth, **must** match `invite_email` to `auth()->user()->email` (normalized).
- **Logged in as wrong user:** Show error — “This invite is for another email address.” **403** or **409**; offer logout.
- **Logged in as correct user, pending invite:** Atomic update: verify token, not revoked, not already accepted, set `user_id`, `accepted_at`, clear token.
- **Token invalid / expired:** **404** or generic “Invalid or expired invite” (no user enumeration).
- **Already accepted:** Second click on link → idempotent **302** to event dashboard with info flash, or **410 Gone**.
- **Revoked before accept:** Reject with same generic invalid message as wrong token (optional: distinguish only in logs).

### 4.3 Security and abuse

- **Rate limit:** `POST` accept, `POST` invite, `POST` resend (per IP + per user).
- **CSRF:** Session routes use Laravel tokens; accept link may be GET — **prefer POST from landing page** with hidden token, or signed URL with expiry.
- **Signed URL expiry:** e.g. 7 days configurable; **resend** issues new signature.
- **Timing attacks:** Use `hash_equals` for token compare if storing hash.
- **IDOR:** Every organizer route must check **event** + **role**, not just `event_team_members.id` from user input without event scoping.

### 4.4 Data integrity

- **Event deleted:** CASCADE removes `event_team_members` — no orphan team rows.
- **User deleted:** `user_id` → null — member row remains; **treat as inactive**; show in UI as “account removed” or hide; **re-invite** flow may create confusion — product: **delete row** vs **keep audit** (recommend keep audit, hide from active list).
- **Organizer (owner) user deleted:** CASCADE deletes events — team rows gone with event.

### 4.5 Concurrency

- **Double accept:** Use **database transaction** + row lock (`lockForUpdate`) on `event_team_members` row or check `accepted_at IS NULL` in `UPDATE ... WHERE id = ? AND accepted_at IS NULL`.
- **Concurrent resend:** Last write wins on token; both emails may be sent — acceptable if token rotates once.

### 4.6 Multi-event / same person

- Same **user** can be `staff` on event A and `event_admin` on event B — **independent rows**.
- Same **user** is **owner** of event A and **team member** on event B — allowed; authorization checks **owner first** (full access on owned events).

### 4.7 UI / UX edge cases

- **Empty team list:** Zero-state + CTA.
- **Search/filter:** Client or server; pagination if large (unlikely early).
- **Owner viewing team page:** Always allowed; team members **must not** access team management routes — **403** + hidden nav.

---

## 5. API shape (organizer, JSON)

All under `auth` middleware; event scoped with route model binding `Event $event`.

| Method | Path (example) | Who | Behavior |
|--------|----------------|-----|----------|
| GET | settings team page | Owner | SSR list + Alpine/JS bootstrap |
| GET | `.../team-members` or JSON inline | Owner | Paginated members + pending |
| POST | `.../team-members` | Owner | Create pending invite, send mail |
| POST | `.../team-members/{member}/resend` | Owner | Refresh token + resend |
| DELETE | `.../team-members/{member}` | Owner | Set `revoked_at` |
| PATCH | `.../team-members/{member}` | Owner | Optional: change `role` if allowed |

Accept flow (public or `auth`):

| Method | Path | Behavior |
|--------|------|----------|
| GET/POST | `/organizer/invitations/event-team/{token}` | Validate, show confirm; POST completes accept |

Use **`expectsJson()`** patterns consistent with other organizer forms.

---

## 6. Authorization implementation strategy

1. Add **`EventPolicy`** methods: `manageTeam`, `viewOrders`, `design`, `billing`, etc., delegating to **owner** OR (`event_team_members` active + role).
2. Replace private **`assertOwner`** with **`authorize` or `$this->authorize(...)`** per action; keep a small **`AssertEventAccess`** helper for controllers that need **read** vs **write**.
3. **Middleware groups** (optional but reduces mistakes):

- `organizer.event.owner` — team CRUD, billing, publish, delete event
- `organizer.event.config` — owner OR `event_admin`
- `organizer.event.ops` — owner OR `event_admin` OR `staff` where ops-only

4. **403 everywhere** sensitive capabilities are attempted; **never** rely on hidden UI alone.

---

## 7. Phased delivery (unchanged structure, more concrete)

**Phase A — Schema + model + owner-only APIs + UI**

- Migration(s) from §2; model; policies for **manageTeam** only; wire routes; AJAX team page.

**Phase B — Mail + accept flow**

- Mailable; signed URLs; registration path for new users (reuse existing registration if present); tests for §4.

**Phase C — Full authz rollout**

- Apply policy to **all** organizer `events/{event}` routes; dashboard + nav.

**Phase D — Polish**

- Audit log entries for invite/revoke; admin observability.

---

## 8. Testing matrix (minimum)

| # | Scenario | Expected |
|---|----------|----------|
| 1 | Owner invites valid email | 201, row pending, email queued |
| 2 | Duplicate invite | 422 |
| 3 | Invite owner email | 422 |
| 4 | Accept with valid token + matching user | `accepted_at` set, token cleared |
| 5 | Accept wrong user | 403/409 |
| 6 | Accept revoked | failure |
| 7 | Staff hits billing route | 403 |
| 8 | event_admin hits team route | 403 |
| 9 | Owner deletes user who was member | `user_id` null; member cannot access |
| 10 | Event deleted | team rows cascade gone |

---

## 9. Files and touchpoints (reference)

- Migrations: new file under [`database/migrations/`](database/migrations/)
- Models: [`app/Models/Event.php`](app/Models/Event.php), new `EventTeamMember.php`
- Controllers: new team controller + [`EventSettingsController`](app/Http/Controllers/Organizer/EventSettingsController.php)
- Routes: [`routes/web.php`](routes/web.php)
- Views: [`resources/views/organizer/events/settings/team.blade.php`](resources/views/organizer/events/settings/team.blade.php)
- Mail: [`app/Mail/`](app/Mail/) new mailable
- Policies: `app/Policies/EventPolicy.php` (new or extend)
- Tests: `tests/Feature/Organizer/EventTeamMemberTest.php` (example path)

---

## 10. Open product decisions (resolve before Phase C)

1. Final **capability matrix** (§3.3).
2. **Re-invite after revoke:** same row update vs new token rules (§4.1).
3. Whether **event_admin** may **publish** or **manage ticket types** — high impact routes.

Once these are fixed, implementation is mechanical against this document.
