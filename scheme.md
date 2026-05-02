# Azenia Seating & Event Platform — Laravel 12 Migrations

> **Stack:** Laravel 12 · MySQL 8+ · Alpine.js · Redis (seat locking)  
> **Source:** PRD Final, AcceleEvents screenshots (Event Format → Event Elements → Event Setup wizard), Floor Plan Designer screenshots  
> **Total tables:** 38 across 8 domains  
> **Run order matters** — migrations are numbered to respect foreign key dependencies

---

## Cursor Instructions

Generate one migration file per table below, in the exact order listed.  
All migrations go in `database/migrations/`.  
Use `Schema::create()` for new tables.  
Use `$table->uuid('id')->primary()` for UUID PKs unless stated otherwise.  
Use `$table->timestamps()` unless the table says **append-only** (those get `$table->timestamp('created_at')` only, no `updated_at`).

---

## Domain 1 — Identity & Auth

### 001 — `users`

```php
Schema::create('users', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->enum('role', ['platform_admin', 'organizer'])->default('organizer');
    $table->string('first_name', 100);
    $table->string('last_name', 100);
    $table->string('email', 255)->unique();        // lowercased before storage
    $table->string('password')->nullable();         // nullable for future SSO
    $table->timestamp('email_verified_at')->nullable();
    $table->string('timezone', 64)->default('UTC');
    $table->timestamp('last_login_at')->nullable();
    $table->rememberToken();
    $table->timestamps();
});
```

**Notes:**
- `role` only covers platform-level roles. Event-level team_member access is granted via `event_team_members`, not this field.
- `password` nullable for future social/SSO login.
- `email` always stored lowercase — apply `strtolower()` in User model mutator.

---

### 002 — `password_reset_tokens`

```php
Schema::create('password_reset_tokens', function (Blueprint $table) {
    $table->string('email')->primary();  // one active token per email, new request overwrites
    $table->string('token');             // bcrypt hashed before storage
    $table->timestamp('created_at')->nullable();
    // No updated_at — Laravel default table, expires after 60 min
});
```

---

### 003 — `event_team_members`

```php
Schema::create('event_team_members', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('event_id')->constrained('events')->cascadeOnDelete();
    $table->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete();
    $table->string('invite_email', 255);
    $table->string('invite_token')->nullable();     // nulled after accepted
    $table->timestamp('invite_sent_at')->nullable();
    $table->timestamp('accepted_at')->nullable();   // null = pending
    $table->timestamp('revoked_at')->nullable();    // soft-revoke, row kept for audit
    $table->timestamp('created_at');

    $table->index('event_id');
    $table->index('invite_email');
    $table->unique(['event_id', 'invite_email']);   // one invite per email per event
});
```

**Access scope (enforce in middleware):**
- `team_member` can access: orders, attendee lookup, check-in ONLY.
- Cannot access: billing, settings, ticket setup, venue designer, publish.

---

## Domain 2 — Events & Website

### 004 — `events`

```php
Schema::create('events', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('organizer_id')->constrained('users')->cascadeOnDelete();

    // === Wizard Step 1: Event Format ===
    // Completed before reaching screenshot 1
    $table->enum('event_format', ['in_person', 'virtual', 'hybrid'])->nullable();

    // === Wizard Step 2: Event Elements (screenshot 1) ===
    // 6 selectable modules: registration, fundraising, expo,
    // regular_sessions, networking, main_stage_sessions
    // NOTE: Two distinct session types from screenshot: Regular Sessions & Main Stage Sessions
    $table->json('modules')->nullable();
    // e.g. ["registration","regular_sessions","main_stage_sessions","networking"]

    // Fundraising sub-tools — only set if 'fundraising' in modules
    // From PRD §5.1.2: donation, auction, fund_a_need, raffle, text_to_give
    $table->json('fundraising_tools')->nullable();

    // === Wizard Step 3: Event Setup (screenshot 2) ===
    $table->string('name', 255);
    // Slug: max 50 chars (screenshot shows "20/50" counter)
    // PRD §5.1.3: subdomain-based. AcceleEvents uses path /e/slug.
    // Azenia uses subdomain: {slug}.azeniaseating.com
    $table->string('slug', 50)->unique();   // globally unique, lowercase, hyphens only
    $table->timestamp('starts_at');         // stored UTC
    $table->timestamp('ends_at');           // stored UTC
    $table->string('timezone', 64)->default('UTC');  // IANA tz, shown as "(Pakistan Time)" in screenshot

    // Location (screenshot 2 shows type dropdown + text + Google Maps pin)
    $table->enum('location_type', ['venue', 'online', 'tbd', 'other'])->default('venue');
    $table->string('location_name', 255)->nullable();           // venue display name
    $table->text('location_address')->nullable();               // free-text address
    $table->decimal('location_lat', 10, 7)->nullable();         // Google Maps pin lat
    $table->decimal('location_lng', 10, 7)->nullable();         // Google Maps pin lng
    $table->string('location_place_id', 255)->nullable();       // Google Places API place_id
    $table->text('location_formatted_address')->nullable();     // Google formatted address

    // === Event lifecycle ===
    $table->enum('status', [
        'draft',        // wizard in progress or unpublished
        'published',    // publicly accessible
        'ended',        // event date has passed
        'cancelled',
    ])->default('draft')->index();

    // === Registration window (§9.1.4 registration states) ===
    $table->timestamp('registration_opens_at')->nullable();   // null = open on publish
    $table->timestamp('registration_closes_at')->nullable();  // null = closes when event ends
    $table->timestamp('pre_event_access_at')->nullable();     // attendee hub access before start

    // === Additional event settings (§8) ===
    $table->string('event_type', 100)->nullable();            // free-form e.g. "Conference", "Gala"
    $table->boolean('is_private')->default(false);            // unlisted/unsearchable §8.1.3
    $table->unsignedInteger('capacity')->nullable();          // overall cap, null = unlimited

    // === Wizard tracking ===
    // Allows organiser to resume a half-completed wizard
    $table->unsignedTinyInteger('wizard_step')->default(1);   // 1=format, 2=elements, 3=setup
    $table->boolean('wizard_completed')->default(false);       // true once step 3 submitted

    // === Publish tracking ===
    $table->timestamp('published_at')->nullable();

    $table->timestamps();

    $table->index('organizer_id');
    $table->index('status');
});
```

**Notes:**
- `slug` max 50 chars — confirmed from screenshot 2 character counter "20/50".
- `location_lat` / `location_lng` — required to place the Google Maps pin shown in screenshot 2.
- `location_place_id` — stores the Google Places ID so the map re-renders correctly when editing.
- `modules` JSON array — exact keys from screenshot 1: `registration`, `fundraising`, `expo`, `regular_sessions`, `networking`, `main_stage_sessions`.
- `wizard_step` + `wizard_completed` — allows dashboard to show "continue setup" prompt if organiser abandoned the wizard mid-flow.
- Registration state is **computed** from `status` + `registration_opens_at` + `registration_closes_at` + `ends_at`. Not stored separately.

