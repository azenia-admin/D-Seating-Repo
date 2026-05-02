# Organizer Permissions & Roles

## Overview

The platform uses a two-layer access control system for organizer team members:

| Layer | Description |
|---|---|
| **Built-in roles** | `owner`, `event_admin`, `staff` — hard-coded, always available |
| **Custom roles** | Created per-event by the owner, with any combination of permissions |

Permissions are PHP constants — they live in code, not in a database table. Custom roles are stored in the `event_roles` table as a JSON array of permission keys.

---

## Permission Constants

All permissions are defined in:

```
app/Enums/OrganizerPermission.php
```

### Full Permission List (47 total)

#### Dashboard
| Key | Description |
|---|---|
| `dashboard.view` | View dashboard |
| `analytics.view` | View analytics |

#### Event Management
| Key | Description |
|---|---|
| `event.edit` | Edit event details |
| `event.design` | Edit design & branding |
| `event.website` | Edit event website |
| `event.gallery` | Manage gallery & carousel |
| `event.delete` | Delete event |

#### Tickets & Registration
| Key | Description |
|---|---|
| `tickets.view` | View ticket types |
| `tickets.manage` | Create / edit / delete tickets |
| `discount_codes.view` | View discount codes |
| `discount_codes.manage` | Create / edit / delete discount codes |
| `access_codes.view` | View access codes |
| `access_codes.manage` | Create / edit / delete access codes |
| `display_links.view` | View display links |
| `display_links.manage` | Create / edit / delete display links |
| `email_templates.view` | View email templates |
| `email_templates.manage` | Edit email templates |

#### Orders
| Key | Description |
|---|---|
| `orders.view` | View orders |
| `orders.mark_paid` | Mark orders as paid |
| `orders.refund` | Refund orders |
| `orders.refund_override_checkin` | Full refund when any ticket is already checked in (admin override) |
| `orders.cancel` | Cancel orders |
| `orders.export` | Export orders (CSV) |

#### Attendees
| Key | Description |
|---|---|
| `attendees.view` | View attendees |
| `attendees.add` | Manually add attendees |
| `attendees.edit` | Edit attendee details |
| `attendees.checkin` | Check-in attendees |
| `attendees.change_ticket` | Change ticket type |
| `attendees.reassign_seat` | Reassign seats |
| `attendees.send_payment_link` | Send payment links |
| `attendees.extend_hold` | Extend payment holds |

#### Speakers & Sessions
| Key | Description |
|---|---|
| `speakers.view` | View speakers |
| `speakers.manage` | Manage speakers |
| `sessions.view` | View sessions |
| `sessions.manage` | Manage sessions |

#### Modules
| Key | Description |
|---|---|
| `auction.view` | Access auction module |
| `fund.view` | Access fund-a-need module |
| `donations.view` | Access donations module |
| `meetings.view` | Access meetings module |
| `engage.view` | Access engage module |

#### Settings *(owner-gated by default)*
| Key | Description |
|---|---|
| `settings.payment` | Payment settings |
| `team.view` | View team members |
| `team.manage` | Manage team members |

---

## Built-in Role Permissions

### `owner`
Full access to everything. Cannot be modified.

### `event_admin`
All permissions **except** Settings group. Equivalent to the "Full Admin" default role template.

Defined in: `OrganizerPermission::adminPermissions()`

### `staff`
Limited operate-only access:
- `dashboard.view`
- `orders.view`, `orders.mark_paid`, `orders.export`
- `attendees.view`, `attendees.edit`, `attendees.checkin`
- `attendees.change_ticket`, `attendees.reassign_seat`

Defined in: `OrganizerPermission::staffPermissions()`

---

## Default Role Templates (Seeder)

The `EventRoleSeeder` creates three starting roles for every event:

| Role | Permissions |
|---|---|
| **Check-in Staff** | `dashboard.view`, `orders.view`, `attendees.view`, `attendees.edit`, `attendees.checkin` |
| **Registration Manager** | Tickets, discount/access/display codes, email templates, all orders & attendees permissions |
| **Full Admin** | Everything in `adminPermissions()` — same as built-in event_admin |

---

## Database Schema

