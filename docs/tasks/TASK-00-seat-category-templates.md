# TASK-00 — Admin: Global Seat Category Templates

## Overview
Admins need a global palette of seat category archetypes (e.g. "VIP", "General Admission", "Balcony") with a name and colour. These are reusable across all events. Organizers later pick from these templates when setting up their own event seat categories.

## Prerequisites
- None (this is the first task)

## Acceptance Criteria
- [ ] Admin can create, edit, delete seat category templates from the admin panel
- [ ] Templates have: name, color_hex, description (optional), sort_order, is_active flag
- [ ] `seat_categories` table has a nullable `template_id` FK to `seat_category_templates`
- [ ] Inactive templates are hidden from the organizer's category picker

---

## Step 1 — Migration: `seat_category_templates`

**Create:** `database/migrations/YYYY_MM_DD_create_seat_category_templates_table.php`

```php
Schema::create('seat_category_templates', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->string('name', 150);
    $table->string('color_hex', 7)->default('#3B82F6');
    $table->string('description', 255)->nullable();
    $table->unsignedSmallInteger('sort_order')->default(0);
    $table->boolean('is_active')->default(true);
    $table->timestamps();
    $table->unique('name');
});
```

---

## Step 2 — Migration: add `template_id` to `seat_categories`

**Create:** `database/migrations/YYYY_MM_DD_add_template_id_to_seat_categories_table.php`

```php
Schema::table('seat_categories', function (Blueprint $table) {
    $table->foreignUuid('template_id')
        ->nullable()
        ->after('event_id')
        ->constrained('seat_category_templates')
        ->nullOnDelete();
});
```

---

## Step 3 — Eloquent Model

**Create:** `app/Models/SeatCategoryTemplate.php`

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SeatCategoryTemplate extends Model
{
    use HasUuids;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'name', 'color_hex', 'description', 'sort_order', 'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function seatCategories(): HasMany
    {
        return $this->hasMany(SeatCategory::class, 'template_id');
    }
}
```

**Update:** `app/Models/SeatCategory.php` — add `template_id` to `$fillable` and a `belongsTo` relation:

```php
public function template(): BelongsTo
{
    return $this->belongsTo(SeatCategoryTemplate::class, 'template_id');
}
```

---

## Step 4 — Admin Controller

**Create:** `app/Http/Controllers/Admin/SeatCategoryTemplateController.php`

Methods: `index`, `create`, `store`, `edit`, `update`, `destroy`

- `index`: paginate all templates ordered by `sort_order`, `name`
- `store` / `update`: validate `name` (unique), `color_hex` (regex `#[0-9A-Fa-f]{6}`), `sort_order` (integer ≥ 0)
- `destroy`: soft-check — if any `seat_categories` rows reference this template, set `is_active = false` instead of deleting (or abort with error)

---

## Step 5 — Form Request

**Create:** `app/Http/Requests/Admin/SeatCategoryTemplateRequest.php`

```php
'name'        => ['required', 'string', 'max:150', Rule::unique('seat_category_templates')->ignore($this->template)],
'color_hex'   => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
'description' => ['nullable', 'string', 'max:255'],
'sort_order'  => ['integer', 'min:0'],
'is_active'   => ['boolean'],
```

---

## Step 6 — Admin Routes

**File:** `routes/admin.php` — add inside the admin auth middleware group:

```php
Route::resource('seat-category-templates', Admin\SeatCategoryTemplateController::class)->except('show');
```

---

## Step 7 — Admin Views

**Create:** `resources/views/admin/seat-category-templates/index.blade.php`
- Table: name (with colour swatch), description, sort_order, is_active toggle, edit/delete actions
- "New Template" button → create form
- Inline confirmation on delete

**Create:** `resources/views/admin/seat-category-templates/create.blade.php`
**Create:** `resources/views/admin/seat-category-templates/edit.blade.php`

Form fields:
- Name (text input)
- Colour (colour picker input `type="color"` + hex text input synced)
- Description (optional textarea)
- Sort order (number)
- Active (checkbox)

Use the project's existing admin form layout and toast notification system.

---

## Files Summary

| Action | File |
|--------|------|
| Create | `database/migrations/..._create_seat_category_templates_table.php` |
| Create | `database/migrations/..._add_template_id_to_seat_categories_table.php` |
| Create | `app/Models/SeatCategoryTemplate.php` |
| Modify | `app/Models/SeatCategory.php` |
| Create | `app/Http/Controllers/Admin/SeatCategoryTemplateController.php` |
| Create | `app/Http/Requests/Admin/SeatCategoryTemplateRequest.php` |
| Modify | `routes/admin.php` |
| Create | `resources/views/admin/seat-category-templates/index.blade.php` |
| Create | `resources/views/admin/seat-category-templates/create.blade.php` |
| Create | `resources/views/admin/seat-category-templates/edit.blade.php` |