---

### 005 — `event_website`

```php
Schema::create('event_website', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('event_id')->unique()->constrained('events')->cascadeOnDelete();

    // Appearance
    $table->string('theme', 50)->default('classic');
    $table->string('logo_path')->nullable();              // S3 path
    $table->string('hero_image_path')->nullable();        // page header image
    $table->string('card_image_path')->nullable();        // event card thumbnail
    $table->string('primary_color', 7)->nullable();       // hex brand color

    // Content
    $table->longText('about_content')->nullable();        // rich text HTML §9.1.1

    // Public navigation tabs — ordered array §9.1.2
    // possible values: about, agenda, speakers, sponsors, exhibitors, donate, venue_map
    $table->json('visible_tabs')->nullable();

    // Public contact display §9.1.3
    $table->string('contact_name', 255)->nullable();
    $table->string('contact_email', 255)->nullable();
    $table->string('contact_phone', 30)->nullable();      // optional per PRD

    $table->timestamps();
});
```

**Note:** Created automatically when event is created (via model observer or `creating` event).

---

### 006 — `badge_templates`

```php
Schema::create('badge_templates', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('event_id')->unique()->constrained('events')->cascadeOnDelete();

    $table->string('name', 100)->default('Standard Badge');
    $table->decimal('width_mm', 6, 2)->default(100);      // badge physical width
    $table->decimal('height_mm', 6, 2)->default(70);      // badge physical height

    // Full badge layout: field positions, fonts, QR placement, logo
    $table->longText('layout_json')->nullable();

    // Which attendee fields to print — ordered array
    // e.g. ["first_name","last_name","company","ticket_type","qr_code"]
    $table->json('fields_to_print')->nullable();

    $table->boolean('is_active')->default(true);
    $table->timestamps();
});
```

---

## Domain 3 — Venue & Seating

### 007 — `venue_layouts`

```php
Schema::create('venue_layouts', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('event_id')->unique()->constrained('events')->cascadeOnDelete();

    // Canvas dimensions from Dimensions dialog (shown as "90' × 90'" in designer screenshots)
    $table->decimal('canvas_width_ft', 8, 2)->default(90);
    $table->decimal('canvas_height_ft', 8, 2)->default(90);

    // Two-state design: draft (working) and published (what attendees see)
    $table->longText('draft_json')->nullable();       // auto-saved on every change
    $table->longText('published_json')->nullable();   // last confirmed publish

    // Drives "unpublished changes" warning badge in designer header
    $table->boolean('has_unpublished_changes')->default(false);

    $table->foreignUuid('published_by')->nullable()->constrained('users')->nullOnDelete();
    $table->timestamp('published_at')->nullable();
    $table->timestamps();
});
```

---

### 008 — `seat_categories`

**This is the Category dropdown in the designer right panel (screenshots 2 & 3).**

```php
Schema::create('seat_categories', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('event_id')->constrained('events')->cascadeOnDelete();

    // Links category to a purchasable ticket type
    // null = "No category assigned" (default state in screenshots)
    $table->foreignUuid('ticket_type_id')->nullable()->constrained('ticket_types')->nullOnDelete();

    // Shown in Category dropdown AND attendee seat legend
    $table->string('name', 150);
    $table->string('color_hex', 7)->default('#3B82F6');   // seat color in canvas + legend
    $table->string('description', 255)->nullable();
    $table->unsignedSmallInteger('sort_order')->default(0);

    $table->index('event_id');
    $table->unique(['event_id', 'name']);   // unique category names per event
    $table->timestamps();
});
```

---

### 009 — `venue_objects`

**One row per designer element: rows of seats, tables, or decorative shapes.**

```php
Schema::create('venue_objects', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('venue_layout_id')->constrained('venue_layouts')->cascadeOnDelete();

    // Category assignment — the dropdown in right panel
    // null = "No category assigned" shown in screenshots 2 & 3
    $table->foreignUuid('seat_category_id')->nullable()->constrained('seat_categories')->nullOnDelete();

    // Object type determines which sub-fields apply
    $table->enum('object_type', ['row', 'table', 'shape']);

    // Common to all object types
    $table->string('label', 100)->nullable();           // canvas label e.g. "Table 5"
    $table->string('section_label', 100)->nullable();   // "Section labeling" from right panel
    $table->decimal('x_pos', 10, 4)->default(0);
    $table->decimal('y_pos', 10, 4)->default(0);
    $table->decimal('rotation', 6, 2)->default(0);      // degrees, seen in TABLE panel

    // ── ROW-specific (object_type = 'row') ──────────────────────────────────
    // From screenshot 1 right panel (ROW selected):
    $table->unsignedSmallInteger('row_seat_count')->nullable();  // "Number of seats"
    $table->decimal('row_curve', 6, 2)->nullable();              // "Curve: 0.0"
    $table->decimal('row_spacing', 6, 2)->nullable();            // "Seat spacing: 1.0 pt"

    // Row labeling section
    $table->boolean('row_label_enabled')->nullable();
    $table->string('row_label_format', 20)->nullable();          // "1, 2, 3..." or "A, B, C..."
    $table->smallInteger('row_label_start')->nullable();
    $table->string('row_label_direction', 10)->nullable();       // ltr | rtl
    $table->string('row_displayed_type', 20)->nullable();        // "Row"

    // Seat labeling section
    $table->boolean('seat_label_enabled')->nullable();
    $table->string('seat_label_format', 20)->nullable();
    $table->smallInteger('seat_label_start')->nullable();
    $table->string('seat_label_direction', 10)->nullable();
    $table->string('seat_displayed_type', 20)->nullable();       // "Seat"

    // ── TABLE-specific (object_type = 'table') ──────────────────────────────
    // From screenshot 2 right panel (TABLE selected):
    $table->enum('table_shape', ['round', 'rectangle'])->nullable();
    $table->unsignedSmallInteger('table_chair_count')->nullable();  // "Chairs: 4 chairs"
    $table->unsignedSmallInteger('table_open_spaces')->nullable();  // "Open spaces: 0"
    $table->boolean('table_auto_radius')->nullable();               // "Automatic radius" checkbox
    $table->decimal('table_width_ft', 6, 2)->nullable();            // rectangle width
    $table->decimal('table_depth_ft', 6, 2)->nullable();            // rectangle depth
    $table->decimal('table_diameter_ft', 6, 2)->nullable();         // circle diameter
    $table->boolean('table_label_visible')->nullable();             // "Visible" checkbox
    $table->unsignedSmallInteger('chair_label_start')->nullable();  // "Start at: 1"
    $table->string('chair_label_direction', 20)->nullable();        // "Clockwise"

    // ── SHAPE-specific (object_type = 'shape') ──────────────────────────────
    // From screenshot 3 Shapes panel: Circle, Square, Triangle
    // Decorative only — no seat_category_id ever set for shapes
    $table->enum('shape_type', ['circle', 'square', 'triangle'])->nullable();
    $table->decimal('shape_width', 8, 4)->nullable();
    $table->decimal('shape_height', 8, 4)->nullable();
    $table->string('shape_color', 7)->nullable();

    $table->index('venue_layout_id');
    $table->timestamps();
});
```

