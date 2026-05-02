# Laravel Security Audit — Seating Event Platform

> **Audited:** 2026-04-28
> **Auditor:** Senior Laravel Security Auditor (AI-assisted penetration analysis)
> **Codebase:** `/Users/daniyal/Documents/Seating-Event-Platform`
> **Overall Security Score: 4.5 / 10**

---

## Table of Contents

1. [Critical Vulnerabilities](#-critical-vulnerabilities)
2. [Medium Risks](#-medium-risks)
3. [Low Risks](#-low-risks)
4. [Secure Areas](#-secure-areas)
5. [Recommended Fixes](#-recommended-fixes-priority-order)
6. [Security Checklist for Production](#-security-checklist-for-production)
7. [Overall Security Score](#-overall-security-score)

---

## 🔴 Critical Vulnerabilities

---

### C1 — Live Credentials in `.env` (Committed to Repo)

| Field | Detail |
|-------|--------|
| **Location** | `.env` lines 54, 68–75 |
| **Severity** | Critical |

**What is exposed:**
```
MAIL_PASSWORD=Alpha@13570           ← real SMTP password
STRIPE_SECRET=sk_test_51TPlnIFx...  ← Stripe secret key (test, but real)
STRIPE_CONNECT_CLIENT_ID=ca_UOYvd...
SQUARE_APP_SECRET=sandbox-sq0csb-Pq...
DB_PASSWORD=                         ← root DB with NO password
```

**Attack Scenario:**
An attacker who reads this file (via a leaked repo, misconfigured backup, or path traversal) can:
- Send emails impersonating your domain
- List/modify Stripe charges and refunds
- Access the database as root with no credentials

**Fix:**
```bash
# IMMEDIATELY rotate all of these credentials
# Verify .env is in .gitignore
echo ".env" >> .gitignore

# Move secrets to a secrets manager (AWS Secrets Manager, Laravel Vault, etc.)
# Never commit .env with real values
```

---

### C2 — `APP_DEBUG=true` in Production

| Field | Detail |
|-------|--------|
| **Location** | `.env` line 4, `CheckoutController.php` line 733 |
| **Severity** | Critical |

**Vulnerable Code:**
```php
// CheckoutController.php line 733
// Deliberately leaks Stripe error details when debug is on
$message = config('app.debug') ? $e->getMessage() : 'Payment failed. Please try again.';
```

**Attack Scenario:**
Stack traces, file paths, environment variables, and full exception messages are rendered to any visitor.
This leaks framework version, DB schema hints, file structure, and Stripe error internals.

**Fix:**
```ini
# .env
APP_DEBUG=false
APP_ENV=production
```

---

### C3 — Broken `RoleMiddleware` — Role Parameter Is Never Checked

| Field | Detail |
|-------|--------|
| **Location** | `app/Http/Middleware/RoleMiddleware.php` lines 15–22 |
| **Severity** | Critical |

**Vulnerable Code:**
```php
public function handle(Request $request, Closure $next, string ...$roles): Response
{
    if (! Auth::user()) {
        abort(403);
    }
    return $next($request);  // ← $roles is NEVER checked
}
```

**Attack Scenario:**
Any route protected with `middleware('role:admin')` or `middleware('role:owner')` only checks that the user is logged in.
A regular user can access admin-only routes simply by being authenticated.

**Fix:**
```php
public function handle(Request $request, Closure $next, string ...$roles): Response
{
    $user = Auth::user();

    if (! $user) {
        abort(403);
    }

    if (! empty($roles) && ! in_array($user->role, $roles, true)) {
        abort(403);
    }

    return $next($request);
}
```

---

### C4 — No Rate Limiting on Login Route (Brute Force)

| Field | Detail |
|-------|--------|
| **Location** | `routes/auth.php` lines 22–23 |
| **Severity** | Critical |

**Vulnerable Code:**
```php
Route::post('login', [AuthenticatedSessionController::class, 'store']);
// ← no throttle middleware at the route level
```

> **Note:** Laravel Breeze's `AuthenticatedSessionController` calls `EnsureIsNotRateLimited` internally (5 attempts/min per IP+email), but this is easily bypassed with rotating proxies and provides no lockout notification.

**Attack Payload:**
```bash
# Credential stuffing from rotating IPs
for i in {1..1000}; do
  curl -X POST https://yourdomain.com/login \
    -d "email=victim@example.com&password=Password$i" \
    -H "X-Forwarded-For: 1.2.3.$i"
done
```

**Fix:**
```php
// routes/auth.php
Route::post('login', [AuthenticatedSessionController::class, 'store'])
    ->middleware('throttle:5,1');

Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
    ->name('password.email')
    ->middleware('throttle:3,1');
```

---

### C5 — IDOR on Entire Checkout Flow (No Ownership Verification)

| Field | Detail |
|-------|--------|
| **Location** | `routes/web.php` lines 90–96 |
| **Severity** | Critical |

**Vulnerable Routes:**
```php
Route::get('/checkout/{order}', [CheckoutController::class, 'show']);
Route::post('/checkout/{order}/attendees', [CheckoutController::class, 'storeAttendees']);
Route::post('/checkout/{order}/discount', [CheckoutController::class, 'applyDiscount']);
Route::post('/checkout/{order}/complete', [CheckoutController::class, 'complete']);
Route::get('/checkout/{order}/confirmation', [CheckoutController::class, 'confirmation']);
// ← All unauthenticated. Only a UUID is required.
```

The code comment on line 88 acknowledges this design:
> *"Order UUID acts as an opaque capability token (magic link)"*

**Attack Scenarios:**
1. UUID is returned in the `hold` response JSON. If it appears in browser history, logs, or referrer headers — anyone who sees it can view or complete the order
2. `GET /checkout/{order}/confirmation` leaks buyer full name, email, seat assignments, and payment status to anyone with the UUID
3. Attacker can scan completed orders and harvest PII (name, email, phone, address)

**Fix — bind order to session:**
```php
// When creating order in hold(), store token in session:
session(['order_token_' . $order->id => true]);

// In CheckoutController::show(), verify session ownership:
public function show(Order $order): View|RedirectResponse
{
    if (! session()->has('order_token_' . $order->id)) {
        abort(403);
    }
    // ... rest of method
}
```

---

### C6 — `saveTestToken` Dev Endpoint Live in Production

| Field | Detail |
|-------|--------|
| **Location** | `routes/web.php` line 116, `SquareController.php` lines 110–128 |
| **Severity** | Critical |

**Vulnerable Code:**
```php
// routes/web.php — inside auth middleware only, no environment guard
Route::post('/square/save-token', [SquareController::class, 'saveTestToken']);
```

```php
// SquareController.php — no check that this is dev-only
public function saveTestToken(Request $request): JsonResponse
{
    $validated = $request->validate([
        'access_token' => ['required', 'string'],  // ← any string accepted, no format check
        'merchant_id'  => ['required', 'string', 'max:191'],
    ]);

    $user->forceFill([
        'square_access_token' => $validated['access_token'],
        'square_merchant_id'  => $validated['merchant_id'],
    ])->save();
}
```

**Risk:** Any authenticated user can overwrite their Square payment credentials with arbitrary values. If triggered on a shared account or via CSRF, it corrupts payment processing.

**Fix:**
```php
public function saveTestToken(Request $request): JsonResponse
{
    abort_unless(app()->isLocal(), 404); // Completely remove this endpoint in production
    // ...
}
```

---

## 🟠 Medium Risks

---

### M1 — Session Cookie Not Enforced as HTTPS-Only

| Field | Detail |
|-------|--------|
| **Location** | `config/session.php` line 172, `.env` lines 30–33 |
| **Severity** | Medium |

**Vulnerable Config:**
```php
// config/session.php
'secure' => env('SESSION_SECURE_COOKIE'),  // ← not set in .env → evaluates to null/false
```

```ini
# .env
SESSION_DRIVER=file       # unencrypted files on disk
SESSION_ENCRYPT=false
```

**Risk:** Session cookie can be sent over plain HTTP. If a user ever hits your site without HTTPS, the session cookie is transmitted in cleartext and can be stolen via network sniffing (MITM attack).

**Fix:**
```ini
# .env
SESSION_SECURE_COOKIE=true
SESSION_ENCRYPT=true
SESSION_DRIVER=database   # or redis — more secure than file
```

---

### M2 — Impersonation Has No Audit Trail

| Field | Detail |
|-------|--------|
| **Location** | `ImpersonationController.php`, `routes/admin.php` lines 31–33 |
| **Severity** | Medium |

**Vulnerable Code:**
```php
// routes/admin.php
Route::post('users/{user}/impersonate', [UserController::class, 'impersonate'])
    ->middleware('throttle:30,1');  // ← throttle yes, but zero audit logging

// ImpersonationController::leave()
Auth::guard('web')->logout();
$request->session()->forget(['impersonating_admin_id', 'impersonating_user_id']);
// ← no log entry, no timestamp, no record of what was done while impersonating
```

**Risk:** An admin can impersonate any user, perform actions as them, and leave no trace. This is a compliance issue (GDPR, SOC2) and an insider threat vector.

**Fix:**
```php
// In UserController::impersonate()
Log::channel('audit')->info('Admin impersonation started', [
    'admin_id'       => Auth::guard('admin')->id(),
    'target_user_id' => $user->id,
    'ip'             => request()->ip(),
    'user_agent'     => request()->userAgent(),
    'at'             => now()->toIso8601String(),
]);

// In ImpersonationController::leave()
Log::channel('audit')->info('Admin impersonation ended', [
    'admin_id' => $request->session()->get('impersonating_admin_id'),
    'user_id'  => $request->session()->get('impersonating_user_id'),
    'at'       => now()->toIso8601String(),
]);
```

---

### M3 — Square OAuth Credentials in User `$fillable`

| Field | Detail |
|-------|--------|
| **Location** | `app/Models/User.php` lines 22–33 |
| **Severity** | Medium |

**Vulnerable Code:**
```php
protected $fillable = [
    'first_name',
    'last_name',
    'email',
    'email_verified_at',
    'password',
    'timezone',
    'square_access_token',   // ← payment token in $fillable
    'square_refresh_token',  // ← payment token in $fillable
    'square_merchant_id',
    'square_location_id',
];
```

**Attack Scenario:**
If any controller calls `$user->fill($request->all())` or `$user->update($request->all())`, an attacker can inject `square_access_token` via a crafted form payload and silently overwrite payment credentials.

**Fix:**
```php
protected $fillable = [
    'first_name',
    'last_name',
    'email',
    'email_verified_at',
    'password',
    'timezone',
    // Remove all square_* tokens — only set them via explicit forceFill() in OAuth controller
];
```

---

### M4 — No Security Headers (CSP, X-Frame-Options, etc.)

| Field | Detail |
|-------|--------|
| **Location** | `bootstrap/app.php`, no security header middleware found |
| **Severity** | Medium |

No `Content-Security-Policy`, `X-Frame-Options`, `X-Content-Type-Options`, or `Referrer-Policy` headers are set anywhere in the middleware stack.

**Attack Scenarios:**
- **Clickjacking:** Embed your checkout page in a hidden iframe, trick users into clicking
- **XSS amplification:** Without CSP, injected scripts execute freely
- **UUID leakage:** Without `Referrer-Policy`, order UUIDs in URLs are leaked to third-party analytics scripts

**Fix — create and register a SecurityHeaders middleware:**
```php
// app/Http/Middleware/SecurityHeaders.php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->set(
            'Content-Security-Policy',
            "default-src 'self'; script-src 'self' https://js.stripe.com; frame-src https://js.stripe.com;"
        );
        return $response;
    }
}
```

```php
// bootstrap/app.php — register globally
->withMiddleware(function (Middleware $middleware) {
    $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
})
```

---

### M5 — `env()` Called Directly in Controllers and Routes

| Field | Detail |
|-------|--------|
| **Location** | `CheckoutController.php` line 419, `routes/web.php` line 66 |
| **Severity** | Medium |

**Vulnerable Code:**
```php
// CheckoutController.php line 419
$publicBaseDomain = env('EVENT_PUBLIC_BASE_DOMAIN');

// routes/web.php line 66
$publicBaseDomain = env('EVENT_PUBLIC_BASE_DOMAIN');
```

**Risk:** `env()` returns `null` when config is cached (`php artisan config:cache`), which is required for production performance. This silently breaks subdomain routing after deployment.

**Fix:**
```php
// config/seating.php — add:
'event_public_base_domain' => env('EVENT_PUBLIC_BASE_DOMAIN'),

// In controllers and routes — use:
$publicBaseDomain = config('seating.event_public_base_domain');
```

---

## 🟡 Low Risks

---

### L1 — Session Cookie Name Reveals Application Type

| Field | Detail |
|-------|--------|
| **Location** | `config/session.php` lines 130–133 |
| **Severity** | Low |

```php
'cookie' => Str::slug(env('APP_NAME', 'laravel')) . '-session'
// Result: "event-session" — reveals your application category to attackers
```

**Fix:**
```php
'cookie' => env('SESSION_COOKIE', 'sess_' . substr(md5(env('APP_KEY', '')), 0, 8)),
```

---

### L2 — Password Reset Route Has No Throttle

| Field | Detail |
|-------|--------|
| **Location** | `routes/auth.php` lines 28–29 |
| **Severity** | Low |

```php
Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
    ->name('password.email');
// ← no throttle middleware
```

An attacker can spam password reset emails to any address, causing inbox flooding and email reputation damage.

**Fix:**
```php
Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
    ->name('password.email')
    ->middleware('throttle:3,1');
```

---

### L3 — Checkout Confirmation Exposes PII Without Authentication

| Field | Detail |
|-------|--------|
| **Location** | `CheckoutController.php` lines 1036–1057 |
| **Severity** | Low |

`GET /checkout/{order}/confirmation` reveals to anyone with the UUID:
- Buyer full name, email, phone number
- Address line 1 and city
- Seat assignments
- Payment method and payment status

No authentication required. UUID is the only gate.

**Fix:** Bind the confirmation page to a session token created at order completion time (same fix as C5).

---

### L4 — File Uploads Have No Explicit MIME Extension Whitelist

| Field | Detail |
|-------|--------|
| **Location** | `EventManagementController.php` lines 445–447, 465–468 |
| **Severity** | Low |

```php
$request->validate([
    'banner' => ['required', 'file', 'image', 'max:5120'],
    // ← no explicit mimes: rule
]);
```

The `image` rule uses PHP's `getimagesize()` (reads magic bytes), which is reasonably safe. However, no explicit extension whitelist is enforced.

**Fix:**
```php
$request->validate([
    'banner'    => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120'],
    'images.*'  => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120'],
]);
```

---

## ✅ Secure Areas

| Area | Status | Notes |
|------|--------|-------|
| SQL Injection | ✅ Safe | Eloquent ORM throughout, no raw queries with user input |
| CSRF Protection | ✅ Active | Laravel's `VerifyCsrfToken` middleware on all web routes |
| Payment Intent ID Validation | ✅ Safe | `regex:/^pi_[a-zA-Z0-9]+$/` prevents injection |
| Team Invitations | ✅ Safe | `signed` middleware on URLs — tamper-proof |
| Organizer Authorization | ✅ Good | `AuthorizesOrganizerEvent` trait delegates to proper Laravel Gates/Policies |
| Password Storage | ✅ Safe | `bcrypt` with 12 rounds (`BCRYPT_ROUNDS=12`) |
| Order ID Format | ✅ Good | UUIDs (not sequential integers) — no trivial enumeration |
| Token Serialization | ✅ Safe | Square/Stripe tokens in `$hidden` on User model — excluded from JSON |
| Access Code Throttling | ✅ Active | `throttle:30,1` on access code routes |
| Team Invitation Setup | ✅ Active | `throttle:20,1` + `signed` middleware |
| Square OAuth State Param | ✅ Safe | Random 40-char state stored in session before redirect |

---

## 🛠 Recommended Fixes (Priority Order)

```bash
# ── IMMEDIATE (do before anything else) ─────────────────────────────────────

# 1. Rotate ALL credentials in .env
#    - New Stripe keys from Stripe Dashboard
#    - New Square keys from Square Developer Console
#    - New SMTP password from your mail provider
#    - Set a strong DB password, never use root in production

# 2. Disable debug mode
APP_DEBUG=false
APP_ENV=production

# ── HIGH (within 24 hours) ──────────────────────────────────────────────────

# 3. Fix RoleMiddleware to actually check roles
#    See C3 fix above

# 4. Add login throttle at route level
#    routes/auth.php → add ->middleware('throttle:5,1') to POST /login

# 5. Remove or environment-gate the saveTestToken endpoint
abort_unless(app()->isLocal(), 404);

# ── MEDIUM (within this sprint) ─────────────────────────────────────────────

# 6. Secure session configuration
SESSION_SECURE_COOKIE=true
SESSION_ENCRYPT=true
SESSION_DRIVER=database

# 7. Add SecurityHeaders middleware (see M4 fix above)

# 8. Remove square_* fields from User $fillable

# 9. Replace all env() calls in controllers and routes with config()

# 10. Add mimes: rule to all file upload validators

# ── LOW (next sprint) ───────────────────────────────────────────────────────

# 11. Add audit logging to impersonation start/end
# 12. Add throttle to forgot-password route
# 13. Bind checkout UUID to session to mitigate IDOR
# 14. Rename session cookie to an opaque value
```

---

## 🔐 Security Checklist for Production

- [ ] `.env` is in `.gitignore` and never committed
- [ ] All credentials rotated (Stripe, Square, SMTP, DB)
- [ ] `APP_DEBUG=false` and `APP_ENV=production`
- [ ] `SESSION_SECURE_COOKIE=true`
- [ ] `SESSION_ENCRYPT=true`
- [ ] Session driver is `database` or `redis` (not `file`)
- [ ] HTTPS enforced (HTTP redirects to HTTPS at web server level)
- [ ] Security headers middleware registered globally (CSP, X-Frame-Options, etc.)
- [ ] Login route has explicit `throttle:5,1` middleware
- [ ] Forgot-password route has `throttle:3,1` middleware
- [ ] `RoleMiddleware` validates the role parameter, not just authentication
- [ ] `saveTestToken` endpoint removed or gated to local environment only
- [ ] Impersonation start and end writes to an audit log
- [ ] Checkout UUID bound to session to prevent IDOR
- [ ] `square_*` fields removed from User `$fillable`
- [ ] All `env()` calls in runtime code moved to `config/` files
- [ ] DB not running as `root` with an empty password
- [ ] `php artisan config:cache` runs cleanly (confirms no stray `env()` calls)
- [ ] File upload validators include explicit `mimes:` rule
- [ ] `Referrer-Policy` header prevents UUID leakage to analytics

---

## 🧠 Overall Security Score

**Score: 4.5 / 10**

| Category | Score | Notes |
|----------|-------|-------|
| Authentication | 5/10 | Login works, but no explicit brute force protection at route level |
| Authorization | 6/10 | Gates/Policies used well on organizer side; `RoleMiddleware` is broken |
| Secrets Management | 1/10 | Credentials in repo, no secrets vault |
| Session Security | 4/10 | No HTTPS-only cookie enforced, session not encrypted |
| Input Validation | 7/10 | Mostly solid, minor file upload gap |
| IDOR / Access Control | 3/10 | Entire checkout flow is publicly accessible by UUID |
| Headers / Transport | 2/10 | No security headers at all |
| Audit / Logging | 3/10 | Impersonation is completely unlogged |

> **Top Priority:** C1 (credentials in repo) and C3 (broken RoleMiddleware) must be fixed before this application handles real users or payments.
