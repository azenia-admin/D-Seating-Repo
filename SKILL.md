# Laravel Admin Panel Development Skill

> **For Cursor AI** — Follow these rules strictly for every implementation.

## Stack

- **Backend:** Laravel 12, PHP 8.3+
- **Frontend:** Blade, Alpine.js, Vanilla JavaScript, jQuery (AJAX)
- **Styling:** Bootstrap 5, Custom CSS Variables
- **Database:** MySQL

---

## 🎨 UI / Design Rules

- Use a professional, clean, and minimal design system
- **No random AI-generated colors** — use a consistent color palette (neutral + 1 primary max)
- Maintain consistency across all pages:
  - Spacing (padding/margin)
  - Typography (font sizes, weights)
  - Button styles
  - Form inputs
- Use shared layout and reusable Blade components for: buttons, inputs, cards, alerts
- Admin layout structure: **Sidebar (left) + Content (right)**
- UI must look production-grade, not default browser styles

---

## 🧪 Validation Rules

### 1. Synchronized Logic
- Frontend and backend validations must have **same rules** and **same messages**
- Use Laravel Form Request for backend
- Mirror exact rules in JavaScript/Alpine.js for frontend

### 2. Error Display
- Show errors **below the respective input field only**
- No generic/global error messages unless absolutely necessary

### 3. Real-time Behavior
- On input change: if field becomes valid → **remove its error immediately**
- This applies to both frontend validation errors AND backend-returned errors

### 4. Form Submission (AJAX)
**On Submit:**
- Disable submit button
- Show "Processing..." or loader

**On Success:**
- Re-enable button
- Proceed (redirect or show success message)

**On Validation Error (422):**
- Show errors under respective fields
- Re-enable button
- Restore original button text

---

## ⚙️ Code Quality Rules

- **No inline CSS** — use classes and CSS files
- **No inline JS** — no `onclick` handlers, use Alpine.js directives or event listeners
- Use reusable Blade components/partials
- Keep code clean, modular, and consistent
- Alpine.js for reactive UI states (loading, errors, visibility)
- jQuery for AJAX calls when needed

---

## 📁 File Structure

```
app/
├── Http/
│   ├── Controllers/Admin/
│   └── Requests/

resources/
├── views/
│   ├── layouts/
│   │   └── admin.blade.php
│   ├── components/
│   │   ├── btn.blade.php
│   │   ├── alert.blade.php
│   │   ├── card.blade.php
│   │   └── form/
│   │       ├── input.blade.php
│   │       └── select.blade.php
│   └── admin/
│       └── [module]/
│           ├── index.blade.php
│           ├── create.blade.php
│           └── edit.blade.php
├── css/
│   └── admin.css
└── js/
    ├── validation-rules.js
    └── form-handler.js
```

---

## 🚫 Strict Restrictions

| ❌ Never | ✅ Always |
|----------|-----------|
| Inline CSS (`style="..."`) | CSS classes |
| Inline JS (`onclick="..."`) | Alpine.js or event listeners |
| Random/hardcoded colors | Defined CSS variables |
| Global error messages | Field-level errors below inputs |
| Submit button without loading state | Disable + show "Processing..." |
| Inconsistent UI across pages | Reusable Blade components |
| Default browser styles | Production-grade design |
| Frontend-only validation | Synced frontend + backend validation |
| Mismatched error messages | Identical messages both sides |

---

## ✅ Pre-Implementation Checklist

| # | Verify Before Completing |
|---|--------------------------|
| 1 | No inline CSS or JS |
| 2 | Using Blade components |
| 3 | Frontend validation matches backend exactly |
| 4 | Error messages are identical on both sides |
| 5 | Errors display below respective fields |
| 6 | Errors clear on valid input change |
| 7 | Submit button shows loading state |
| 8 | Button re-enables after AJAX completes |
| 9 | Admin layout: sidebar + content |
| 10 | UI is consistent and production-grade |

---

## 🎯 Goal

Every page and form must:
- Look professional and consistent
- Have smooth UX with loading states
- Have synchronized validation behavior (frontend ↔ backend)
- Feel like a real production admin panel

---

## Version

- **Skill:** 2.1.0
- **Stack:** Laravel 12, Alpine.js, jQuery, Bootstrap 5
- **PHP:** 8.3+

---

## ✅ Implemented Backend Functionalities (Main)

- **Admin authentication**
  - Admin login + logout
  - Admin-protected route group (`auth:admin`) and guest-only login routes (`guest:admin`)

- **Admin dashboard**
  - Dashboard route + controller action for admin landing page

- **Ticket Types module (CRUD)**
  - TicketType model
  - Resource controller CRUD (index/create/store/edit/update/destroy)
  - Form Request validation (`TicketTypeRequest`)
  - Admin resource routes under `routes/admin.php`
  - Admin UI screens (index/create/edit) with pagination + basic search/filters

- **Seat Categories module (CRUD)**
  - SeatCategory model
  - Resource controller CRUD (index/create/store/edit/update/destroy)
  - Form Request validation (`SeatCategoryRequest`)
  - Admin resource routes under `routes/admin.php`
  - Admin UI screens (index/create/edit) with pagination + basic search/filters

- **Venue Objects module (CRUD)**
  - VenueObject model
  - Resource controller CRUD (index/create/store/edit/update/destroy)
  - Form Request validation (`VenueObjectRequest`)
  - Admin resource routes under `routes/admin.php`
  - Admin UI screens (index/create/edit) with pagination + basic search/filters

- **Admin SaaS UI/UX upgrades (Ticket Types / Seat Categories / Venue Objects)**
  - Modern SaaS-style listing pages with improved filters, tables, badges, and action buttons
  - Modern SaaS-style create forms with consistent spacing, section grouping, and input styles

- **Organizer sidebar: Settings module (sub-tabs + pages)**
  - Added Settings grouped sidebar section with sub-tabs: Manage Team, General Settings, Payment Processing, Billing, Widgets, Integrations
  - New controller: `Organizer\EventSettingsController`
  - New routes under organizer event context: `organizer.events.settings.*`
  - New Blade views under `resources/views/organizer/events/settings/*` (UI-only pages matching screenshots)

- **Organizer UI: Premium SaaS theme upgrade (CSS-only)**
  - Implemented premium dark/glass design system for organizer area using `app.css` only (no HTML structure changes)
  - Improved cards, sidebar glass, header floating effect, buttons, tables, inputs, scrollbars, and micro-interactions
  - Added background depth glows and improved typography hierarchy for organizer pages

- **Global toast/flash notifications (Admin + Organizer + Guest)**
  - Unified login/logout success/error flash messages via a single reusable toast stack component (`x-admin.toast-stack`)
  - Fixed toast visibility (not hidden behind header) using fixed positioning with safe top spacing + `z-index: 9999`
  - Added premium toast UI with variants (success/error/warning), slide+fade animation, close (X) button, and auto-hide
  - Ensured all layouts pass `toast_success`, `toast_error`, and `toast_warning` via `data-admin-toast-*` attributes