---

### 010 — `venue_seats`

**One row per individual purchasable seat position.**

```php
Schema::create('venue_seats', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('venue_layout_id')->constrained('venue_layouts')->cascadeOnDelete();
    $table->foreignUuid('venue_object_id')->constrained('venue_objects')->cascadeOnDelete();

    // Denormalised from parent object — updated when object category changes
    // Enables fast seat-map queries without joining through venue_objects
    $table->foreignUuid('seat_category_id')->nullable()->constrained('seat_categories')->nullOnDelete();

    // Human label shown in UI and audit logs e.g. "A-12", "T3-S2"
    $table->string('seat_ref', 50)->index();
    $table->string('seat_number', 20)->nullable();      // label within row or table

    // Absolute canvas coordinates for rendering seat map at checkout
    $table->decimal('x_pos', 10, 4);
    $table->decimal('y_pos', 10, 4);

    // Seat availability state
    // held_online = Redis TTL 600s (key: seat_lock:{id}:{session_token})
    // held_offline = DB-based 48h (uses held_until column)
    // blocked = organiser manually blocked (wheelchair, staff, etc.)
    $table->enum('status', ['available', 'held_online', 'held_offline', 'sold', 'blocked'])
          ->default('available')
          ->index();

    // Only set for held_offline — when 48h window expires
    // held_online expiry is managed entirely by Redis TTL
    $table->timestamp('held_until')->nullable();

    // Maps to table_open_spaces in venue_objects
    // Exists visually but is NOT purchasable
    $table->boolean('is_open_space')->default(false);

    $table->index('venue_layout_id');
    $table->index('venue_object_id');
    $table->unique(['venue_layout_id', 'seat_ref']);    // unique seat labels per layout
    $table->timestamps();
});
```

---

## Domain 4 — Tickets & Codes

### 011 — `ticket_types`

```php
Schema::create('ticket_types', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('event_id')->constrained('events')->cascadeOnDelete();

    $table->string('name', 255);
    $table->text('description')->nullable();

    // Price stored in cents — NEVER decimal (avoids float rounding bugs)
    // 0 = free ticket
    $table->unsignedInteger('price_cents')->default(0);

    // Seat selection toggle §11.1.2
    // true = reserved seating required at checkout
    // false = general admission, quantity-based only
    $table->boolean('seat_enabled')->default(false);

    // Inventory
    $table->unsignedInteger('quantity_total')->nullable();   // null = unlimited (GA only)
    $table->unsignedInteger('quantity_sold')->default(0);    // denormalised, atomic increment
    $table->unsignedInteger('quantity_held')->default(0);    // currently locked
    // available = quantity_total - quantity_sold - quantity_held

    // Sales window
    $table->timestamp('sales_start_at')->nullable();    // null = on sale when event publishes
    $table->timestamp('sales_end_at')->nullable();      // null = until event ends

    // Per-order limits §11.1.1
    $table->unsignedTinyInteger('min_per_order')->default(1);
    $table->unsignedTinyInteger('max_per_order')->nullable();   // null = uncapped

    // Visibility §11.1.1
    $table->enum('visibility', ['public', 'hidden', 'invite_only'])->default('public');

    // Fees §11.1.5
    $table->decimal('fee_percent', 5, 2)->default(0);
    $table->enum('fee_type', ['absorb', 'pass_through'])->default('absorb');

    // Approval workflow (AcceleEvents: approve/deny/waitlist)
    $table->boolean('requires_approval')->default(false);

    $table->unsignedSmallInteger('sort_order')->default(0);
    $table->boolean('is_active')->default(true);
    // NOTE: seat_enabled=true ticket cannot be is_active=true without seat_category mapping §26

    $table->index('event_id');
    $table->timestamps();
});
```

---

### 012 — `registration_form_fields`

```php
Schema::create('registration_form_fields', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('event_id')->constrained('events')->cascadeOnDelete();

    // Which form this field appears on
    $table->enum('applies_to', ['buyer', 'attendee', 'both'])->default('attendee');

    // null = show for all tickets; array of UUIDs = only for those ticket types
    $table->json('ticket_type_ids')->nullable();

    $table->enum('field_type', [
        'text', 'textarea', 'email', 'phone', 'number',
        'select', 'multiselect', 'checkbox', 'date', 'file_upload'
    ]);

    $table->string('label', 255);
    $table->string('placeholder', 255)->nullable();
    $table->boolean('is_required')->default(false);

    // true = built-in field (first_name, last_name, email, phone, address)
    // Cannot be deleted by organiser
    $table->boolean('is_system_field')->default(false);

    // AcceleEvents conditional logic
    // e.g. {"show_if": {"field_id": "uuid", "equals": "Yes"}}
    $table->json('conditional_logic')->nullable();

    $table->unsignedSmallInteger('sort_order')->default(0);
    $table->index('event_id');
    $table->timestamps();
});
```

---

### 013 — `registration_field_options`

```php
Schema::create('registration_field_options', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('field_id')
          ->constrained('registration_form_fields')
          ->cascadeOnDelete();

    $table->string('label', 255);    // display label e.g. "Vegetarian"
    $table->string('value', 255);    // stored value (may differ from label)
    $table->unsignedSmallInteger('sort_order')->default(0);

    $table->index('field_id');
    // No timestamps — simple lookup data
});
```

---

### 014 — `discount_codes`

```php
Schema::create('discount_codes', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('event_id')->constrained('events')->cascadeOnDelete();

    // Case-insensitive unique per event — store as-entered, match with LOWER()
    $table->string('code', 100)->index();
    $table->unique(['event_id', 'code']);   // enforce via DB; also do LOWER() check in app

    $table->enum('discount_type', ['percent', 'fixed_cents']);
    // percent: 0–100.0000, fixed_cents: amount in cents
    $table->decimal('discount_value', 10, 4);

    // Scope §12.1.1
    $table->enum('scope', ['order', 'ticket_specific'])->default('order');
    // null when scope=order; array of ticket_type UUIDs when scope=ticket_specific
    $table->json('applicable_ticket_type_ids')->nullable();

    $table->unsignedInteger('max_uses')->nullable();     // null = unlimited
    $table->unsignedInteger('times_used')->default(0);   // atomically incremented on confirm

    $table->timestamp('valid_from')->nullable();
    $table->timestamp('valid_until')->nullable();
    $table->boolean('is_active')->default(true);

    $table->index('event_id');
    $table->timestamps();
});
```

---

### 015 — `access_codes`

