# TASK-06 — Seat Hold API + Order / Buyer Eloquent Models

## Overview
When a buyer clicks "Proceed to Checkout" in the seat map, the selected seat UUIDs are POSTed to a hold endpoint. This endpoint atomically validates availability, creates a draft `Order` + `OrderLine` rows, marks `venue_seats` as `held_online`, and returns a checkout URL. The buyer then has 15 minutes to complete payment before the hold expires.

## Prerequisites
- TASK-05 complete (seat selection UI posts to hold endpoint)
- TASK-03 complete (`venue_seats` rows exist)
- `orders`, `order_lines`, `buyers` migrations already exist in DB

## Acceptance Criteria
- [ ] POST `/e/{slug}/seats/hold` with `seat_ids` array returns `{ checkout_url }` on success
- [ ] Returns 422 if any seat is not `available` (race condition guard)
- [ ] Returns 422 if seat count exceeds any ticket type's `max_per_order`
- [ ] `venue_seats.status` set to `held_online`, `held_until = now() + 15 min`
- [ ] Draft `Order` created with `expires_at = now() + 15 min`, unique `order_number` and `qr_code`
- [ ] One `OrderLine` per seat: `seat_id`, `ticket_type_id`, `unit_price_cents` snapshot
- [ ] Entire operation wrapped in `DB::transaction` with `lockForUpdate`
- [ ] Concurrent hold requests for the same seat: only one succeeds (other gets 422)

---

## Step 1 — Eloquent Models

### `app/Models/Order.php`

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasUuids;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'event_id', 'buyer_id', 'order_number', 'order_type',
        'status', 'payment_method', 'subtotal_cents', 'discount_cents',
        'fee_cents', 'total_cents', 'amount_paid_cents',
        'qr_code', 'checkin_count', 'expires_at', 'internal_notes',
        'cancelled_at', 'send_to_guests', 'created_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'expires_at'    => 'datetime',
            'cancelled_at'  => 'datetime',
            'send_to_guests' => 'boolean',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(Buyer::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(OrderLine::class, 'order_id');
    }
}
```

### `app/Models/OrderLine.php`

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderLine extends Model
{
    use HasUuids;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'order_id', 'ticket_type_id', 'seat_id', 'attendee_id',
        'ticket_name_snapshot', 'unit_price_cents', 'fee_cents',
        'discount_cents', 'status', 'checked_in_at', 'refunded_at',
    ];

    protected function casts(): array
    {
        return [
            'checked_in_at' => 'datetime',
            'refunded_at'   => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function ticketType(): BelongsTo
    {
        return $this->belongsTo(TicketType::class);
    }

    public function seat(): BelongsTo
    {
        return $this->belongsTo(VenueSeat::class, 'seat_id');
    }
}
```

### `app/Models/Buyer.php`

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Buyer extends Model
{
    use HasUuids;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'event_id', 'first_name', 'last_name', 'email', 'phone',
        'address_line1', 'address_line2', 'address_city',
        'address_state', 'address_zip', 'address_country',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'buyer_id');
    }
}
```

---

## Step 2 — Order Number Generator

**Create:** `app/Services/OrderService.php`

```php
namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Str;