### `event_roles`
```sql
id           UUID  PRIMARY KEY
event_id     UUID  FK → events.id  (cascade delete)
name         VARCHAR(100)
description  TEXT  NULLABLE
permissions  JSON  DEFAULT '[]'    -- array of permission key strings
created_at   TIMESTAMP
updated_at   TIMESTAMP
```

### `event_team_members` (addition)
```sql
event_role_id  UUID  NULLABLE  FK → event_roles.id  (set null on delete)
```

---

## How the Permission Seeder Works

**File:** `database/seeders/EventRoleSeeder.php`

**Behaviour:**
- Loops through every event in the database
- If an event **already has custom roles** → skips it entirely (idempotent)
- If an event has **no custom roles** → creates the 3 default templates above
- Prints a summary of how many events were seeded vs skipped

---

## Running the Seeder

### Local / Development

```bash
php artisan db:seed --class=EventRoleSeeder
```

### Production (first-time setup)

```bash
# 1. SSH into the production server
ssh user@your-server.com

# 2. Navigate to the project directory
cd /var/www/your-app

# 3. Run migrations first (if not already done)
php artisan migrate --force

# 4. Run the role seeder
php artisan db:seed --class=EventRoleSeeder --force
```

> The `--force` flag is required in production because Laravel blocks seeders
> from running in a non-local environment without it.

### As part of a full deployment

If running the full `DatabaseSeeder` in production is not safe (it may recreate
demo data), run **only** the role seeder:

```bash
php artisan db:seed --class=EventRoleSeeder --force
```

### Verify it ran

```bash
php artisan tinker --execute="echo \App\Models\EventRole::count() . ' roles in DB';"
```

Or check directly in the database:

```sql
SELECT e.name AS event, r.name AS role, JSON_LENGTH(r.permissions) AS perm_count
FROM event_roles r
JOIN events e ON e.id = r.event_id
ORDER BY e.name, r.name;
```

---

## Re-running the Seeder

The seeder is **idempotent** — safe to run multiple times.

- Events that already have custom roles are **skipped**
- Only events with **zero** custom roles receive the defaults

This means running it again after organizers have created their own roles will
not overwrite or duplicate anything.

---

## Adding a New Permission

1. Add the constant to `app/Enums/OrganizerPermission.php`:

```php
const MY_NEW_PERMISSION = 'module.action';
```

2. Add it to the `grouped()` array so it appears in the UI:

```php
'My Section' => [
    self::MY_NEW_PERMISSION => 'Human-readable label',
],
```

3. If it should be included in `event_admin` by default, add it to `adminPermissions()`.

4. No migration needed — permissions are code constants, not database rows.

---

## Adding a New Default Role Template

Edit `EventRoleSeeder::$templates` in `database/seeders/EventRoleSeeder.php`:

```php
[
    'name'        => 'My New Role',
    'description' => 'Description of what this role can do.',
    'permissions' => [
        OrganizerPermission::ORDERS_VIEW,
        OrganizerPermission::ATTENDEES_CHECKIN,
        // add more as needed
    ],
],
```

Then run:

```bash
# Only seeds events that have zero custom roles
php artisan db:seed --class=EventRoleSeeder --force
```

> To seed a new template for events that already have roles, you would need a
> separate one-time migration or artisan command.

---

## Authorization Flow

When a team member performs an action:

```
Request hits controller
        ↓
Controller calls authorizeEventOwner / authorizeEventConfigure / authorizeEventOperate
        ↓
EventPolicy checks the user's role for this event
        ↓
If role = 'owner'        → always passes
If role = 'event_admin'  → passes configure + operate gates
If role = 'staff'        → passes operate gate only
If event_role_id is set  → checks EventRole::hasPermission(key)
                           or EventRole::hasAnyPermission([keys]) for broad gates
```

**Key files:**
- `app/Policies/EventPolicy.php` — gate definitions
- `app/Http/Controllers/Concerns/AuthorizesOrganizerEvent.php` — controller helpers
- `app/Enums/OrganizerPermission.php` — all permission constants
- `app/Models/EventRole.php` — `hasPermission()`, `hasAnyPermission()`