**Different from discount_codes — these UNLOCK hidden ticket types, not change price.**

```php
Schema::create('access_codes', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('event_id')->constrained('events')->cascadeOnDelete();
    $table->foreignUuid('unlocks_ticket_type_id')
          ->constrained('ticket_types')
          ->cascadeOnDelete();

    $table->string('code', 100)->index();
    $table->unique(['event_id', 'code']);

    $table->unsignedInteger('max_uses')->nullable();
    $table->unsignedInteger('times_used')->default(0);
    $table->timestamp('valid_from')->nullable();
    $table->timestamp('valid_until')->nullable();
    $table->boolean('is_active')->default(true);

    $table->index('event_id');
    $table->timestamps();
});
```

---

## Domain 5 — Orders & Payments

### 016 — `buyers`

```php
Schema::create('buyers', function (Blueprint $table) {
    $table->uuid('id')->primary();
    // Scoped to event — same person at two events = two buyer rows (intentional isolation)
    $table->foreignUuid('event_id')->constrained('events')->cascadeOnDelete();

    $table->string('first_name', 100);
    $table->string('last_name', 100);
    $table->string('email', 255)->index();     // search index for check-in §21.1.5
    $table->string('phone', 30)->nullable()->index();  // E.164 normalised, search index

    // Address §16.1.2
    $table->string('address_line1', 255)->nullable();
    $table->string('address_line2', 255)->nullable();
    $table->string('address_city', 100)->nullable();
    $table->string('address_state', 100)->nullable();
    $table->string('address_zip', 20)->nullable();
    $table->string('address_country', 2)->nullable();   // ISO 3166-1 alpha-2

    $table->index('event_id');
    $table->timestamps();
});
```

---

### 017 — `orders`

```php
Schema::create('orders', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('event_id')->constrained('events')->cascadeOnDelete();
    $table->foreignUuid('buyer_id')->nullable()->constrained('buyers')->nullOnDelete();
    $table->foreignUuid('discount_code_id')->nullable()->constrained('discount_codes')->nullOnDelete();
    $table->foreignUuid('access_code_id')->nullable()->constrained('access_codes')->nullOnDelete();

    // null = attendee self-checkout; set = staff manual entry §20
    $table->foreignUuid('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();

    // Human-readable reference e.g. "AZ-00042"
    $table->string('order_number', 20)->unique();

    $table->enum('order_type', ['online', 'manual'])->default('online');

    // Full status lifecycle §22.1.1
    $table->enum('status', [
        'draft',                // checkout in progress (seats locked, not submitted)
        'pending_payment',      // cash/check selected, awaiting payment
        'paid',                 // stripe confirmed or organiser marked paid
        'free',                 // zero-dollar order, no payment needed
        'expired',              // offline unpaid, 48h window elapsed
        'cancelled',
        'refunded',
        'partially_refunded',
    ])->default('draft')->index();

    $table->enum('payment_method', ['stripe', 'cash', 'check'])->nullable();

    // Controls email delivery mode §16.1.4
    // false = all emails to buyer; true = each attendee gets their own email
    $table->boolean('send_to_guests')->default(false);

    // All amounts in cents — NEVER decimal
    $table->unsignedInteger('subtotal_cents')->default(0);   // sum of lines before discount/fee
    $table->unsignedInteger('discount_cents')->default(0);
    $table->unsignedInteger('fee_cents')->default(0);
    $table->unsignedInteger('total_cents')->default(0);       // what buyer owes
    $table->unsignedInteger('amount_paid_cents')->default(0); // sum of confirmed payments
    // balance_due = total_cents - amount_paid_cents (computed, not stored)

    // QR code — one per order §18.1.2
    // UUID encoded into QR image. Shared with buyer AND all attendees.
    $table->string('qr_code', 36)->unique();

    // Running check-in total. Max = total ticket lines on this order.
    $table->unsignedSmallInteger('checkin_count')->default(0);

    // Offline payment expiry (set to NOW+48h for cash/check orders)
    // Null for paid/free. Expiry job queries this index every 15 min. §15.1.3
    $table->timestamp('expires_at')->nullable()->index();

    $table->text('internal_notes')->nullable();     // organiser-only, not shown to buyer
    $table->timestamp('cancelled_at')->nullable();  // orders never hard-deleted §23.1.2

    $table->index('event_id');
    $table->timestamps();
});
```

---

### 018 — `order_lines`

```php
Schema::create('order_lines', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('order_id')->constrained('orders')->cascadeOnDelete();
    $table->foreignUuid('ticket_type_id')->constrained('ticket_types');
    $table->foreignUuid('seat_id')->nullable()->constrained('venue_seats')->nullOnDelete();
    $table->foreignUuid('attendee_id')->nullable()->constrained('attendees')->nullOnDelete();

    // Snapshots — survive ticket type renames and price edits
    $table->string('ticket_name_snapshot', 255);
    $table->unsignedInteger('unit_price_cents');
    $table->unsignedInteger('fee_cents')->default(0);
    $table->unsignedInteger('discount_cents')->default(0);

    // Line-level status enables partial refunds §23.1.1
    $table->enum('status', ['active', 'refunded', 'cancelled'])->default('active');

    // Set when this specific line is checked in
    // If not null: BLOCKS refund by default (requires admin override) §23.1.1
    $table->timestamp('checked_in_at')->nullable();
    $table->timestamp('refunded_at')->nullable();

    $table->index('order_id');
    $table->timestamps();
});
```

---

### 019 — `attendees`

```php
Schema::create('attendees', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('order_id')->constrained('orders')->cascadeOnDelete();

    // Denormalised for fast event-scoped check-in search §21.1.5
    $table->foreignUuid('event_id')->constrained('events')->cascadeOnDelete();

    $table->string('first_name', 100);
    $table->string('last_name', 100);

    // Required when send_to_guests=true on order §16.1.4
    $table->string('email', 255)->nullable()->index();
    $table->string('phone', 30)->nullable()->index();   // E.164 normalised

    // Address §16.1.3
    $table->string('address_line1', 255)->nullable();
    $table->string('address_city', 100)->nullable();
    $table->string('address_country', 2)->nullable();

    // Registration status lifecycle §22.1.3
    $table->enum('registration_status', [
        'pending_approval',     // when ticket_type.requires_approval = true
        'registered',
        'checked_in',
        'cancelled',
        'refunded',
    ])->default('registered');

    // Approval workflow (AcceleEvents approve/deny)
    $table->timestamp('approved_at')->nullable();
    $table->timestamp('denied_at')->nullable();

    // Denormalised JSON snapshot of form responses for fast display
    // Normalised rows exist in registration_form_responses
    $table->json('form_responses')->nullable();

    $table->timestamp('confirmation_sent_at')->nullable();  // when QR email dispatched

    $table->index('event_id');
    $table->index('order_id');
    $table->timestamps();
});
```

---

### 020 — `registration_form_responses`