class OrderService
{
    public function generateOrderNumber(): string
    {
        do {
            $number = strtoupper(Str::random(3)) . '-' . random_int(100000, 999999);
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }

    public function generateQrCode(): string
    {
        return (string) Str::uuid();
    }
}
```

---

## Step 3 — Form Request

**Create:** `app/Http/Requests/HoldSeatsRequest.php`

```php
'seat_ids'   => ['required', 'array', 'min:1', 'max:20'],
'seat_ids.*' => ['required', 'uuid'],
```

---

## Step 4 — CheckoutController::hold()

**Create:** `app/Http/Controllers/CheckoutController.php`

```php
public function hold(HoldSeatsRequest $request, string $slug): JsonResponse
{
    $event = Event::where('slug', $slug)
        ->where('status', 'published')
        ->firstOrFail();

    $seatIds = $request->validated('seat_ids');

    return DB::transaction(function () use ($event, $seatIds): JsonResponse {

        // 1. Lock and load seats
        $seats = VenueSeat::whereIn('id', $seatIds)
            ->where('venue_layout_id', $event->venueLayout->id)
            ->lockForUpdate()
            ->get();

        // 2. All must exist for this event
        if ($seats->count() !== count($seatIds)) {
            abort(422, 'One or more seats not found for this event.');
        }

        // 3. All must be available
        $unavailable = $seats->where('status', '!=', 'available');
        if ($unavailable->isNotEmpty()) {
            return response()->json([
                'message'          => 'Some seats are no longer available.',
                'unavailable_refs' => $unavailable->pluck('seat_ref'),
            ], 422);
        }

        // 4. Check max_per_order per ticket type
        $countsByType = [];
        foreach ($seats as $seat) {
            $ttId = $seat->seatCategory?->ticket_type_id;
            if ($ttId) {
                $countsByType[$ttId] = ($countsByType[$ttId] ?? 0) + 1;
            }
        }
        foreach ($countsByType as $ttId => $count) {
            $tt = TicketType::find($ttId);
            if ($tt?->max_per_order && $count > $tt->max_per_order) {
                abort(422, "You can select a maximum of {$tt->max_per_order} seats of type \"{$tt->name}\".");
            }
        }

        // 5. Compute totals
        $subtotalCents = $seats->sum(fn ($s) => $s->seatCategory?->ticketType?->price_cents ?? 0);
        $expiresAt     = now()->addMinutes(15);

        // 6. Create order
        $order = Order::create([
            'event_id'       => $event->id,
            'order_number'   => $this->orderService->generateOrderNumber(),
            'order_type'     => 'online',
            'status'         => 'draft',
            'subtotal_cents' => $subtotalCents,
            'total_cents'    => $subtotalCents,  // fees/discounts added at checkout
            'qr_code'        => $this->orderService->generateQrCode(),
            'expires_at'     => $expiresAt,
        ]);

        // 7. Create order lines + mark seats held
        foreach ($seats as $seat) {
            $tt = $seat->seatCategory?->ticketType;
            OrderLine::create([
                'order_id'              => $order->id,
                'ticket_type_id'        => $tt?->id ?? '',
                'seat_id'               => $seat->id,
                'ticket_name_snapshot'  => $tt?->name ?? 'Seat',
                'unit_price_cents'      => $tt?->price_cents ?? 0,
                'status'                => 'active',
            ]);

            $seat->update([
                'status'     => 'held_online',
                'held_until' => $expiresAt,
            ]);
        }

        return response()->json([
            'ok'           => true,
            'checkout_url' => route('checkout.show', $order->id),
        ]);
    });
}
```

---

## Step 5 — Routes

**Modify:** `routes/web.php` — add public routes (no auth required):

```php
Route::post('/e/{slug}/seats/hold', [CheckoutController::class, 'hold'])
    ->name('checkout.hold');

Route::get('/checkout/{order}', [CheckoutController::class, 'show'])
    ->name('checkout.show');

Route::post('/checkout/{order}/complete', [CheckoutController::class, 'complete'])
    ->name('checkout.complete');

Route::get('/checkout/{order}/confirmation', [CheckoutController::class, 'confirmation'])
    ->name('checkout.confirmation');
```

---

## Step 6 — Race Condition Handling in Frontend

**Modify:** `resources/js/public/seat-map-viewer.js`

When hold API returns 422 with `unavailable_refs`, refresh the seat statuses by re-fetching the data URL and re-rendering the overlay (without full page reload). Mark the unavailable seats as `sold` in the UI and deselect them.

```js
if (res.status === 422 && data.unavailable_refs?.length) {
    showToast('Some seats were just taken. Please reselect.', 'error');
    // Re-fetch payload and re-render
    await refreshSeatStatuses();
    return;
}
```

---

## Files Summary

| Action | File |
|--------|------|
| Create | `app/Models/Order.php` |
| Create | `app/Models/OrderLine.php` |
| Create | `app/Models/Buyer.php` |
| Create | `app/Services/OrderService.php` |
| Create | `app/Http/Requests/HoldSeatsRequest.php` |
| Create | `app/Http/Controllers/CheckoutController.php` |
| Modify | `routes/web.php` |
| Modify | `resources/js/public/seat-map-viewer.js` |