```php
Schema::create('registration_form_responses', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('attendee_id')->constrained('attendees')->cascadeOnDelete();
    $table->foreignUuid('field_id')
          ->constrained('registration_form_fields')
          ->cascadeOnDelete();

    // String, serialised JSON (for multi-select), or S3 path (for file_upload)
    $table->text('value')->nullable();

    $table->index('attendee_id');
    $table->index('field_id');
    $table->unique(['attendee_id', 'field_id']);   // one response per field per attendee
    $table->timestamps();
});
```

**Note:** Both `attendees.form_responses` (JSON for display) and this table (normalised for filtering/reporting) are maintained together in the `AttendeeObserver`.

---

### 021 — `ticket_transfers`

```php
Schema::create('ticket_transfers', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('order_line_id')->constrained('order_lines')->cascadeOnDelete();
    $table->foreignUuid('from_attendee_id')->constrained('attendees');
    $table->foreignUuid('to_attendee_id')->nullable()->constrained('attendees')->nullOnDelete();

    $table->string('to_email', 255);            // email transfer was sent to
    $table->string('transfer_token')->nullable();  // single-use token, nulled after accepted

    $table->enum('status', ['pending', 'accepted', 'expired', 'cancelled'])
          ->default('pending');

    // null = buyer-initiated; set = organiser/staff initiated
    $table->foreignUuid('initiated_by')->nullable()->constrained('users')->nullOnDelete();
    $table->timestamp('transferred_at')->nullable();

    $table->index('order_line_id');
    $table->timestamps();
});
```

---

### 022 — `payments`

```php
Schema::create('payments', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('order_id')->constrained('orders')->cascadeOnDelete();

    // null = self-pay Stripe; set = organiser manually recorded
    $table->foreignUuid('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();

    $table->enum('method', ['stripe', 'cash', 'check']);
    $table->unsignedInteger('amount_cents');   // amount this payment covers

    $table->enum('status', [
        'pending',
        'completed',
        'failed',
        'refunded',
        'partially_refunded',
    ])->default('pending');

    // Stripe fields — indexed for webhook lookup
    $table->string('stripe_payment_intent_id')->nullable()->index();
    $table->string('stripe_charge_id')->nullable();  // needed for Stripe refund API calls
    $table->string('stripe_status')->nullable();      // updated via webhook

    // Cumulative refunded against this payment
    $table->unsignedInteger('refunded_amount_cents')->default(0);

    // Offline payment reference (check number, cash receipt note, etc.)
    $table->string('reference_note', 255)->nullable();

    $table->timestamp('paid_at')->nullable();
    $table->index('order_id');
    $table->timestamps();
});
```

---

## Domain 6 — Content & Agenda

### 023 — `session_tracks`

```php
Schema::create('session_tracks', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('event_id')->constrained('events')->cascadeOnDelete();

    $table->string('name', 150);                    // e.g. "Main Stage", "Workshop A"
    $table->string('color_hex', 7)->nullable();     // color-coded track on agenda display
    $table->text('description')->nullable();
    $table->unsignedSmallInteger('sort_order')->default(0);

    $table->index('event_id');
    $table->timestamps();
});
```

---

### 024 — `sessions`

```php
Schema::create('sessions', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('event_id')->constrained('events')->cascadeOnDelete();
    $table->foreignUuid('track_id')->nullable()->constrained('session_tracks')->nullOnDelete();
    $table->foreignUuid('sponsor_id')->nullable()->constrained('sponsors')->nullOnDelete();

    $table->string('title', 255);
    $table->text('description')->nullable();        // rich text
    $table->timestamp('starts_at');                 // stored UTC
    $table->timestamp('ends_at');
    $table->string('room', 150)->nullable();
    $table->unsignedInteger('capacity')->nullable(); // null = unlimited. AcceleEvents room capacity.

    // Maps to modules selected in wizard screenshot 1
    // regular_sessions module = 'regular' | main_stage_sessions module = 'main_stage'
    $table->enum('session_type', [
        'keynote',      // main_stage_sessions module
        'main_stage',   // main_stage_sessions module
        'workshop',     // regular_sessions module
        'panel',        // regular_sessions module
        'networking',   // networking module
        'break',
        'other',
    ])->default('regular')->nullable();

    $table->enum('status', ['draft', 'published', 'cancelled'])->default('draft');
    $table->boolean('is_bookmarkable')->default(true);  // attendee can add to personal agenda
    $table->boolean('requires_rsvp')->default(false);   // uses capacity, triggers waitlist

    $table->string('thumbnail_path')->nullable();
    // Attached documents/links: [{"label":"Slides","url":"..."}]
    $table->json('attachments')->nullable();

    $table->unsignedSmallInteger('sort_order')->default(0);
    $table->index('event_id');
    $table->timestamps();
});
```

---

### 025 — `speakers`

```php
Schema::create('speakers', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('event_id')->constrained('events')->cascadeOnDelete();
    $table->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete();

    $table->string('first_name', 100);
    $table->string('last_name', 100);
    $table->string('email', 255)->nullable();        // for speaker invite flow
    $table->string('title', 150)->nullable();        // job title
    $table->string('company', 150)->nullable();
    $table->text('bio')->nullable();
    $table->string('photo_path')->nullable();        // S3 path for headshot

    // Social links
    $table->string('linkedin_url', 500)->nullable();
    $table->string('twitter_url', 500)->nullable();
    $table->string('website_url', 500)->nullable();

    // AcceleEvents: invite speakers, approval workflow
    $table->enum('status', ['invited', 'confirmed', 'declined', 'cancelled'])
          ->default('invited');
    $table->string('invite_token')->nullable();   // single-use token for speaker self-setup

    $table->boolean('is_featured')->default(false);  // shown prominently on public page
    $table->unsignedSmallInteger('sort_order')->default(0);

    $table->index('event_id');
    $table->timestamps();
});
```

---

### 026 — `session_speakers`

```php
Schema::create('session_speakers', function (Blueprint $table) {
    $table->foreignUuid('session_id')->constrained('sessions')->cascadeOnDelete();
    $table->foreignUuid('speaker_id')->constrained('speakers')->cascadeOnDelete();
    $table->string('role', 50)->nullable();                    // "Moderator", "Panelist"
    $table->unsignedSmallInteger('sort_order')->default(0);

    $table->primary(['session_id', 'speaker_id']);
});
```

---

### 027 — `session_attendee_rsvps`

```php
Schema::create('session_attendee_rsvps', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('session_id')->constrained('sessions')->cascadeOnDelete();
    $table->foreignUuid('attendee_id')->constrained('attendees')->cascadeOnDelete();

    $table->enum('type', ['bookmark', 'rsvp']);
    // bookmark = personal agenda only (no capacity impact)
    // rsvp = claims a capacity slot, can be waitlisted

    $table->enum('status', ['confirmed', 'waitlisted', 'cancelled'])->default('confirmed');

    $table->unique(['session_id', 'attendee_id']);
    $table->index('session_id');
    $table->index('attendee_id');
    $table->timestamp('created_at');
});
```

---

### 028 — `attendee_meetings`

```php
Schema::create('attendee_meetings', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('event_id')->constrained('events')->cascadeOnDelete();
    $table->foreignUuid('requester_attendee_id')->constrained('attendees')->cascadeOnDelete();
    $table->foreignUuid('recipient_attendee_id')->constrained('attendees')->cascadeOnDelete();

    $table->timestamp('proposed_at');
    $table->unsignedSmallInteger('duration_minutes')->default(30);
    $table->string('location_note', 255)->nullable();   // e.g. "Booth 12", "Networking Lounge"
    $table->text('message')->nullable();                // requester message

    $table->enum('status', ['pending', 'accepted', 'declined', 'cancelled', 'completed'])
          ->default('pending');

    $table->index('event_id');
    $table->timestamps();
});
```

---

### 029 — `email_templates`

```php
Schema::create('email_templates', function (Blueprint $table) {
    $table->uuid('id')->primary();
    // null = platform-level default; set = event-specific override
    $table->foreignUuid('event_id')->nullable()->constrained('events')->cascadeOnDelete();

    $table->enum('type', [
        'order_confirmation',
        'payment_reminder',
        'payment_received',
        'checkin_confirmation',
        'speaker_invite',
        'transfer_notification',
    ]);

    // Supports merge tags: {{event_name}}, {{buyer_name}}, {{qr_code}},
    // {{order_number}}, {{event_date}}, {{ticket_type}}, {{seat_ref}}
    $table->string('subject', 255);
    $table->longText('body_html');

    // Organiser can disable a template (e.g. suppress payment reminders)
    $table->boolean('is_active')->default(true);

    $table->unique(['event_id', 'type']);   // one template per type per event
    $table->timestamps();
});
```

---

## Domain 7 — Sponsors, Expo & Fundraising

### 030 — `sponsor_tiers`

```php
Schema::create('sponsor_tiers', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('event_id')->constrained('events')->cascadeOnDelete();

    $table->string('name', 100);                    // "Gold", "Silver", "Presenting"
    $table->text('description')->nullable();
    $table->string('color_hex', 7)->nullable();     // tier badge color on public page
    $table->unsignedSmallInteger('sort_order')->default(0);  // highest tier first

    $table->index('event_id');
    $table->timestamps();
});
```

---

### 031 — `sponsors`

```php
Schema::create('sponsors', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('event_id')->constrained('events')->cascadeOnDelete();
    $table->foreignUuid('tier_id')->nullable()->constrained('sponsor_tiers')->nullOnDelete();

    $table->string('name', 255);
    $table->string('logo_path')->nullable();        // S3 path
    $table->string('website_url', 500)->nullable();
    $table->text('description')->nullable();
    $table->boolean('is_featured')->default(false); // shown in hero/header area
    $table->unsignedSmallInteger('sort_order')->default(0);

    $table->index('event_id');
    $table->timestamps();
});
```

---

### 032 — `exhibitors`

```php
Schema::create('exhibitors', function (Blueprint $table) {
    $table->uuid('id')->primary();
    // Only relevant when events.modules includes 'expo'
    $table->foreignUuid('event_id')->constrained('events')->cascadeOnDelete();

    $table->string('company_name', 255);
    $table->string('booth_number', 50)->nullable();
    $table->string('contact_name', 255)->nullable();
    $table->string('contact_email', 255)->nullable();
    $table->text('description')->nullable();
    $table->string('logo_path')->nullable();
    $table->string('banner_path')->nullable();
    $table->string('website_url', 500)->nullable();

    // AcceleEvents: "set number of staff each exhibitor can bring"
    $table->unsignedSmallInteger('max_staff')->nullable();

    // Self-service portal access token (AcceleEvents exhibitor portal)
    $table->string('portal_token')->nullable()->unique();

    $table->enum('status', ['pending', 'approved', 'rejected', 'cancelled'])
          ->default('pending');
    $table->unsignedSmallInteger('sort_order')->default(0);

    $table->index('event_id');
    $table->timestamps();
});
```

---

### 033 — `exhibitor_staff`

```php
Schema::create('exhibitor_staff', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('exhibitor_id')->constrained('exhibitors')->cascadeOnDelete();
    $table->foreignUuid('attendee_id')->nullable()->constrained('attendees')->nullOnDelete();

    $table->string('email', 255);
    $table->string('name', 200)->nullable();

    $table->index('exhibitor_id');
    $table->timestamp('created_at');
});
```

---

### 034 — `exhibitor_leads`

```php
Schema::create('exhibitor_leads', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('exhibitor_id')->constrained('exhibitors')->cascadeOnDelete();
    $table->foreignUuid('attendee_id')->nullable()->constrained('attendees')->nullOnDelete();
    $table->foreignUuid('captured_by_staff_id')
          ->nullable()
          ->constrained('exhibitor_staff')
          ->nullOnDelete();

    // Denormalised from attendee or manually entered at booth
    $table->string('name', 200)->nullable();
    $table->string('email', 255)->nullable();
    $table->string('phone', 30)->nullable();
    $table->string('company', 255)->nullable();
    $table->text('notes')->nullable();

    // AcceleEvents: "segment and qualify leads"
    $table->enum('qualification', ['hot', 'warm', 'cold'])->nullable();

    $table->index('exhibitor_id');
    $table->timestamp('captured_at');
});
```

---

### 035 — `fundraising_campaigns`

```php
Schema::create('fundraising_campaigns', function (Blueprint $table) {
    $table->uuid('id')->primary();
    // Only relevant when events.modules includes 'fundraising'
    $table->foreignUuid('event_id')->constrained('events')->cascadeOnDelete();

    // Matches PRD §5.1.2 fundraising tools exactly
    $table->enum('type', ['donation', 'auction', 'fund_a_need', 'raffle', 'text_to_give']);

    $table->string('title', 255);
    $table->text('description')->nullable();
    $table->unsignedInteger('goal_cents')->nullable();   // null = no goal
    $table->unsignedInteger('raised_cents')->default(0); // denormalised running total

    $table->timestamp('starts_at')->nullable();
    $table->timestamp('ends_at')->nullable();

    $table->enum('status', ['draft', 'active', 'closed', 'cancelled'])->default('draft');

    $table->index('event_id');
    $table->timestamps();
});
```

---

### 036 — `donations`

```php
Schema::create('donations', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('campaign_id')->constrained('fundraising_campaigns')->cascadeOnDelete();
    $table->foreignUuid('attendee_id')->nullable()->constrained('attendees')->nullOnDelete();
    $table->foreignUuid('payment_id')->nullable()->constrained('payments')->nullOnDelete();

    // For anonymous or non-attendee donors
    $table->string('donor_name', 255)->nullable();
    $table->string('donor_email', 255)->nullable();

    $table->unsignedInteger('amount_cents');
    $table->boolean('is_anonymous')->default(false);
    $table->text('message')->nullable();

    $table->index('campaign_id');
    $table->timestamp('donated_at');
});
```

---

### 037 — `auction_items`

```php
Schema::create('auction_items', function (Blueprint $table) {
    $table->uuid('id')->primary();
    // Only used when campaign.type = 'auction'
    $table->foreignUuid('campaign_id')->constrained('fundraising_campaigns')->cascadeOnDelete();

    $table->string('title', 255);
    $table->text('description')->nullable();
    $table->string('image_path')->nullable();

    $table->unsignedInteger('starting_bid_cents');
    $table->unsignedInteger('reserve_price_cents')->nullable(); // hidden minimum
    $table->unsignedInteger('bid_increment_cents')->default(500); // $5 default

    // Denormalised current highest bid
    $table->unsignedInteger('current_bid_cents')->default(0);

    // Set when auction closes
    $table->foreignUuid('winning_bid_id')->nullable();  // → auction_bids.id (set after close)

    $table->enum('status', ['active', 'closed', 'sold', 'unsold'])->default('active');
    $table->timestamps();
});
```

---

### 038 — `auction_bids`

```php
Schema::create('auction_bids', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('item_id')->constrained('auction_items')->cascadeOnDelete();
    $table->foreignUuid('attendee_id')->constrained('attendees')->cascadeOnDelete();

    $table->unsignedInteger('amount_cents');
    $table->boolean('is_winning')->default(false);   // denormalised current winner flag

    $table->index('item_id');
    $table->timestamp('bid_at');   // append-only — no updated_at
});
```

---

### 039 — `text_to_give_campaigns`

```php
Schema::create('text_to_give_campaigns', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('event_id')->unique()->constrained('events')->cascadeOnDelete();

    $table->string('keyword', 50)->unique();         // donors text this keyword. Globally unique.
    $table->string('short_code', 20)->nullable();    // SMS short code or long number
    $table->unsignedInteger('goal_cents')->nullable();
    $table->unsignedInteger('raised_cents')->default(0);
    $table->unsignedInteger('default_amount_cents')->nullable(); // suggested donation in SMS flow

    $table->enum('status', ['active', 'paused', 'closed'])->default('active');
    $table->timestamps();
});
```

---

### 040 — `text_to_give_donations`

```php
Schema::create('text_to_give_donations', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('campaign_id')
          ->constrained('text_to_give_campaigns')
          ->cascadeOnDelete();

    $table->string('donor_phone', 30);    // E.164 normalised. The phone that sent the SMS.
    $table->string('donor_name', 255)->nullable();
    $table->string('donor_email', 255)->nullable();
    $table->unsignedInteger('amount_cents');
    $table->string('transaction_ref', 255)->nullable();  // payment provider reference

    $table->enum('status', ['pending', 'completed', 'failed'])->default('pending');

    $table->index('campaign_id');
    $table->timestamp('donated_at');
});
```

---

## Domain 8 — Operations & System

### 041 — `checkin_logs`

```php
// Append-only — NEVER update or delete rows
Schema::create('checkin_logs', function (Blueprint $table) {
    $table->bigIncrements('id');   // sequential int — high write volume, UUID overhead unneeded

    $table->foreignUuid('order_id')->constrained('orders')->cascadeOnDelete();
    $table->foreignUuid('event_id')->constrained('events')->cascadeOnDelete();
    $table->foreignUuid('performed_by_user_id')
          ->nullable()
          ->constrained('users')
          ->nullOnDelete();

    // How many checked in THIS scan (1 to remaining). Not cumulative.
    // SUM(quantity_checked_in) WHERE order_id = orders.checkin_count
    $table->unsignedSmallInteger('quantity_checked_in');

    $table->enum('method', ['qr_scan', 'manual_search']);

    // Admin bypassed payment gate or other block
    $table->boolean('is_override')->default(false);
    $table->text('override_reason')->nullable();  // required when is_override=true

    $table->string('device_info', 255)->nullable();  // user-agent or device label

    $table->index('order_id');
    $table->index('event_id');
    $table->timestamp('checked_in_at');  // immutable — no updated_at
});
```

---

### 042 — `audit_logs`

```php
// Append-only — NEVER update or delete rows
Schema::create('audit_logs', function (Blueprint $table) {
    $table->bigIncrements('id');   // sequential — highest write volume table in system

    $table->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete();
    $table->foreignUuid('event_id')->nullable()->constrained('events')->nullOnDelete();

    // Polymorphic morph pair — covers any model without schema changes
    // e.g. auditable_type='Order', auditable_id=<uuid>
    $table->string('auditable_type', 100)->index();
    $table->uuid('auditable_id');

    // Action label examples from PRD §25:
    // seat_reassigned | payment_recorded | ticket_type_changed
    // order_cancelled | status_changed | attendee_info_edited
    $table->string('event_name', 100);

    $table->json('old_values')->nullable();   // state before: {"seat_ref":"A12"}
    $table->json('new_values')->nullable();   // state after:  {"seat_ref":"B14"}

    $table->string('ip_address', 45)->nullable();   // 45 chars covers IPv6
    $table->string('user_agent', 500)->nullable();

    $table->index(['auditable_type', 'auditable_id']);   // record history queries
    $table->index(['event_id', 'event_name']);           // event activity feed
    $table->index('user_id');
    $table->timestamp('created_at');  // no updated_at — append only
});
```

---

### 043 — `notification_logs`

```php
Schema::create('notification_logs', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('order_id')->nullable()->constrained('orders')->nullOnDelete();
    $table->foreignUuid('template_id')
          ->nullable()
          ->constrained('email_templates')
          ->nullOnDelete();

    $table->enum('recipient_type', ['buyer', 'attendee', 'speaker', 'exhibitor']);
    $table->uuid('recipient_id');    // ID matching recipient_type record
    $table->string('recipient_email', 255);  // snapshotted — survives email edits

    $table->enum('notification_type', [
        'order_confirmation',
        'payment_reminder',
        'payment_received',
        'checkin_confirmation',
        'speaker_invite',
        'transfer_notification',
    ]);

    $table->timestamp('sent_at')->nullable();     // null until job dispatches successfully
    $table->timestamp('failed_at')->nullable();   // set on mail job failure — enables retry
    $table->string('provider_message_id', 255)->nullable();  // SES/Mailgun message ID

    $table->index('order_id');
    $table->timestamp('created_at');
});
```

---

### 044 — `stripe_webhook_events`

```php
// Idempotency table — Stripe can deliver the same webhook multiple times
Schema::create('stripe_webhook_events', function (Blueprint $table) {
    // Use Stripe's own event ID as PK — duplicate delivery = PK conflict = silently ignored
    // e.g. "evt_1OqXxxxx..."
    $table->string('id', 100)->primary();

    $table->string('type', 100)->index();     // e.g. "payment_intent.succeeded"
    $table->longText('payload');              // full raw Stripe event JSON — store for reprocessing

    $table->timestamp('processed_at')->nullable();  // null = not yet processed
    $table->timestamp('failed_at')->nullable();     // set on handler exception
    $table->text('error_message')->nullable();      // exception message for debugging

    $table->timestamp('created_at');   // no updated_at — append only
});
```

---

## Migration Run Order (Dependency-safe)

```
001 users
002 password_reset_tokens
003 event_team_members        → users
004 events                    → users
005 event_website             → events
006 badge_templates           → events
007 venue_layouts             → events, users
008 seat_categories           → events [ticket_types FK added via later migration]
009 venue_objects             → venue_layouts, seat_categories
010 venue_seats               → venue_layouts, venue_objects, seat_categories
011 ticket_types              → events
012 registration_form_fields  → events
013 registration_field_options→ registration_form_fields
014 discount_codes            → events
015 access_codes              → events, ticket_types
016 buyers                    → events
017 orders                    → events, buyers, discount_codes, access_codes, users
018 order_lines               → orders, ticket_types, venue_seats [attendees added via later migration]
019 attendees                 → orders, events
020 registration_form_responses → attendees, registration_form_fields
021 ticket_transfers          → order_lines, attendees, users
022 payments                  → orders, users
023 session_tracks            → events
024 sessions                  → events, session_tracks [sponsors FK added via later migration]
025 speakers                  → events, users
026 session_speakers          → sessions, speakers
027 session_attendee_rsvps    → sessions, attendees
028 attendee_meetings         → events, attendees
029 email_templates           → events
030 sponsor_tiers             → events
031 sponsors                  → events, sponsor_tiers
032 exhibitors                → events
033 exhibitor_staff           → exhibitors, attendees
034 exhibitor_leads           → exhibitors, attendees, exhibitor_staff
035 fundraising_campaigns     → events
036 donations                 → fundraising_campaigns, attendees, payments
037 auction_items             → fundraising_campaigns
038 auction_bids              → auction_items, attendees
039 text_to_give_campaigns    → events
040 text_to_give_donations    → text_to_give_campaigns
041 checkin_logs              → orders, events, users
042 audit_logs                → users, events
043 notification_logs         → orders, email_templates
044 stripe_webhook_events     (no FK dependencies)
```

### Circular FK Resolution

Two circular dependencies require deferred FK migrations:

**1. `seat_categories.ticket_type_id → ticket_types`**  
`seat_categories` is created at migration 008, `ticket_types` at 011.  
Create a separate migration `045_add_ticket_type_fk_to_seat_categories`:
```php
Schema::table('seat_categories', function (Blueprint $table) {
    $table->foreign('ticket_type_id')->references('id')->on('ticket_types')->nullOnDelete();
});
```

**2. `order_lines.attendee_id → attendees`**  
`order_lines` is created at migration 018, `attendees` at 019.  
Create a separate migration `046_add_attendee_fk_to_order_lines`:
```php
Schema::table('order_lines', function (Blueprint $table) {
    $table->foreign('attendee_id')->references('id')->on('attendees')->nullOnDelete();
});
```

**3. `sessions.sponsor_id → sponsors`**  
`sessions` is created at migration 024, `sponsors` at 031.  
Create a separate migration `047_add_sponsor_fk_to_sessions`:
```php
Schema::table('sessions', function (Blueprint $table) {
    $table->foreign('sponsor_id')->references('id')->on('sponsors')->nullOnDelete();
});
```

---

## Redis Keys (Not DB tables — document for backend team)

| Key pattern | TTL | Purpose |
|---|---|---|
| `seat_lock:{seat_id}:{session_token}` | 600s | Online checkout hold §15.1.1 |
| `event_slug_cache:{slug}` | 3600s | Slug → event_id lookup cache |
| `order_summary:{order_id}` | 300s | Live order summary cache for checkout |
| `checkin_search:{event_id}:{query}` | 60s | Search result cache for check-in |

---

## Scheduled Jobs (Laravel Scheduler)

```php
// Every 15 minutes — expire offline unpaid orders, release held seats
$schedule->job(ExpireUnpaidOrdersJob::class)->everyFifteenMinutes();

// Every hour — expire unaccepted ticket transfers
$schedule->job(ExpireTicketTransfersJob::class)->hourly();

// Daily — roll up analytics snapshots
$schedule->job(RollUpEventAnalyticsJob::class)->dailyAt('02:00');
```

---

## Module → Feature Gate Reference

Use this to guard routes and nav items based on `events.modules` JSON:

| Module key | Unlocks |
|---|---|
| `registration` | Ticket types, orders, checkout, check-in |
| `fundraising` | Fundraising campaigns, donations, auctions |
| `expo` | Exhibitors, exhibitor leads, expo tab |
| `regular_sessions` | Sessions (type: workshop/panel/other), agenda tab |
| `main_stage_sessions` | Sessions (type: keynote/main_stage), main stage tab |
| `networking` | Attendee meetings, networking tab |

---

## Screenshot Coverage Confirmation

| Screenshot element | Covered by |
|---|---|
| Step 1: Event Format (in_person/virtual/hybrid) | `events.event_format` |
| Step 2: Registration module card | `events.modules` JSON, `ticket_types`, `orders` |
| Step 2: Fundraising module card | `events.modules`, `fundraising_campaigns`, `donations` |
| Step 2: Expo module card | `events.modules`, `exhibitors` |
| Step 2: Regular Sessions card | `events.modules`, `sessions` (regular types) |
| Step 2: Networking card | `events.modules`, `attendee_meetings` |
| Step 2: Main Stage Sessions card | `events.modules`, `sessions` (main_stage type) |
| Step 3: Event Name field | `events.name` |
| Step 3: Event URL "20/50" counter | `events.slug` varchar(50) |
| Step 3: Event Starts date + time + AM/PM | `events.starts_at` timestamp |
| Step 3: Event Ends date + time | `events.ends_at` timestamp |
| Step 3: Timezone link "(Pakistan Time)" | `events.timezone` IANA string |
| Step 3: Location Type dropdown "Venue" | `events.location_type` enum |
| Step 3: Location text field | `events.location_name` + `location_address` |
| Step 3: Google Maps pin | `events.location_lat`, `location_lng`, `location_place_id` |
| Designer: Category dropdown "No category assigned" | `seat_categories` table, `venue_objects.seat_category_id` |
| Designer: ROW right panel (all fields) | `venue_objects` row_* columns |
| Designer: TABLE right panel (all fields) | `venue_objects` table_* columns |
| Designer: SHAPE panel (circle/square/triangle) | `venue_objects` shape_* columns |
| Designer: Canvas dimensions "90' × 90'" | `venue_layouts.canvas_width_ft/height_ft` |