# Netcall Logger Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build a Laravel 12 + Vue 3 (Inertia) web app that replaces the DX3ARS Google Sheets netcall logger — approved club members run live netcall sessions from a split-screen console (search form left, live log right), with a shared callsign database, admin approval flow, editable session archives, CSV export, and print view.

**Architecture:** Laravel 12 backend with Breeze (Vue stack) scaffolding; all pages are Inertia-rendered Vue components. The live console calls JSON endpoints (`/api/stations/search`, `/api/sessions/{id}/checkins`); the session log refreshes via Inertia polling every 5s while live. Data lives in 5 tables: `users` (with role/status), `database_entries`, `sessions`, `checkins`, `netcall_logs` (master history, snapshot-per-checkin).

**Tech Stack:** PHP 8.4, Laravel 12, Breeze (Vue), Inertia.js, Vue 3, Pinia, Tailwind CSS 4, Vite, Pest, SQLite (dev; MySQL config documented), Axios, **shadcn-vue** (component library + design tokens).

**Spec:** `docs/superpowers/specs/2026-08-10-netcall-logger-design.md`

**Dev DB note:** SQLite is used for local dev (zero config — MariaDB root password unknown). All code is Eloquent/DB-agnostic; switching to MySQL later is a `.env` change only.

**Design system:** shadcn-vue components + DX3ARS brand tokens (`brand`/`signal`/`danger`/`online`/`ink`/`surface`/`canvas`) defined in `resources/css/app.css`; Inter + Space Grotesk; logo at `public/images/dx3ars-logo.png`. See spec §Design System.

---

### Task 1: Scaffold Laravel 12 + Breeze (Vue) in project root

**Files:**
- Create: everything under `/Users/jdbernardo/Sites/netlogger/` (scaffold moved from `/tmp/netlogger-scaffold`)

- [ ] **Step 1: Scaffold into temp dir**

```bash
composer create-project laravel/laravel:^12.0 /tmp/netlogger-scaffold --no-interaction
```

Expected: composer downloads Laravel 12 into `/tmp/netlogger-scaffold`.

- [ ] **Step 2: Move scaffold into project root (skip existing dirs)**

```bash
cd /tmp/netlogger-scaffold
rsync -a --exclude '.git' ./ /Users/jdbernardo/Sites/netlogger/
cd /Users/jdbernardo/Sites/netlogger
composer install --no-interaction
```

Expected: Laravel files land next to `docs/`, `.opencode/`; composer install completes. (rsync may overwrite `.gitignore` with Laravel's — re-add ours in Step 5.)

- [ ] **Step 3: Configure SQLite dev database**

```bash
touch /Users/jdbernardo/Sites/netlogger/database/database.sqlite
```

Then edit `/Users/jdbernardo/Sites/netlogger/.env`:

```env
APP_NAME="Netcall Logger"
APP_URL=http://localhost:8000
DB_CONNECTION=sqlite
DB_DATABASE=/Users/jdbernardo/Sites/netlogger/database/database.sqlite

# --- Uncomment to use MySQL instead ---
# DB_CONNECTION=mysql
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=netlogger
# DB_USERNAME=root
# DB_PASSWORD=your-password
```

Also edit `/Users/jdbernardo/Sites/netlogger/.env.example` with the same DB_CONNECTION/DB_DATABASE values so future setups work.

- [ ] **Step 4: Install Breeze (Vue) + Pest**

```bash
cd /Users/jdbernardo/Sites/netlogger
composer require laravel/breeze --dev --no-interaction
php artisan breeze:install vue --pest
npm install
```

Expected: `resources/js/app.js`, `resources/views/app.blade.php`, Inertia/Vue/Tailwind scaffolding created; Pest installed (Breeze installs `laravel/pest` and Pest presets when `--pest` is passed).

- [ ] **Step 5: Initialize shadcn-vue + install components + fonts**

```bash
cd /Users/jdbernardo/Sites/netlogger
npx shadcn-vue@latest init --base-color neutral --yes
npx shadcn-vue@latest add button input label select dialog table badge checkbox card dropdown-menu separator --yes
npm install @fontsource-variable/inter @fontsource/space-grotesk
```

Expected: `components.json` created, `lib/utils.ts` (or `.js`) created, `components/ui/*.vue` generated, `resources/css/app.css` gains shadcn CSS variables (`@theme inline` + `:root` vars). Answer any prompts with defaults (base color: neutral; CSS variables: yes). Font packages install.

- [ ] **Step 6: Brand tokens, fonts, logo, and Breeze restyle**

Copy the logo into the app:

```bash
mkdir -p public/images && cp ~/Downloads/dx3ars.png public/images/dx3ars-logo.png
```

Replace the contents of `resources/css/app.css`:

```css
@import 'tailwindcss';
@import '@fontsource-variable/inter';
@import '@fontsource/space-grotesk/400.css';
@import '@fontsource/space-grotesk/500.css';
@import '@fontsource/space-grotesk/600.css';
@import '@fontsource/space-grotesk/700.css';

@theme {
    --font-sans: 'Inter Variable', ui-sans-serif, system-ui, sans-serif;
    --font-display: 'Space Grotesk', ui-sans-serif, system-ui, sans-serif;

    /* DX3ARS brand tokens (from logo, OKLCH) */
    --color-brand: oklch(0.3768 0.2429 266.17);      /* #1012BF Brand Blue  */
    --color-signal: oklch(0.8235 0.1700 79.32);      /* #FFB607 Signal Gold */
    --color-danger: oklch(0.5868 0.2404 29.20);      /* #E90101 Signal Red  */
    --color-online: oklch(0.6924 0.2146 142.75);     /* #2CBB2B Online Green */
    --color-ink: oklch(0.2101 0.0318 264.66);        /* #111827 Ink         */
    --color-surface: oklch(1 0 0);                   /* #FFFFFF Surface     */
    --color-canvas: oklch(0.9759 0.0029 264.54);     /* #F6F7F9 Background  */
}

@theme inline {
    /* Map shadcn tokens to brand (overrides shadcn's default values) */
    --color-primary: var(--color-brand);
    --color-ring: var(--color-brand);
    --color-destructive: var(--color-danger);
    --color-success: var(--color-online);
}

@layer base {
    body {
        @apply bg-canvas text-ink antialiased;
    }
}
```

Restyle Breeze's shared components so auth pages match the brand (keep their component APIs — only class strings change):

- `resources/js/Components/PrimaryButton.vue`: replace `bg-indigo-600` with `bg-brand`, `hover:bg-indigo-500` with `hover:bg-brand/90`, `focus:ring-indigo-500` with `focus:ring-brand`, `active:bg-indigo-700` with `active:bg-brand/80`
- `resources/js/Components/DangerButton.vue`: replace `bg-red-600` with `bg-danger`, `hover:bg-red-500` with `hover:bg-danger/90`, `focus:ring-red-500` with `focus:ring-danger`
- `resources/js/Components/TextInput.vue`: replace `border-gray-300 focus:border-indigo-500 focus:ring-indigo-500` with `border-gray-300 focus:border-brand focus:ring-brand`
- `resources/js/Components/NavLink.vue`: replace `border-indigo-400` (active) with `border-brand`, `text-indigo-700`/`text-indigo-600` with `text-brand-600`-style: use `text-brand` for active, `text-gray-500` stays for inactive; `focus:text-indigo-800` → `focus:text-brand`

(Any other Breeze component referencing `indigo` or `red-6` — apply the same substitution.)

- [ ] **Step 7: Restore ignores, smoke-test**

Append to `/Users/jdbernardo/Sites/netlogger/.gitignore` (rsync replaced ours):

```gitignore

# opencode / superpowers
.opencode/
.codebase-index-store/
.superpowers/
```

Then verify:

```bash
cd /Users/jdbernardo/Sites/netlogger
php artisan migrate --no-interaction
npm run build
php artisan test
```

Expected: migrations run on SQLite; vite build succeeds; tests pass (Breeze ships a couple of passing tests).

- [ ] **Step 8: Commit**

```bash
git add -A && git commit -m "chore: scaffold Laravel 12 + Breeze Vue + shadcn-vue design tokens"
```

---

### Task 2: Users — profile fields, role & approval status

**Files:**
- Create: `database/migrations/2026_08_10_000001_add_profile_to_users_table.php`
- Modify: `app/Models/User.php`

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/UserProfileTest.php`:

```php
<?php

use App\Models\User;

test('user has profile fields, role and status defaults', function () {
    $user = User::factory()->create();

    expect($user->callsign)->not->toBeNull();
    expect($user->role)->toBe('user');
    expect($user->status)->toBe('pending');
});

test('admin role can be assigned', function () {
    $user = User::factory()->create(['role' => 'admin']);

    expect($user->role)->toBe('admin');
    expect($user->isAdmin())->toBeTrue();
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=UserProfileTest`
Expected: FAIL — columns don't exist yet.

- [ ] **Step 3: Create migration**

Create `database/migrations/2026_08_10_000001_add_profile_to_users_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('callsign')->nullable()->after('name');
            $table->string('location')->nullable()->after('callsign');
            $table->string('group_affiliation')->nullable()->after('location');
            $table->string('role')->default('user')->after('group_affiliation');
            $table->string('status')->default('pending')->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['callsign', 'location', 'group_affiliation', 'role', 'status']);
        });
    }
};
```

- [ ] **Step 4: Update User model + factory**

Modify `app/Models/User.php` — add casts and helper:

```php
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }
```

Modify `database/factories/UserFactory.php` (add `use Illuminate\Support\Str;` at the top):

```php
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'callsign' => strtoupper(fake()->bothify('D?#???')),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'location' => fake()->city(),
            'group_affiliation' => 'DX3ARS',
            'role' => 'user',
            'status' => 'pending',
            'remember_token' => Str::random(10),
        ];
    }
```

- [ ] **Step 5: Run test to verify it passes**

Run: `php artisan migrate:fresh --env=testing && php artisan test --filter=UserProfileTest`
Expected: PASS (migrate:fresh in testing env uses `:memory:` sqlite from phpunit.xml).

- [ ] **Step 6: Commit**

```bash
git add -A && git commit -m "feat: user profile fields, role and approval status"
```

---

### Task 3: Registration collects full profile

**Files:**
- Modify: `app/Http/Requests/Auth/RegisterRequest.php`
- Modify: `app/Http/Controllers/Auth/RegisteredUserController.php`
- Modify: `resources/js/Pages/Auth/Register.vue`
- Create: `tests/Feature/RegistrationTest.php` (overwrite Breeze's)

- [ ] **Step 1: Write the failing test**

Overwrite `tests/Feature/RegistrationTest.php`:

```php
<?php

test('new users can register with full profile and are pending approval', function () {
    $response = $this->post('/register', [
        'name' => 'Test User',
        'callsign' => 'DY3TEST',
        'location' => 'MEYCAUAYAN, BULACAN',
        'group_affiliation' => 'DX3ARS',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('approval.pending'));

    $user = \App\Models\User::where('email', 'test@example.com')->first();
    expect($user->callsign)->toBe('DY3TEST');
    expect($user->location)->toBe('MEYCAUAYAN, BULACAN');
    expect($user->group_affiliation)->toBe('DX3ARS');
    expect($user->status)->toBe('pending');
});

test('registration requires callsign and location', function () {
    $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test2@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors(['callsign', 'location']);
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=RegistrationTest`
Expected: FAIL — fields not validated/saved.

- [ ] **Step 3: Update RegisterRequest**

Modify `app/Http/Requests/Auth/RegisterRequest.php`:

```php
<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'callsign' => ['required', 'string', 'max:16', 'unique:users,callsign'],
            'location' => ['required', 'string', 'max:255'],
            'group_affiliation' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ];
    }
}
```

- [ ] **Step 4: Update RegisteredUserController**

Modify `app/Http/Controllers/Auth/RegisteredUserController.php` store method:

```php
    public function store(RegisterRequest $request): RedirectResponse
    {
        $user = User::create([
            'name' => $request->name,
            'callsign' => strtoupper($request->callsign),
            'location' => $request->location,
            'group_affiliation' => $request->group_affiliation,
            'email' => $request->email,
            'password' => $request->password,
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('approval.pending'));
    }
```

- [ ] **Step 5: Update Register.vue + register the approval route**

Modify `resources/js/Pages/Auth/Register.vue` — add callsign, location, group_affiliation fields. Keep Breeze's structure; insert after the name field:

```vue
            <div>
                <InputLabel for="callsign" value="Callsign" />

                <TextInput
                    id="callsign"
                    type="text"
                    class="mt-1 block w-full uppercase"
                    v-model="form.callsign"
                    required
                    autofocus
                    autocomplete="callsign"
                />

                <InputError class="mt-2" :message="form.errors.callsign" />
            </div>

            <div>
                <InputLabel for="location" value="Location" />

                <TextInput
                    id="location"
                    type="text"
                    class="mt-1 block w-full uppercase"
                    v-model="form.location"
                    required
                    autocomplete="location"
                />

                <InputError class="mt-2" :message="form.errors.location" />
            </div>

            <div>
                <InputLabel for="group_affiliation" value="Group Affiliation" />

                <TextInput
                    id="group_affiliation"
                    type="text"
                    class="mt-1 block w-full uppercase"
                    v-model="form.group_affiliation"
                    placeholder="DX3ARS"
                    autocomplete="group_affiliation"
                />

                <InputError class="mt-2" :message="form.errors.group_affiliation" />
            </div>
```

And the `useForm` init:

```js
const form = useForm({
    name: '',
    callsign: '',
    location: '',
    group_affiliation: '',
    email: '',
    password: '',
    password_confirmation: '',
});
```

Register the approval route in `routes/web.php` (before the auth group; the middleware/page arrive in Task 4, but the route name must exist for the register redirect):

```php
Route::get('/approval', fn () => \Inertia\Inertia::render('ApprovalNotice'))
    ->middleware(['auth'])
    ->name('approval.pending');
```

- [ ] **Step 6: Run tests**

Run: `php artisan test --filter=RegistrationTest`
Expected: PASS (the redirect asserts only the Location header; the ApprovalNotice page renders in Task 4).

- [ ] **Step 7: Commit**

```bash
git add -A && git commit -m "feat: registration collects full profile"
```

---

### Task 4: Approval gate — pending/rejected notice + middleware

**Files:**
- Create: `app/Http/Middleware/EnsureUserIsApproved.php`
- Create: `resources/js/Pages/ApprovalNotice.vue`
- Modify: `routes/web.php`
- Modify: `bootstrap/app.php`
- Create: `tests/Feature/ApprovalGateTest.php`

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/ApprovalGateTest.php`:

```php
<?php

use App\Models\User;

test('pending user is blocked from dashboard and sees notice', function () {
    $user = User::factory()->create(['status' => 'pending']);

    $this->actingAs($user)->get('/dashboard')->assertRedirect(route('approval.pending'));
});

test('rejected user sees notice', function () {
    $user = User::factory()->create(['status' => 'rejected']);

    $this->actingAs($user)->get('/dashboard')->assertRedirect(route('approval.pending'));
});

test('approved user reaches dashboard', function () {
    $user = User::factory()->create(['status' => 'approved']);

    $this->actingAs($user)->get('/dashboard')->assertOk();
});

test('approval notice route renders', function () {
    $user = User::factory()->create(['status' => 'pending']);

    $this->actingAs($user)->get(route('approval.pending'))->assertOk();
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=ApprovalGateTest`
Expected: FAIL — no middleware (tests 1-2 return 200 on `/dashboard` since Breeze's route is unprotected).

- [ ] **Step 3: Create middleware**

Create `app/Http/Middleware/EnsureUserIsApproved.php`:

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()->isApproved()) {
            return redirect()->route('approval.pending');
        }

        return $next($request);
    }
}
```

- [ ] **Step 4: Create the notice page**

Create `resources/js/Pages/ApprovalNotice.vue`:

```vue
<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';

const page = usePage();
const status = computed(() => page.props.auth.user.status);
const rejected = computed(() => status.value === 'rejected');
</script>

<template>
    <GuestLayout>
        <div class="rounded-lg bg-white p-8 text-center shadow-sm dark:bg-gray-800">
            <div class="text-4xl">{{ rejected ? '🚫' : '⏳' }}</div>
            <h2 class="mt-4 text-xl font-semibold text-gray-900 dark:text-gray-100">
                {{ rejected ? 'Registration Rejected' : 'Awaiting Approval' }}
            </h2>
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                {{
                    rejected
                        ? 'Your registration was not approved. Contact the club administrator if you believe this is a mistake.'
                        : 'Your account is pending administrator approval. You will be able to use the app once approved.'
                }}
            </p>
        </div>
    </GuestLayout>
</template>
```

- [ ] **Step 5: Register middleware + routes**

Modify `bootstrap/app.php` — add alias:

```php
        ->withMiddleware(function (Middleware $middleware) {
            $middleware->alias([
                'approved' => \App\Http\Middleware\EnsureUserIsApproved::class,
            ]);
        })
```

Modify `routes/web.php` — wrap Breeze's dashboard route with the `approved` middleware (the `/approval` route already exists from Task 3):

```php
Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'approved'])->name('dashboard');
```

Keep Breeze's other auth routes untouched; the real dashboard arrives in Task 8.

- [ ] **Step 6: Run tests**

Run: `php artisan test --filter=ApprovalGateTest`
Expected: PASS.

- [ ] **Step 7: Commit**

```bash
git add -A && git commit -m "feat: approval gate for pending/rejected users"
```

---

### Task 5: Admin — approve/reject users, role management

**Files:**
- Create: `app/Http/Middleware/EnsureUserIsAdmin.php`
- Create: `app/Http/Controllers/Admin/UserAdminController.php`
- Create: `resources/js/Pages/Admin/Users.vue`
- Modify: `bootstrap/app.php`, `routes/web.php`
- Create: `tests/Feature/AdminUserManagementTest.php`

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/AdminUserManagementTest.php`:

```php
<?php

use App\Models\User;

test('admin can approve a pending user', function () {
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'approved']);
    $user = User::factory()->create(['status' => 'pending']);

    $this->actingAs($admin)->post("/admin/users/{$user->id}/approve")->assertRedirect();

    expect($user->fresh()->status)->toBe('approved');
});

test('admin can reject a user', function () {
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'approved']);
    $user = User::factory()->create(['status' => 'pending']);

    $this->actingAs($admin)->post("/admin/users/{$user->id}/reject")->assertRedirect();

    expect($user->fresh()->status)->toBe('rejected');
});

test('admin can toggle another user role', function () {
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'approved']);
    $user = User::factory()->create(['status' => 'approved']);

    $this->actingAs($admin)->patch("/admin/users/{$user->id}/role", ['role' => 'admin'])->assertRedirect();

    expect($user->fresh()->role)->toBe('admin');
});

test('non-admin cannot manage users', function () {
    $user = User::factory()->create(['status' => 'approved']);

    $this->actingAs($user)->get('/admin/users')->assertForbidden();
});

test('admin sees user list', function () {
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'approved']);

    $this->actingAs($admin)->get('/admin/users')->assertOk();
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=AdminUserManagementTest`
Expected: FAIL — routes don't exist.

- [ ] **Step 3: Create admin middleware**

Create `app/Http/Middleware/EnsureUserIsAdmin.php`:

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()->isAdmin()) {
            abort(403);
        }

        return $next($request);
    }
}
```

Add alias in `bootstrap/app.php`:

```php
            $middleware->alias([
                'approved' => \App\Http\Middleware\EnsureUserIsApproved::class,
                'admin' => \App\Http\Middleware\EnsureUserIsAdmin::class,
            ]);
```

- [ ] **Step 4: Create controller**

Create `app/Http/Controllers/Admin/UserAdminController.php`:

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserAdminController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Users', [
            'users' => User::query()
                ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END")
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(fn (User $user) => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'callsign' => $user->callsign,
                    'email' => $user->email,
                    'location' => $user->location,
                    'group_affiliation' => $user->group_affiliation,
                    'role' => $user->role,
                    'status' => $user->status,
                    'created_at' => $user->created_at?->format('M d, Y'),
                ]),
        ]);
    }

    public function approve(User $user): RedirectResponse
    {
        $user->forceFill(['status' => User::STATUS_APPROVED])->save();

        return back();
    }

    public function reject(User $user): RedirectResponse
    {
        $user->forceFill(['status' => User::STATUS_REJECTED])->save();

        return back();
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $request->validate(['role' => ['required', 'in:admin,user']]);

        $user->forceFill(['role' => $request->role])->save();

        return back();
    }
}
```

- [ ] **Step 5: Create admin routes**

Modify `routes/web.php` — inside a group:

```php
Route::middleware(['auth', 'approved', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/users', [\App\Http\Controllers\Admin\UserAdminController::class, 'index'])->name('users.index');
    Route::post('/users/{user}/approve', [\App\Http\Controllers\Admin\UserAdminController::class, 'approve'])->name('users.approve');
    Route::post('/users/{user}/reject', [\App\Http\Controllers\Admin\UserAdminController::class, 'reject'])->name('users.reject');
    Route::patch('/users/{user}/role', [\App\Http\Controllers\Admin\UserAdminController::class, 'updateRole'])->name('users.role');
});
```

- [ ] **Step 6: Create the Vue page**

Create `resources/js/Pages/Admin/Users.vue` (uses Breeze's `AuthenticatedLayout` and `PrimaryButton`):

```vue
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { router } from '@inertiajs/vue3';

defineProps({ users: Array });

const badge = (status) =>
    ({
        pending: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200',
        approved: 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200',
        rejected: 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200',
    })[status];

const approve = (id) => router.post(`/admin/users/${id}/approve`);
const reject = (id) => router.post(`/admin/users/${id}/reject`);
const toggleRole = (user) =>
    router.patch(`/admin/users/${user.id}/role`, { role: user.role === 'admin' ? 'user' : 'admin' });
</script>

<template>
    <AuthenticatedLayout>
        <div class="py-12">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <h2 class="text-2xl font-semibold text-gray-900 dark:text-gray-100">User Management</h2>
                <div class="mt-6 overflow-hidden bg-white shadow-sm dark:bg-gray-800 sm:rounded-lg">
                    <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th class="px-4 py-3 text-left">Name</th>
                                <th class="px-4 py-3 text-left">Callsign</th>
                                <th class="px-4 py-3 text-left">Email</th>
                                <th class="px-4 py-3 text-left">Location</th>
                                <th class="px-4 py-3 text-left">Group</th>
                                <th class="px-4 py-3 text-left">Role</th>
                                <th class="px-4 py-3 text-left">Status</th>
                                <th class="px-4 py-3 text-left">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr v-for="user in users" :key="user.id">
                                <td class="px-4 py-3">{{ user.name }}</td>
                                <td class="px-4 py-3 font-mono font-semibold">{{ user.callsign }}</td>
                                <td class="px-4 py-3">{{ user.email }}</td>
                                <td class="px-4 py-3">{{ user.location }}</td>
                                <td class="px-4 py-3">{{ user.group_affiliation }}</td>
                                <td class="px-4 py-3">
                                    <button
                                        @click="toggleRole(user)"
                                        class="rounded bg-gray-100 px-2 py-1 text-xs hover:bg-gray-200 dark:bg-gray-600 dark:hover:bg-gray-500"
                                    >
                                        {{ user.role }}
                                    </button>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full px-2 py-1 text-xs font-medium" :class="badge(user.status)">
                                        {{ user.status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <template v-if="user.status === 'pending'">
                                        <PrimaryButton class="mr-2 !bg-green-600" @click="approve(user.id)">Approve</PrimaryButton>
                                        <button @click="reject(user.id)" class="rounded bg-red-600 px-3 py-2 text-xs text-white hover:bg-red-500">Reject</button>
                                    </template>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
```

- [ ] **Step 7: Run tests**

Run: `php artisan test --filter=AdminUserManagementTest`
Expected: PASS.

- [ ] **Step 8: Seed an admin user**

Modify `database/seeders/DatabaseSeeder.php`:

```php
<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'Net Control Admin',
            'callsign' => 'DY3EOR',
            'location' => 'MEYCAUAYAN, BULACAN',
            'group_affiliation' => 'DX3ARS',
            'email' => 'admin@dx3ars.test',
            'password' => 'password',
            'role' => 'admin',
            'status' => 'approved',
        ]);
    }
}
```

Run `php artisan db:seed`. (Dev credentials: admin@dx3ars.test / password — change before production.)

- [ ] **Step 9: Commit**

```bash
git add -A && git commit -m "feat: admin user approval and role management"
```

---

### Task 6: Database entries — model, migration, admin CRUD + searchable page

**Files:**
- Create: `database/migrations/2026_08_10_000002_create_database_entries_table.php`
- Create: `app/Models/DatabaseEntry.php`
- Create: `app/Http/Controllers/DatabaseEntryController.php`
- Create: `resources/js/Pages/Database/Index.vue`
- Modify: `routes/web.php`
- Create: `tests/Feature/DatabaseEntryTest.php`

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/DatabaseEntryTest.php`:

```php
<?php

use App\Models\DatabaseEntry;
use App\Models\User;

test('database page is searchable and lists entries', function () {
    $user = User::factory()->create(['status' => 'approved']);
    DatabaseEntry::factory()->count(3)->create();

    $response = $this->actingAs($user)->get('/database?q=DY3EOR');
    $response->assertOk();
    $response->assertInertia(fn ($page) => $page->component('Database/Index'));
});

test('admin can create a database entry', function () {
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'approved']);

    $this->actingAs($admin)->post('/database', [
        'callsign' => 'DY3NEW',
        'name' => 'NEW GUY',
        'location' => 'MARILAO, BULACAN',
        'group_affiliation' => 'DX3ARS',
    ])->assertRedirect();

    expect(DatabaseEntry::where('callsign', 'DY3NEW')->exists())->toBeTrue();
});

test('duplicate callsign is rejected', function () {
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'approved']);
    DatabaseEntry::factory()->create(['callsign' => 'DY3EOR']);

    $this->actingAs($admin)->post('/database', ['callsign' => 'DY3EOR'])
        ->assertSessionHasErrors('callsign');
});

test('admin can update and delete an entry', function () {
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'approved']);
    $entry = DatabaseEntry::factory()->create();

    $this->actingAs($admin)->patch("/database/{$entry->id}", ['name' => 'UPDATED'])->assertRedirect();
    expect($entry->fresh()->name)->toBe('UPDATED');

    $this->actingAs($admin)->delete("/database/{$entry->id}")->assertRedirect();
    expect(DatabaseEntry::find($entry->id))->toBeNull();
});

test('non-admin cannot create entries', function () {
    $user = User::factory()->create(['status' => 'approved']);

    $this->actingAs($user)->post('/database', ['callsign' => 'DY3X'])->assertForbidden();
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=DatabaseEntryTest`
Expected: FAIL — no model/table/routes.

- [ ] **Step 3: Migration + model**

Create `database/migrations/2026_08_10_000002_create_database_entries_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('database_entries', function (Blueprint $table) {
            $table->id();
            $table->string('callsign')->unique();
            $table->string('name')->nullable();
            $table->string('location')->nullable();
            $table->string('group_affiliation')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('name');
            $table->index('group_affiliation');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('database_entries');
    }
};
```

Create `app/Models/DatabaseEntry.php`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DatabaseEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'callsign', 'name', 'location', 'group_affiliation', 'created_by',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeSearch($query, ?string $q)
    {
        if ($q) {
            $query->where(function ($query) use ($q) {
                $query->where('callsign', 'like', "%{$q}%")
                    ->orWhere('name', 'like', "%{$q}%")
                    ->orWhere('location', 'like', "%{$q}%")
                    ->orWhere('group_affiliation', 'like', "%{$q}%");
            });
        }

        return $query;
    }
}
```

Create `database/factories/DatabaseEntryFactory.php`:

```php
<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class DatabaseEntryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'callsign' => strtoupper(fake()->bothify('D?#???')),
            'name' => fake()->firstName(),
            'location' => fake()->city() . ', ' . fake()->state(),
            'group_affiliation' => 'DX3ARS',
        ];
    }
}
```

- [ ] **Step 4: Create controller**

Create `app/Http/Controllers/DatabaseEntryController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Models\DatabaseEntry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DatabaseEntryController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Database/Index', [
            'entries' => DatabaseEntry::query()
                ->search($request->query('q'))
                ->orderBy('callsign')
                ->paginate(50)
                ->withQueryString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'callsign' => ['required', 'string', 'max:16', 'unique:database_entries,callsign'],
            'name' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'group_affiliation' => ['nullable', 'string', 'max:255'],
        ]);

        DatabaseEntry::create([
            ...$validated,
            'callsign' => strtoupper($validated['callsign']),
            'created_by' => $request->user()->id,
        ]);

        return back();
    }

    public function update(Request $request, DatabaseEntry $entry): RedirectResponse
    {
        $validated = $request->validate([
            'callsign' => ['required', 'string', 'max:16', 'unique:database_entries,callsign,' . $entry->id],
            'name' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'group_affiliation' => ['nullable', 'string', 'max:255'],
        ]);

        $entry->update([
            ...$validated,
            'callsign' => strtoupper($validated['callsign']),
        ]);

        return back();
    }

    public function destroy(DatabaseEntry $entry): RedirectResponse
    {
        $entry->delete();

        return back();
    }
}
```

- [ ] **Step 5: Routes**

Modify `routes/web.php`:

```php
Route::middleware(['auth', 'approved'])->group(function () {
    Route::get('/database', [\App\Http\Controllers\DatabaseEntryController::class, 'index'])->name('database.index');
    Route::middleware('admin')->group(function () {
        Route::post('/database', [\App\Http\Controllers\DatabaseEntryController::class, 'store'])->name('database.store');
        Route::patch('/database/{entry}', [\App\Http\Controllers\DatabaseEntryController::class, 'update'])->name('database.update');
        Route::delete('/database/{entry}', [\App\Http\Controllers\DatabaseEntryController::class, 'destroy'])->name('database.destroy');
    });
});
```

- [ ] **Step 6: Create the Vue page**

Create `resources/js/Pages/Database/Index.vue`:

```vue
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps({ entries: Object });
const { auth } = usePage().props;
const isAdmin = auth.user.role === 'admin';

const q = ref(new URLSearchParams(window.location.search).get('q') ?? '');
let debounceTimer;
watch(q, (value) => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => {
        router.get('/database', { q: value }, { preserveState: true, replace: true });
    }, 300);
});

const showForm = ref(false);
const form = useForm({ callsign: '', name: '', location: '', group_affiliation: '' });
const editing = ref(null);

const openCreate = () => {
    editing.value = null;
    form.reset();
    showForm.value = true;
};

const openEdit = (entry) => {
    editing.value = entry.id;
    form.callsign = entry.callsign;
    form.name = entry.name;
    form.location = entry.location;
    form.group_affiliation = entry.group_affiliation;
    showForm.value = true;
};

const submit = () => {
    if (editing.value) {
        form.patch(`/database/${editing.value}`);
    } else {
        form.post('/database');
    }
    showForm.value = false;
};

const remove = (entry) => {
    if (confirm(`Delete ${entry.callsign}?`)) {
        router.delete(`/database/${entry.id}`);
    }
};
</script>

<template>
    <AuthenticatedLayout>
        <div class="py-12">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between">
                    <h2 class="text-2xl font-semibold text-gray-900 dark:text-gray-100">Station Database</h2>
                    <button v-if="isAdmin" @click="openCreate"
                        class="rounded-md bg-indigo-600 px-4 py-2 text-sm text-white hover:bg-indigo-500">
                        Add Entry
                    </button>
                </div>

                <div class="mt-4">
                    <input v-model="q" type="search" placeholder="Search callsign, name, location, group..."
                        class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                </div>

                <div v-if="showForm" class="mt-4 rounded-lg bg-white p-4 shadow dark:bg-gray-800">
                    <form @submit.prevent="submit" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                        <input v-model="form.callsign" placeholder="Callsign *" required
                            class="rounded-md border-gray-300 shadow-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 uppercase" />
                        <input v-model="form.name" placeholder="Name"
                            class="rounded-md border-gray-300 shadow-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 uppercase" />
                        <input v-model="form.location" placeholder="Location"
                            class="rounded-md border-gray-300 shadow-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 uppercase" />
                        <input v-model="form.group_affiliation" placeholder="Group"
                            class="rounded-md border-gray-300 shadow-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 uppercase" />
                        <div class="flex gap-2">
                            <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm text-white hover:bg-indigo-500">
                                Save
                            </button>
                            <button type="button" @click="showForm = false"
                                class="rounded-md bg-gray-500 px-4 py-2 text-sm text-white hover:bg-gray-400">
                                Cancel
                            </button>
                        </div>
                    </form>
                    <p v-if="form.errors.callsign" class="mt-2 text-sm text-red-600">{{ form.errors.callsign }}</p>
                </div>

                <div class="mt-6 overflow-hidden bg-white shadow-sm dark:bg-gray-800 sm:rounded-lg">
                    <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th class="px-4 py-3 text-left">Callsign</th>
                                <th class="px-4 py-3 text-left">Name</th>
                                <th class="px-4 py-3 text-left">Location</th>
                                <th class="px-4 py-3 text-left">Group</th>
                                <th v-if="isAdmin" class="px-4 py-3 text-left">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr v-for="entry in entries.data" :key="entry.id">
                                <td class="px-4 py-2 font-mono font-semibold">{{ entry.callsign }}</td>
                                <td class="px-4 py-2">{{ entry.name }}</td>
                                <td class="px-4 py-2">{{ entry.location }}</td>
                                <td class="px-4 py-2">{{ entry.group_affiliation }}</td>
                                <td v-if="isAdmin" class="px-4 py-2">
                                    <button @click="openEdit(entry)" class="mr-2 text-indigo-600 hover:underline">Edit</button>
                                    <button @click="remove(entry)" class="text-red-600 hover:underline">Delete</button>
                                </td>
                            </tr>
                            <tr v-if="entries.data.length === 0">
                                <td :colspan="isAdmin ? 5 : 4" class="px-4 py-8 text-center text-gray-500">No entries found.</td>
                            </tr>
                        </tbody>
                    </table>
                    <Pagination :links="entries.links" />
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
```

Create `resources/js/Components/Pagination.vue`:

```vue
<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({ links: Array });
</script>

<template>
    <div v-if="links.length > 3" class="flex flex-wrap gap-1 border-t border-gray-200 p-3 dark:border-gray-700">
        <template v-for="(link, i) in links" :key="i">
            <div v-if="link.url" class="px-2 py-1 text-xs">
                <Link class="text-indigo-600 hover:underline dark:text-indigo-400" :href="link.url" v-html="link.label" />
            </div>
            <div v-else class="px-2 py-1 text-xs text-gray-400" v-html="link.label" />
        </template>
    </div>
</template>
```

- [ ] **Step 7: Run tests**

Run: `php artisan test --filter=DatabaseEntryTest`
Expected: PASS.

- [ ] **Step 8: Commit**

```bash
git add -A && git commit -m "feat: station database CRUD and search"
```

---

### Task 7: Import command for the DATABASE sheet CSV

**Files:**
- Create: `app/Console/Commands/ImportDatabase.php`
- Create: `tests/Feature/ImportDatabaseCommandTest.php`

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/ImportDatabaseCommandTest.php`:

```php
<?php

use App\Models\DatabaseEntry;
use Illuminate\Support\Facades\Storage;

test('import command upserts entries from CSV', function () {
    Storage::fake('local');
    Storage::put('imports/database.csv', implode("\n", [
        'CALLSIGN,NAME,LOCATION,GROUP AFFILIATION',
        'DY3EOR,EXIE,MEYCAUAYAN BULACAN,DX3ARS',
        'DW3JUB,JAYDEE,MARILAO BULACAN,DX3ARS',
        'DY3EOR,EXIE UPDATED,MEYCAUAYAN BULACAN,DX3ARS',
    ]));

    $this->artisan('netcall:import-database')
        ->expectsOutputToContain('Imported 2 new entries')
        ->assertExitCode(0);

    expect(DatabaseEntry::count())->toBe(2);
    expect(DatabaseEntry::where('callsign', 'DY3EOR')->first()->name)->toBe('EXIE UPDATED');
});

test('import command reports missing file', function () {
    Storage::fake('local');

    $this->artisan('netcall:import-database')
        ->expectsOutputToContain('not found')
        ->assertExitCode(1);
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=ImportDatabaseCommandTest`
Expected: FAIL — command doesn't exist.

- [ ] **Step 3: Create the command**

Create `app/Console/Commands/ImportDatabase.php`:

```php
<?php

namespace App\Console\Commands;

use App\Models\DatabaseEntry;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class ImportDatabase extends Command
{
    protected $signature = 'netcall:import-database {file=imports/database.csv}';

    protected $description = 'Import the callsign database from a CSV (CALLSIGN,NAME,LOCATION,GROUP AFFILIATION)';

    public function handle(): int
    {
        $path = $this->argument('file');

        if (! Storage::disk('local')->exists($path)) {
            $this->error("File not found: storage/app/{$path}");

            return self::FAILURE;
        }

        $lines = array_filter(array_map('trim', explode("\n", Storage::disk('local')->get($path))));
        $header = str_getcsv(array_shift($lines));

        $created = 0;
        $updated = 0;
        foreach ($lines as $line) {
            $row = str_getcsv($line);
            $data = array_combine($header, array_pad($row, count($header), null));

            $entry = DatabaseEntry::updateOrCreate(
                ['callsign' => strtoupper(trim((string) $data['CALLSIGN']))],
                [
                    'name' => trim((string) ($data['NAME'] ?? '')),
                    'location' => trim((string) ($data['LOCATION'] ?? '')),
                    'group_affiliation' => trim((string) ($data['GROUP AFFILIATION'] ?? '')),
                ]
            );
            $entry->wasRecentlyCreated ? $created++ : $updated++;
        }

        $this->info("Imported {$created} new entries, updated {$updated}.");

        return self::SUCCESS;
    }
}
```

- [ ] **Step 4: Run tests**

Run: `php artisan test --filter=ImportDatabaseCommandTest`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add -A && git commit -m "feat: database CSV import command"
```

---

### Task 8: Sessions + checkin tables — model, dashboard, start/end

**Files:**
- Create: `database/migrations/2026_08_10_000003_create_sessions_table.php`
- Create: `database/migrations/2026_08_10_000004_create_checkins_table.php`
- Create: `database/migrations/2026_08_10_000005_create_netcall_logs_table.php`
- Create: `app/Models/NetcallSession.php`
- Create: `app/Models/Checkin.php`
- Create: `app/Models/NetcallLog.php`
- Create: `app/Http/Controllers/SessionController.php`
- Create: `resources/js/Pages/Dashboard.vue` (overwrite Breeze's)
- Modify: `routes/web.php`
- Create: `tests/Feature/SessionTest.php`

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/SessionTest.php`:

```php
<?php

use App\Models\NetcallSession;
use App\Models\User;

test('approved user can create a session', function () {
    $user = User::factory()->create(['status' => 'approved']);

    $response = $this->actingAs($user)->post('/sessions', [
        'name' => 'DX3ARS NET',
        'frequency' => '145.620',
        'notes' => 'Weekly net',
    ]);

    $response->assertRedirect(route('sessions.show', NetcallSession::first()));
    expect(NetcallSession::first()->frequency)->toBe('145.620');
    expect(NetcallSession::first()->started_at)->not->toBeNull();
    expect(NetcallSession::first()->ended_at)->toBeNull();
});

test('dashboard lists sessions with station counts', function () {
    $user = User::factory()->create(['status' => 'approved']);
    $session = NetcallSession::factory()->create();
    $session->checkins()->create([
        'callsign' => 'DY3EOR', 'name' => 'EXIE', 'location' => 'MEYCAUAYAN',
        'group_affiliation' => 'DX3ARS', 'acknowledged' => false, 'checked_in_at' => now(),
    ]);

    $this->actingAs($user)->get('/')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->has('sessions', 1)
            ->where('sessions.0.checkins_count', 1));
});

test('controller can end a session', function () {
    $user = User::factory()->create(['status' => 'approved']);
    $session = NetcallSession::factory()->create(['created_by' => $user->id]);

    $this->actingAs($user)->post("/sessions/{$session->id}/end")->assertRedirect();

    expect($session->fresh()->ended_at)->not->toBeNull();
});

test('non-approved user cannot access sessions', function () {
    $user = User::factory()->create(['status' => 'pending']);

    $this->actingAs($user)->get('/')->assertRedirect(route('approval.pending'));
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=SessionTest`
Expected: FAIL — no model/table/routes.

- [ ] **Step 3: Migration + model + factory**

Create `database/migrations/2026_08_10_000003_create_sessions_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sessions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->default('DX3ARS NET');
            $table->string('frequency')->nullable()->default('145.620');
            $table->text('notes')->nullable();
            $table->timestamp('started_at')->useCurrent();
            $table->timestamp('ended_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
    }
};
```

Create `app/Models/NetcallSession.php`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NetcallSession extends Model
{
    use HasFactory;

    protected $table = 'sessions';

    protected $fillable = [
        'name', 'frequency', 'notes', 'started_at', 'ended_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function checkins(): HasMany
    {
        return $this->hasMany(Checkin::class);
    }

    public function isLive(): bool
    {
        return $this->ended_at === null;
    }
}
```

Create `database/factories/NetcallSessionFactory.php`:

```php
<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class NetcallSessionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'DX3ARS NET',
            'frequency' => '145.620',
            'notes' => null,
        ];
    }
}
```

Create `database/migrations/2026_08_10_000004_create_checkins_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('checkins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained('sessions')->cascadeOnDelete();
            $table->foreignId('database_entry_id')->nullable()->constrained('database_entries')->nullOnDelete();
            $table->string('callsign');
            $table->string('name')->nullable();
            $table->string('location')->nullable();
            $table->string('group_affiliation')->nullable();
            $table->boolean('acknowledged')->default(false);
            $table->timestamp('checked_in_at')->useCurrent();
            $table->timestamps();

            $table->index(['session_id', 'callsign']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checkins');
    }
};
```

Create `database/migrations/2026_08_10_000005_create_netcall_logs_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('netcall_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->nullable()->constrained('sessions')->nullOnDelete();
            $table->foreignId('database_entry_id')->nullable()->constrained('database_entries')->nullOnDelete();
            $table->string('callsign');
            $table->string('name')->nullable();
            $table->string('location')->nullable();
            $table->string('group_affiliation')->nullable();
            $table->boolean('acknowledged')->default(false);
            $table->timestamp('checked_in_at');
            $table->timestamps();

            $table->index('callsign');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('netcall_logs');
    }
};
```

Create `app/Models/Checkin.php`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Checkin extends Model
{
    use HasFactory;

    protected $fillable = [
        'session_id', 'database_entry_id', 'callsign', 'name',
        'location', 'group_affiliation', 'acknowledged', 'checked_in_at',
    ];

    protected function casts(): array
    {
        return [
            'acknowledged' => 'boolean',
            'checked_in_at' => 'datetime',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(NetcallSession::class);
    }

    public function databaseEntry(): BelongsTo
    {
        return $this->belongsTo(DatabaseEntry::class);
    }
}
```

Create `app/Models/NetcallLog.php`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NetcallLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'session_id', 'database_entry_id', 'callsign', 'name',
        'location', 'group_affiliation', 'acknowledged', 'checked_in_at',
    ];

    protected function casts(): array
    {
        return [
            'acknowledged' => 'boolean',
            'checked_in_at' => 'datetime',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(NetcallSession::class);
    }
}
```

- [ ] **Step 4: Create controller**

Create `app/Http/Controllers/SessionController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Models\NetcallSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SessionController extends Controller
{
    public function index(): Response
    {
        $sessions = NetcallSession::query()
            ->withCount('checkins')
            ->orderByDesc('started_at')
            ->get()
            ->map(fn (NetcallSession $session) => [
                'id' => $session->id,
                'name' => $session->name,
                'frequency' => $session->frequency,
                'started_at' => $session->started_at?->format('M d, Y · h:i A'),
                'ended_at' => $session->ended_at?->format('M d, Y · h:i A'),
                'checkins_count' => $session->checkins_count,
                'is_live' => $session->isLive(),
            ]);

        return Inertia::render('Dashboard', [
            'sessions' => $sessions,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'frequency' => ['nullable', 'string', 'max:32'],
            'notes' => ['nullable', 'string'],
        ]);

        $session = NetcallSession::create([
            ...$validated,
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('sessions.show', $session);
    }

    public function show(NetcallSession $session): Response
    {
        return Inertia::render('Sessions/Show', [
            'session' => [
                'id' => $session->id,
                'name' => $session->name,
                'frequency' => $session->frequency,
                'notes' => $session->notes,
                'started_at' => $session->started_at?->format('M d, Y · h:i A'),
                'ended_at' => $session->ended_at?->format('M d, Y · h:i A'),
            ],
            'checkins' => $session->checkins()
                ->orderBy('checked_in_at')
                ->get()
                ->map(fn (Checkin $checkin) => [
                    'id' => $checkin->id,
                    'callsign' => $checkin->callsign,
                    'name' => $checkin->name,
                    'location' => $checkin->location,
                    'group_affiliation' => $checkin->group_affiliation,
                    'acknowledged' => $checkin->acknowledged,
                    'checked_in_at' => $checkin->checked_in_at?->format('h:i A'),
                ]),
            'is_live' => $session->isLive(),
        ]);
    }

    public function end(NetcallSession $session): RedirectResponse
    {
        $session->update(['ended_at' => now()]);

        return back();
    }
}
```

Add `use App\Models\Checkin;` to the controller imports. (The `Sessions/Show.vue` component itself is created in Task 11 — until then the route responds, and tests only assert redirect headers, never visit the page.)

- [ ] **Step 5: Routes**

Modify `routes/web.php` — replace Breeze's `dashboard` route and add session routes (the `/approval` route and `approved` middleware alias already exist from Tasks 3-4):

```php
Route::middleware(['auth', 'approved'])->group(function () {
    Route::get('/', [\App\Http\Controllers\SessionController::class, 'index'])->name('dashboard');
    Route::post('/sessions', [\App\Http\Controllers\SessionController::class, 'store'])->name('sessions.store');
    Route::post('/sessions/{session}/end', [\App\Http\Controllers\SessionController::class, 'end'])->name('sessions.end');
    Route::get('/sessions/{session}', [\App\Http\Controllers\SessionController::class, 'show'])->name('sessions.show');
});
```

Remove Breeze's `Route::get('/dashboard', ...)` line — it's replaced by `GET /`.

- [ ] **Step 6: Create Dashboard.vue**

Overwrite `resources/js/Pages/Dashboard.vue`:

```vue
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps({ sessions: Array });

const showModal = ref(false);
const form = useForm({
    name: 'DX3ARS NET',
    frequency: '145.620',
    notes: '',
});

const submit = () => {
    form.post('/sessions', {
        onSuccess: () => {
            form.reset();
            showModal.value = false;
        },
    });
};
</script>

<template>
    <AuthenticatedLayout>
        <div class="py-12">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between">
                    <h2 class="text-2xl font-semibold text-gray-900 dark:text-gray-100">Netcall Sessions</h2>
                    <PrimaryButton @click="showModal = true">START NETCALL</PrimaryButton>
                </div>

                <div class="mt-6 overflow-hidden bg-white shadow-sm dark:bg-gray-800 sm:rounded-lg">
                    <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th class="px-4 py-3 text-left">Session</th>
                                <th class="px-4 py-3 text-left">Frequency</th>
                                <th class="px-4 py-3 text-left">Started</th>
                                <th class="px-4 py-3 text-left">Ended</th>
                                <th class="px-4 py-3 text-left">Stations</th>
                                <th class="px-4 py-3 text-left"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr v-for="session in sessions" :key="session.id">
                                <td class="px-4 py-3 font-semibold">
                                    {{ session.name }}
                                    <span v-if="session.is_live" class="ml-2 rounded-full bg-green-100 px-2 py-0.5 text-xs font-medium text-green-700 dark:bg-green-900 dark:text-green-200">
                                        ● LIVE
                                    </span>
                                </td>
                                <td class="px-4 py-3">{{ session.frequency }}</td>
                                <td class="px-4 py-3">{{ session.started_at }}</td>
                                <td class="px-4 py-3">{{ session.ended_at ?? '—' }}</td>
                                <td class="px-4 py-3">{{ session.checkins_count }}</td>
                                <td class="px-4 py-3">
                                    <Link :href="`/sessions/${session.id}`"
                                        class="text-indigo-600 hover:underline dark:text-indigo-400">
                                        {{ session.is_live ? 'Open Console' : 'View' }}
                                    </Link>
                                </td>
                            </tr>
                            <tr v-if="sessions.length === 0">
                                <td colspan="6" class="px-4 py-8 text-center text-gray-500">
                                    No sessions yet. Start your first netcall!
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Start Netcall modal -->
        <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @click.self="showModal = false">
            <div class="w-full max-w-md rounded-lg bg-white p-6 shadow-xl dark:bg-gray-800">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Start Netcall</h3>
                <form @submit.prevent="submit" class="mt-4 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Session Name</label>
                        <input v-model="form.name" type="text" required
                            class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Frequency (MHz)</label>
                        <input v-model="form.frequency" type="text"
                            class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Notes</label>
                        <textarea v-model="form.notes" rows="3"
                            class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100"></textarea>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="showModal = false"
                            class="rounded-md bg-gray-500 px-4 py-2 text-sm text-white hover:bg-gray-400">Cancel</button>
                        <button type="submit" :disabled="form.processing"
                            class="rounded-md bg-indigo-600 px-4 py-2 text-sm text-white hover:bg-indigo-500 disabled:opacity-50">
                            Start Session
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
```

- [ ] **Step 7: Run tests**

Run: `php artisan test --filter=SessionTest`
Expected: PASS.

- [ ] **Step 8: Commit**

```bash
git add -A && git commit -m "feat: sessions, dashboard, start and end netcall"
```

---

### Task 9: CheckinService — check-in logic, duplicates, add-to-db-and-log

**Files:**
- Create: `app/Services/CheckinService.php`
- Create: `tests/Unit/CheckinServiceTest.php`

(Models `Checkin` and `NetcallLog` and the `checkins`/`netcall_logs` migrations were already created in Task 8.)

- [ ] **Step 1: Write the failing test**

Create `tests/Unit/CheckinServiceTest.php`:

```php
<?php

use App\Models\DatabaseEntry;
use App\Models\NetcallLog;
use App\Models\NetcallSession;
use App\Services\CheckinService;

test('checking in a known callsign creates checkin and netcall log', function () {
    $session = NetcallSession::factory()->create();
    $entry = DatabaseEntry::factory()->create([
        'callsign' => 'DY3EOR', 'name' => 'EXIE',
        'location' => 'MEYCAUAYAN, BULACAN', 'group_affiliation' => 'DX3ARS',
    ]);

    $checkin = CheckinService::checkIn($session, $entry);

    expect($checkin->callsign)->toBe('DY3EOR');
    expect($checkin->database_entry_id)->toBe($entry->id);
    expect($checkin->acknowledged)->toBeFalse();
    expect($session->checkins()->count())->toBe(1);
    expect(NetcallLog::count())->toBe(1);
    expect(NetcallLog::first()->callsign)->toBe('DY3EOR');
});

test('checking in an unknown callsign stores raw data', function () {
    $session = NetcallSession::factory()->create();

    $checkin = CheckinService::checkIn($session, null, [
        'callsign' => 'DY3UNK', 'name' => 'UNKNOWN', 'location' => 'SOMEWHERE',
    ]);

    expect($checkin->callsign)->toBe('DY3UNK');
    expect($checkin->database_entry_id)->toBeNull();
    expect(NetcallLog::first()->callsign)->toBe('DY3UNK');
});

test('duplicate detection returns the existing checkin', function () {
    $session = NetcallSession::factory()->create();
    $entry = DatabaseEntry::factory()->create(['callsign' => 'DY3EOR']);

    CheckinService::checkIn($session, $entry);
    $duplicate = CheckinService::findDuplicate($session, 'DY3EOR');

    expect($duplicate)->not->toBeNull();
    expect(CheckinService::findDuplicate($session, 'DW3JUB'))->toBeNull();
});

test('add to database and log creates entry plus checkin in one transaction', function () {
    $session = NetcallSession::factory()->create();

    $checkin = CheckinService::addEntryAndCheckIn($session, [
        'callsign' => 'DY3NEW', 'name' => 'NEW', 'location' => 'MARILAO',
        'group_affiliation' => 'DX3ARS',
    ]);

    expect(DatabaseEntry::where('callsign', 'DY3NEW')->exists())->toBeTrue();
    expect($session->checkins()->count())->toBe(1);
    expect($checkin->database_entry_id)->toBe(DatabaseEntry::where('callsign', 'DY3NEW')->first()->id);
    expect(NetcallLog::count())->toBe(1);
});

test('ended session rejects check-ins', function () {
    $session = NetcallSession::factory()->create(['ended_at' => now()]);
    $entry = DatabaseEntry::factory()->create();

    expect(fn () => CheckinService::checkIn($session, $entry))
        ->toThrow(RuntimeException::class, 'session has ended');
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=CheckinServiceTest`
Expected: FAIL — `App\Services\CheckinService` doesn't exist.

- [ ] **Step 3: CheckinService**

Create `app/Services/CheckinService.php`:

```php
<?php

namespace App\Services;

use App\Models\Checkin;
use App\Models\DatabaseEntry;
use App\Models\NetcallLog;
use App\Models\NetcallSession;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CheckinService
{
    public static function checkIn(
        NetcallSession $session,
        ?DatabaseEntry $entry = null,
        array $raw = []
    ): Checkin {
        if ($session->ended_at !== null) {
            throw new RuntimeException('session has ended');
        }

        $data = [
            'callsign' => $entry?->callsign ?? strtoupper($raw['callsign']),
            'name' => $entry?->name ?? ($raw['name'] ?? null),
            'location' => $entry?->location ?? ($raw['location'] ?? null),
            'group_affiliation' => $entry?->group_affiliation ?? ($raw['group_affiliation'] ?? null),
            'acknowledged' => false,
        ];

        return DB::transaction(function () use ($session, $entry, $data) {
            $checkin = $session->checkins()->create([
                ...$data,
                'database_entry_id' => $entry?->id,
                'checked_in_at' => now(),
            ]);

            NetcallLog::create([
                ...$data,
                'session_id' => $session->id,
                'database_entry_id' => $entry?->id,
                'checked_in_at' => $checkin->checked_in_at,
            ]);

            return $checkin;
        });
    }

    public static function findDuplicate(NetcallSession $session, string $callsign): ?Checkin
    {
        return $session->checkins()
            ->where('callsign', strtoupper(trim($callsign)))
            ->latest('checked_in_at')
            ->first();
    }

    public static function addEntryAndCheckIn(NetcallSession $session, array $data): Checkin
    {
        return DB::transaction(function () use ($session, $data) {
            $entry = DatabaseEntry::create([
                'callsign' => strtoupper($data['callsign']),
                'name' => $data['name'] ?? null,
                'location' => $data['location'] ?? null,
                'group_affiliation' => $data['group_affiliation'] ?? null,
                'created_by' => $data['created_by'] ?? null,
            ]);

            return self::checkIn($session, $entry);
        });
    }
}
```

- [ ] **Step 4: Run tests**

Run: `php artisan test --filter=CheckinServiceTest`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add -A && git commit -m "feat: checkin service with duplicate detection and add-to-db-and-log"
```

---

### Task 10: Check-in API — search, log, duplicate warning, acknowledge

**Files:**
- Create: `app/Http/Controllers/Api/StationSearchController.php`
- Create: `app/Http/Controllers/Api/SessionCheckinController.php`
- Modify: `routes/api.php`
- Create: `tests/Feature/CheckinApiTest.php`

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/CheckinApiTest.php`:

```php
<?php

use App\Models\DatabaseEntry;
use App\Models\NetcallSession;
use App\Models\User;

test('search returns matching stations', function () {
    $user = User::factory()->create(['status' => 'approved']);
    DatabaseEntry::factory()->create(['callsign' => 'DY3EOR', 'name' => 'EXIE']);

    $this->actingAs($user)
        ->getJson('/api/stations/search?q=dy3')
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonFragment(['callsign' => 'DY3EOR']);
});

test('check-in endpoint logs a known callsign', function () {
    $user = User::factory()->create(['status' => 'approved']);
    $session = NetcallSession::factory()->create();
    $entry = DatabaseEntry::factory()->create(['callsign' => 'DY3EOR', 'name' => 'EXIE']);

    $this->actingAs($user)
        ->postJson("/api/sessions/{$session->id}/checkins", ['callsign' => 'DY3EOR'])
        ->assertOk()
        ->assertJson(['callsign' => 'DY3EOR', 'duplicate' => false]);

    expect($session->checkins()->count())->toBe(1);
});

test('check-in endpoint warns on duplicate but logs with force', function () {
    $user = User::factory()->create(['status' => 'approved']);
    $session = NetcallSession::factory()->create();
    $entry = DatabaseEntry::factory()->create(['callsign' => 'DY3EOR']);

    $this->actingAs($user)->postJson("/api/sessions/{$session->id}/checkins", ['callsign' => 'DY3EOR']);
    $this->actingAs($user)
        ->postJson("/api/sessions/{$session->id}/checkins", ['callsign' => 'DY3EOR'])
        ->assertOk()
        ->assertJson(['duplicate' => true, 'callsign' => 'DY3EOR']);

    expect($session->checkins()->count())->toBe(1);

    $this->actingAs($user)
        ->postJson("/api/sessions/{$session->id}/checkins", ['callsign' => 'DY3EOR', 'force' => true])
        ->assertOk()
        ->assertJson(['duplicate' => false]);

    expect($session->checkins()->count())->toBe(2);
});

test('check-in endpoint rejects unknown callsign unless force with raw data', function () {
    $user = User::factory()->create(['status' => 'approved']);
    $session = NetcallSession::factory()->create();

    $this->actingAs($user)
        ->postJson("/api/sessions/{$session->id}/checkins", ['callsign' => 'DY3UNK'])
        ->assertUnprocessable()
        ->assertJson(['not_found' => true]);

    $this->actingAs($user)
        ->postJson("/api/sessions/{$session->id}/checkins", [
            'callsign' => 'DY3UNK', 'name' => 'UNKNOWN', 'location' => 'SOMEWHERE', 'force' => true,
        ])
        ->assertOk()
        ->assertJson(['callsign' => 'DY3UNK']);

    expect($session->checkins()->count())->toBe(1);
});

test('acknowledge endpoint toggles checkin', function () {
    $user = User::factory()->create(['status' => 'approved']);
    $session = NetcallSession::factory()->create();
    $entry = DatabaseEntry::factory()->create(['callsign' => 'DY3EOR']);
    $checkin = $session->checkins()->create([
        'callsign' => 'DY3EOR', 'name' => 'EXIE', 'checked_in_at' => now(),
    ]);

    $this->actingAs($user)
        ->patchJson("/api/checkins/{$checkin->id}/acknowledge", ['acknowledged' => true])
        ->assertOk()
        ->assertJson(['acknowledged' => true]);

    expect($checkin->fresh()->acknowledged)->toBeTrue();
});

test('quick-checkin creates database entry and logs in one call', function () {
    $user = User::factory()->create(['status' => 'approved']);
    $session = NetcallSession::factory()->create();

    $this->actingAs($user)
        ->postJson("/api/sessions/{$session->id}/quick-checkins", [
            'callsign' => 'DY3NEW', 'name' => 'NEW', 'location' => 'MARILAO',
            'group_affiliation' => 'DX3ARS',
        ])
        ->assertOk()
        ->assertJson(['callsign' => 'DY3NEW']);

    expect(DatabaseEntry::where('callsign', 'DY3NEW')->exists())->toBeTrue();
    expect($session->checkins()->count())->toBe(1);
    expect(\App\Models\NetcallLog::count())->toBe(1);
});

test('quick-checkin rejects duplicate callsign already in database', function () {
    $user = User::factory()->create(['status' => 'approved']);
    $session = NetcallSession::factory()->create();
    DatabaseEntry::factory()->create(['callsign' => 'DY3EOR']);

    $this->actingAs($user)
        ->postJson("/api/sessions/{$session->id}/quick-checkins", ['callsign' => 'DY3EOR'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('callsign');

    expect($session->checkins()->count())->toBe(0);
});

test('check-in rejected for ended session', function () {
    $user = User::factory()->create(['status' => 'approved']);
    $session = NetcallSession::factory()->create(['ended_at' => now()]);

    $this->actingAs($user)
        ->postJson("/api/sessions/{$session->id}/checkins", ['callsign' => 'DY3EOR'])
        ->assertUnprocessable()
        ->assertJson(['session_ended' => true]);
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=CheckinApiTest`
Expected: FAIL — endpoints don't exist.

- [ ] **Step 3: Station search controller**

Create `app/Http/Controllers/Api/StationSearchController.php`:

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DatabaseEntry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StationSearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $q = strtoupper(trim($request->query('q', '')));

        if (strlen($q) < 2) {
            return response()->json([]);
        }

        $stations = DatabaseEntry::query()
            ->where(function ($query) use ($q) {
                $query->where('callsign', 'like', "%{$q}%")
                    ->orWhere('name', 'like', "%{$q}%");
            })
            ->orderByRaw("CASE WHEN callsign LIKE ? THEN 0 ELSE 1 END", ["{$q}%"])
            ->orderBy('callsign')
            ->limit(8)
            ->get()
            ->map(fn (DatabaseEntry $entry) => [
                'id' => $entry->id,
                'callsign' => $entry->callsign,
                'name' => $entry->name,
                'location' => $entry->location,
                'group_affiliation' => $entry->group_affiliation,
            ]);

        return response()->json($stations);
    }
}
```

- [ ] **Step 4: Check-in controller**

Create `app/Http/Controllers/Api/SessionCheckinController.php`:

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Checkin;
use App\Models\DatabaseEntry;
use App\Models\NetcallSession;
use App\Services\CheckinService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class SessionCheckinController extends Controller
{
    public function store(Request $request, NetcallSession $session): JsonResponse
    {
        if ($session->ended_at !== null) {
            return response()->json(['session_ended' => true, 'message' => 'This session has ended.'], 422);
        }

        $validated = $request->validate([
            'callsign' => ['required', 'string', 'max:16'],
            'name' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'group_affiliation' => ['nullable', 'string', 'max:255'],
            'force' => ['sometimes', 'boolean'],
        ]);

        $callsign = strtoupper(trim($validated['callsign']));
        $entry = DatabaseEntry::where('callsign', $callsign)->first();

        if (! $entry && ! $request->boolean('force')) {
            return response()->json([
                'not_found' => true,
                'message' => "{$callsign} is not in the database. Add their details to log them.",
            ], 422);
        }

        if (! $request->boolean('force')) {
            $duplicate = CheckinService::findDuplicate($session, $callsign);
            if ($duplicate) {
                return response()->json([
                    'duplicate' => true,
                    'callsign' => $callsign,
                    'message' => "Already in log at {$duplicate->checked_in_at->format('H:i')}. Log anyway?",
                    'existing_time' => $duplicate->checked_in_at->format('H:i'),
                ]);
            }
        }

        try {
            $checkin = CheckinService::checkIn($session, $entry, $validated);
        } catch (RuntimeException $e) {
            return response()->json(['session_ended' => true, 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'id' => $checkin->id,
            'callsign' => $checkin->callsign,
            'name' => $checkin->name,
            'location' => $checkin->location,
            'group_affiliation' => $checkin->group_affiliation,
            'acknowledged' => $checkin->acknowledged,
            'checked_in_at' => $checkin->checked_in_at->format('H:i'),
            'duplicate' => false,
        ]);
    }

    public function acknowledge(Request $request, Checkin $checkin): JsonResponse
    {
        $validated = $request->validate(['acknowledged' => ['required', 'boolean']]);

        $checkin->update(['acknowledged' => $validated['acknowledged']]);

        $log = \App\Models\NetcallLog::where('session_id', $checkin->session_id)
            ->where('callsign', $checkin->callsign)
            ->where('checked_in_at', $checkin->checked_in_at)
            ->latest('id')
            ->first();
        if ($log) {
            $log->update(['acknowledged' => $validated['acknowledged']]);
        }

        return response()->json(['acknowledged' => $checkin->fresh()->acknowledged]);
    }

    public function quickStore(Request $request, NetcallSession $session): JsonResponse
    {
        if ($session->ended_at !== null) {
            return response()->json(['session_ended' => true, 'message' => 'This session has ended.'], 422);
        }

        $validated = $request->validate([
            'callsign' => ['required', 'string', 'max:16', 'unique:database_entries,callsign'],
            'name' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'group_affiliation' => ['nullable', 'string', 'max:255'],
        ]);

        $checkin = CheckinService::addEntryAndCheckIn($session, [
            ...$validated,
            'created_by' => $request->user()->id,
        ]);

        return response()->json([
            'id' => $checkin->id,
            'callsign' => $checkin->callsign,
            'name' => $checkin->name,
            'location' => $checkin->location,
            'group_affiliation' => $checkin->group_affiliation,
            'acknowledged' => $checkin->acknowledged,
            'checked_in_at' => $checkin->checked_in_at->format('H:i'),
        ]);
    }
}
```

- [ ] **Step 5: Routes**

Modify `routes/api.php`:

```php
use App\Http\Controllers\Api\SessionCheckinController;
use App\Http\Controllers\Api\StationSearchController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'approved'])->group(function () {
    Route::get('/stations/search', StationSearchController::class)->name('api.stations.search');
    Route::post('/sessions/{session}/checkins', [SessionCheckinController::class, 'store'])->name('api.checkins.store');
    Route::post('/sessions/{session}/quick-checkins', [SessionCheckinController::class, 'quickStore'])->name('api.checkins.quick');
    Route::patch('/checkins/{checkin}/acknowledge', [SessionCheckinController::class, 'acknowledge'])->name('api.checkins.acknowledge');
});
```

(`approved` alias must also be registered in `bootstrap/app.php` middleware aliases — already done in Task 4; verify it's there.)

- [ ] **Step 6: Run tests**

Run: `php artisan test --filter=CheckinApiTest`
Expected: PASS.

- [ ] **Step 7: Commit**

```bash
git add -A && git commit -m "feat: check-in API with duplicate warning and acknowledge"
```

---

### Task 11: Live console — split screen Vue page with polling

**Files:**
- Create: `resources/js/Pages/Sessions/Show.vue`
- Modify: `app/Http/Controllers/Api/SessionCheckinController.php` (add `quickStore`)
- Modify: `routes/api.php`
- Create: `tests/Feature/SessionShowTest.php`

(The `show` controller action and route already exist from Task 8 — this task builds the Vue page.)

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/SessionShowTest.php`:

```php
<?php

use App\Models\NetcallSession;
use App\Models\User;

test('session page renders with checkins', function () {
    $user = User::factory()->create(['status' => 'approved']);
    $session = NetcallSession::factory()->create();
    $session->checkins()->create([
        'callsign' => 'DY3EOR', 'name' => 'EXIE', 'location' => 'MEYCAUAYAN',
        'group_affiliation' => 'DX3ARS', 'checked_in_at' => now(),
    ]);

    $this->actingAs($user)
        ->get(route('sessions.show', $session))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Sessions/Show')
            ->has('session')
            ->has('checkins', 1)
            ->where('is_live', true));
});

test('ended session page reports is_live false', function () {
    $user = User::factory()->create(['status' => 'approved']);
    $session = NetcallSession::factory()->create(['ended_at' => now()]);

    $this->actingAs($user)
        ->get(route('sessions.show', $session))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('is_live', false));
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=SessionShowTest`
Expected: FAIL — `Sessions/Show` component doesn't exist yet (Inertia render returns 500).

- [ ] **Step 3: Create Sessions/Show.vue**

Create `resources/js/Pages/Sessions/Show.vue`:

```vue
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import axios from 'axios';
import { router, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps({
    session: Object,
    checkins: Array,
    is_live: Boolean,
});

const { auth } = usePage().props;
const isAdmin = auth.user.role === 'admin';

// ---------- Search / details ----------
const query = ref('');
const results = ref([]);
const selected = ref(null);
const searching = ref(false);
let searchTimer;
let searchSeq = 0;

const search = async () => {
    const q = query.value.trim();
    if (q.length < 2) {
        results.value = [];
        return;
    }
    searching.value = true;
    const seq = ++searchSeq;
    const { data } = await axios.get('/api/stations/search', { params: { q } });
    if (seq !== searchSeq) return;
    results.value = data;
    searching.value = false;
};

const pick = (station) => {
    selected.value = station;
    query.value = station.callsign;
    results.value = [];
};

const clearAll = () => {
    query.value = '';
    selected.value = null;
    results.value = [];
    quickAdd.value = false;
    error.value = '';
};

// ---------- Quick add (unknown callsign) ----------
const quickAdd = ref(false);
const quickForm = ref({ callsign: '', name: '', location: '', group_affiliation: '' });
const error = ref('');

const checkIn = async (force = false) => {
    error.value = '';
    const callsign = selected.value?.callsign ?? query.value.trim().toUpperCase();
    const { data } = await axios.post(`/api/sessions/${props.session.id}/checkins`, {
        callsign,
        ...(selected.value ? {} : quickForm.value),
        force,
    });

    if (data.duplicate) {
        if (confirm(data.message)) {
            return checkIn(true);
        }
        return;
    }

    if (data.not_found) {
        quickAdd.value = true;
        quickForm.value.callsign = callsign;
        error.value = data.message;
        return;
    }

    router.reload({ only: ['checkins'] });
    clearAll();
};

const submitQuickAdd = async () => {
    error.value = '';
    try {
        await axios.post(`/api/sessions/${props.session.id}/quick-checkins`, {
            callsign: quickForm.value.callsign,
            name: quickForm.value.name,
            location: quickForm.value.location,
            group_affiliation: quickForm.value.group_affiliation,
        });
        router.reload({ only: ['checkins'] });
        clearAll();
    } catch (e) {
        error.value = e.response?.data?.errors?.callsign?.[0] ?? 'Failed to log station.';
    }
};

const addToDbOnly = async () => {
    const { data } = await axios.post('/api/database/quick', {
        callsign: quickForm.value.callsign,
        name: quickForm.value.name,
        location: quickForm.value.location,
        group_affiliation: quickForm.value.group_affiliation,
    });
    error.value = 'Saved to database.';
    clearAll();
};

// ---------- Acknowledge toggle ----------
const toggleAck = async (checkin) => {
    checkin.acknowledged = !checkin.acknowledged; // optimistic
    await axios.patch(`/api/checkins/${checkin.id}/acknowledge`, {
        acknowledged: checkin.acknowledged,
    });
};

// ---------- End session ----------
const endSession = () => {
    if (confirm('End this netcall session?')) {
        router.post(`/sessions/${props.session.id}/end`, {}, { preserveScroll: true });
    }
};

// ---------- Polling while live ----------
let pollTimer;
onMounted(() => {
    if (props.is_live) {
        pollTimer = setInterval(() => router.reload({ only: ['checkins', 'is_live'] }), 5000);
    }
});
onBeforeUnmount(() => clearInterval(pollTimer));
</script>

<template>
    <AuthenticatedLayout>
        <div class="py-8">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <!-- Header -->
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-2xl font-semibold text-gray-900 dark:text-gray-100">{{ session.name }}</h2>
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            {{ session.frequency }} MHz · Started {{ session.started_at }}
                            <span v-if="session.ended_at"> · Ended {{ session.ended_at }}</span>
                        </p>
                    </div>
                    <div class="flex gap-2">
                        <span v-if="is_live" class="rounded-full bg-green-100 px-3 py-1 text-sm font-medium text-green-700 dark:bg-green-900 dark:text-green-200">
                            ● LIVE
                        </span>
                        <button v-if="is_live" @click="endSession"
                            class="rounded-md bg-red-600 px-4 py-2 text-sm text-white hover:bg-red-500">
                            END NETCALL
                        </button>
                    </div>
                </div>

                <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <!-- LEFT: FORM -->
                    <div class="rounded-lg bg-white p-5 shadow dark:bg-gray-800">
                        <div>
                            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Search Callsign</label>
                            <div class="mt-1 flex gap-2">
                                <input v-model="query" @input="search" @keydown.enter.prevent="checkIn()"
                                    placeholder="Type callsign…"
                                    class="w-full rounded-md border-gray-300 uppercase shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                                <button @click="checkIn()"
                                    class="rounded-md bg-indigo-600 px-4 py-2 text-sm text-white hover:bg-indigo-500">
                                    LOG CHECK-IN
                                </button>
                            </div>
                            <div v-if="searching" class="mt-1 text-xs text-gray-400">Searching…</div>
                            <div v-if="results.length" class="mt-2 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700">
                                <button v-for="station in results" :key="station.id" @click="pick(station)"
                                    class="flex w-full items-center justify-between px-3 py-2 text-left text-sm hover:bg-gray-100 dark:hover:bg-gray-700">
                                    <span class="font-mono font-semibold">{{ station.callsign }}</span>
                                    <span class="text-gray-500">{{ station.name }} · {{ station.location }}</span>
                                </button>
                            </div>
                        </div>

                        <!-- Details card -->
                        <div v-if="selected" class="mt-4 grid grid-cols-2 gap-3 rounded-lg border border-indigo-200 bg-indigo-50 p-4 dark:border-indigo-900 dark:bg-indigo-950">
                            <div>
                                <div class="text-xs uppercase text-gray-500 dark:text-gray-400">Callsign</div>
                                <div class="font-mono text-lg font-bold">{{ selected.callsign }}</div>
                            </div>
                            <div>
                                <div class="text-xs uppercase text-gray-500 dark:text-gray-400">Name</div>
                                <div class="text-lg font-semibold">{{ selected.name }}</div>
                            </div>
                            <div>
                                <div class="text-xs uppercase text-gray-500 dark:text-gray-400">Group Affiliation</div>
                                <div class="font-semibold">{{ selected.group_affiliation || '—' }}</div>
                            </div>
                            <div>
                                <div class="text-xs uppercase text-gray-500 dark:text-gray-400">Location</div>
                                <div class="font-semibold">{{ selected.location || '—' }}</div>
                            </div>
                        </div>

                        <!-- Quick add -->
                        <div v-if="quickAdd" class="mt-4 rounded-lg border border-yellow-300 bg-yellow-50 p-4 dark:border-yellow-900 dark:bg-yellow-950">
                            <div class="text-sm font-semibold text-yellow-800 dark:text-yellow-200">New Entry — not in database</div>
                            <div class="mt-2 grid grid-cols-2 gap-2">
                                <input v-model="quickForm.callsign" placeholder="Callsign" disabled
                                    class="rounded-md border-gray-300 uppercase dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                                <input v-model="quickForm.name" placeholder="Name" required
                                    class="rounded-md border-gray-300 uppercase dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                                <input v-model="quickForm.location" placeholder="Location"
                                    class="rounded-md border-gray-300 uppercase dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                                <input v-model="quickForm.group_affiliation" placeholder="Group (e.g. DX3ARS)"
                                    class="rounded-md border-gray-300 uppercase dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                            </div>
                            <div class="mt-3 flex gap-2">
                                <button @click="submitQuickAdd" class="rounded-md bg-green-600 px-3 py-2 text-sm text-white hover:bg-green-500">
                                    Add to DB + Log
                                </button>
                                <button @click="addToDbOnly" class="rounded-md bg-gray-500 px-3 py-2 text-sm text-white hover:bg-gray-400">
                                    Add to DB only
                                </button>
                            </div>
                        </div>

                        <p v-if="error" class="mt-3 text-sm text-red-600 dark:text-red-400">{{ error }}</p>

                        <button @click="clearAll" class="mt-4 text-sm text-gray-500 hover:underline dark:text-gray-400">
                            Clear
                        </button>
                    </div>

                    <!-- RIGHT: LOG -->
                    <div class="rounded-lg bg-white p-5 shadow dark:bg-gray-800">
                        <div class="flex items-center justify-between">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                                Session Log
                                <span class="ml-2 text-sm font-normal text-gray-500">{{ checkins.length }} stations</span>
                            </h3>
                            <div class="flex gap-2">
                                <a :href="`/sessions/${session.id}/print`" target="_blank"
                                    class="rounded bg-gray-100 px-2 py-1 text-xs hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600">
                                    Print
                                </a>
                                <a :href="`/sessions/${session.id}/export`"
                                    class="rounded bg-gray-100 px-2 py-1 text-xs hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600">
                                    CSV
                                </a>
                            </div>
                        </div>
                        <div class="mt-3 max-h-[520px] overflow-y-auto">
                            <table class="w-full text-sm">
                                <thead class="sticky top-0 bg-white dark:bg-gray-800">
                                    <tr class="border-b border-gray-200 text-left text-xs uppercase text-gray-500 dark:border-gray-700 dark:text-gray-400">
                                        <th class="py-2 pr-2">✓</th>
                                        <th class="py-2 pr-2">Callsign</th>
                                        <th class="py-2 pr-2">Name</th>
                                        <th class="py-2 pr-2">Location</th>
                                        <th class="py-2 pr-2">Group</th>
                                        <th class="py-2">Time</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="checkin in checkins" :key="checkin.id"
                                        class="border-b border-gray-100 dark:border-gray-700">
                                        <td class="py-2 pr-2">
                                            <input type="checkbox" :checked="checkin.acknowledged"
                                                @change="toggleAck(checkin)"
                                                class="h-4 w-4 rounded border-gray-300 text-green-600 focus:ring-green-500" />
                                        </td>
                                        <td class="py-2 pr-2 font-mono font-semibold">{{ checkin.callsign }}</td>
                                        <td class="py-2 pr-2">{{ checkin.name }}</td>
                                        <td class="py-2 pr-2">{{ checkin.location }}</td>
                                        <td class="py-2 pr-2">{{ checkin.group_affiliation }}</td>
                                        <td class="py-2">{{ checkin.checked_in_at }}</td>
                                    </tr>
                                    <tr v-if="checkins.length === 0">
                                        <td colspan="6" class="py-8 text-center text-gray-500">No check-ins yet.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
```

- [ ] **Step 6: Add the quick-add-to-DB-only API endpoint**

Create `app/Http/Controllers/Api/QuickAddController.php`:

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DatabaseEntry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuickAddController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'callsign' => ['required', 'string', 'max:16', 'unique:database_entries,callsign'],
            'name' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'group_affiliation' => ['nullable', 'string', 'max:255'],
        ]);

        $entry = DatabaseEntry::create([
            ...$validated,
            'callsign' => strtoupper($validated['callsign']),
            'created_by' => $request->user()->id,
        ]);

        return response()->json(['id' => $entry->id, 'callsign' => $entry->callsign]);
    }
}
```

Add route in `routes/api.php` inside the existing group:

```php
    Route::post('/database/quick', \App\Http\Controllers\Api\QuickAddController::class)->name('api.database.quick');
```

- [ ] **Step 7: Run all tests**

Run: `php artisan test`
Expected: PASS.

- [ ] **Step 8: Commit**

```bash
git add -A && git commit -m "feat: live netcall console with split layout and polling"
```

---

### Task 12: Editable archive, CSV export, print view

**Files:**
- Create: `app/Http/Controllers/SessionExportController.php`
- Create: `resources/js/Pages/Sessions/Print.vue`
- Modify: `routes/web.php`, `routes/api.php`
- Create: `tests/Feature/SessionExportTest.php`

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/SessionExportTest.php`:

```php
<?php

use App\Models\NetcallSession;
use App\Models\User;

test('session CSV export contains checkins', function () {
    $user = User::factory()->create(['status' => 'approved']);
    $session = NetcallSession::factory()->create();
    $session->checkins()->create([
        'callsign' => 'DY3EOR', 'name' => 'EXIE', 'location' => 'MEYCAUAYAN',
        'group_affiliation' => 'DX3ARS', 'acknowledged' => true, 'checked_in_at' => now(),
    ]);

    $response = $this->actingAs($user)->get("/sessions/{$session->id}/export");

    $response->assertOk();
    $response->assertDownload();
    $response->assertHeader('Content-Type', 'text/csv');
    $content = $response->streamedContent();
    expect($content)->toContain('DY3EOR');
    expect($content)->toContain('CALLSIGN');
});

test('print view renders session', function () {
    $user = User::factory()->create(['status' => 'approved']);
    $session = NetcallSession::factory()->create();

    $this->actingAs($user)
        ->get("/sessions/{$session->id}/print")
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Sessions/Print'));
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=SessionExportTest`
Expected: FAIL — routes missing.

- [ ] **Step 3: Create export controller**

Create `app/Http/Controllers/SessionExportController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Models\NetcallSession;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SessionExportController extends Controller
{
    public function csv(NetcallSession $session): StreamedResponse
    {
        $filename = 'netcall-' . $session->started_at?->format('Y-m-d-Hi') . '-' . str($session->name)->slug() . '.csv';

        return response()->streamDownload(function () use ($session) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
            fputcsv($out, ['CALLSIGN', 'NAME', 'LOCATION', 'GROUP AFFILIATION', 'ACKNOWLEDGED', 'TIME']);

            foreach ($session->checkins()->orderBy('checked_in_at')->cursor() as $checkin) {
                fputcsv($out, [
                    $checkin->callsign,
                    $checkin->name,
                    $checkin->location,
                    $checkin->group_affiliation,
                    $checkin->acknowledged ? 'Y' : '',
                    $checkin->checked_in_at?->format('H:i'),
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function print(NetcallSession $session): \Inertia\Response
    {
        return \Inertia\Inertia::render('Sessions/Print', [
            'session' => [
                'name' => $session->name,
                'frequency' => $session->frequency,
                'notes' => $session->notes,
                'started_at' => $session->started_at?->format('M d, Y · h:i A'),
                'ended_at' => $session->ended_at?->format('M d, Y · h:i A'),
            ],
            'checkins' => $session->checkins()
                ->orderBy('checked_in_at')
                ->get()
                ->map(fn ($checkin) => [
                    'callsign' => $checkin->callsign,
                    'name' => $checkin->name,
                    'location' => $checkin->location,
                    'group_affiliation' => $checkin->group_affiliation,
                    'acknowledged' => $checkin->acknowledged,
                    'checked_in_at' => $checkin->checked_in_at?->format('h:i A'),
                ]),
        ]);
    }
}
```

- [ ] **Step 4: Routes**

Add to `routes/web.php` (inside the `auth,approved` group):

```php
    Route::get('/sessions/{session}/export', [\App\Http\Controllers\SessionExportController::class, 'csv'])->name('sessions.export');
    Route::get('/sessions/{session}/print', [\App\Http\Controllers\SessionExportController::class, 'print'])->name('sessions.print');
```

- [ ] **Step 5: Create Print.vue**

Create `resources/js/Pages/Sessions/Print.vue`:

```vue
<script setup>
import { onMounted } from 'vue';

defineProps({ session: Object, checkins: Array });

onMounted(() => setTimeout(() => window.print(), 300));
</script>

<template>
    <div class="mx-auto max-w-4xl p-8">
        <div class="text-center">
            <h1 class="text-2xl font-bold">{{ session.name }}</h1>
            <p class="text-sm text-gray-600">{{ session.frequency }} MHz · {{ session.started_at }}</p>
            <p v-if="session.ended_at" class="text-sm text-gray-600">Ended {{ session.ended_at }}</p>
            <p v-if="session.notes" class="mt-2 text-sm italic">{{ session.notes }}</p>
        </div>

        <table class="mt-8 w-full border-collapse text-sm">
            <thead>
                <tr class="border-b-2 border-black text-left">
                    <th class="py-2 pr-2">✓</th>
                    <th class="py-2 pr-2">CALLSIGN</th>
                    <th class="py-2 pr-2">NAME</th>
                    <th class="py-2 pr-2">LOCATION</th>
                    <th class="py-2 pr-2">GROUP</th>
                    <th class="py-2">TIME</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(checkin, i) in checkins" :key="i" class="border-b border-gray-300">
                    <td class="py-2 pr-2">{{ checkin.acknowledged ? '✓' : '' }}</td>
                    <td class="py-2 pr-2 font-mono">{{ checkin.callsign }}</td>
                    <td class="py-2 pr-2">{{ checkin.name }}</td>
                    <td class="py-2 pr-2">{{ checkin.location }}</td>
                    <td class="py-2 pr-2">{{ checkin.group_affiliation }}</td>
                    <td class="py-2">{{ checkin.checked_in_at }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</template>

<style>
@media print {
    body { margin: 0; }
}
</style>
```

- [ ] **Step 6: Run tests**

Run: `php artisan test --filter=SessionExportTest`
Expected: PASS.

- [ ] **Step 7: Commit**

```bash
git add -A && git commit -m "feat: session CSV export and print view"
```

---

### Task 13: Navigation links + admin menu

**Files:**
- Modify: `resources/js/Layouts/AuthenticatedLayout.vue`

- [ ] **Step 1: Add nav links**

In `AuthenticatedLayout.vue`, find the `nav` block (Breeze desktop + mobile nav) and add Dashboard / Database links. Add after the existing dashboard link (replace the hardcoded `/dashboard` href with `/`):

```vue
                        <NavLink :href="route('dashboard')" :active="route().current('dashboard')">
                            Sessions
                        </NavLink>
                        <NavLink :href="route('database.index')" :active="route().current('database.*')">
                            Database
                        </NavLink>
                        <NavLink
                            v-if="$page.props.auth.user.role === 'admin'"
                            :href="route('admin.users.index')"
                            :active="route().current('admin.users.*')"
                        >
                            Admin
                        </NavLink>
```

(Use the same pattern in both the desktop and mobile nav lists.)

- [ ] **Step 2: Verify**

Run: `npm run build`
Expected: build succeeds.

- [ ] **Step 3: Commit**

```bash
git add -A && git commit -m "feat: navigation links for sessions, database, admin"
```

---

### Task 14: Full verification + smoke test

**Files:** none (verification only)

- [ ] **Step 1: Run full test suite**

Run: `php artisan test`
Expected: ALL PASS.

- [ ] **Step 2: Fresh install check**

```bash
php artisan migrate:fresh --seed
npm run build
php artisan serve
```

Expected: app serves at http://localhost:8000.

- [ ] **Step 3: Manual smoke test**

1. Open http://localhost:8000 → login as `admin@dx3ars.test` / `password`
2. Dashboard shows "Netcall Sessions" + START NETCALL button
3. Start a session (defaults: DX3ARS NET / 145.620)
4. In console: type `DY3EOR` → details card fills → LOG CHECK-IN → row appears with ✓ unchecked → click ✓ to acknowledge
5. Type `ZZ9UNK` → not-found warning → quick-add panel → Add to DB + Log → row appears
6. Check the DB page: ZZ9UNK is in the database
7. Click END NETCALL → session closed; verify check-ins are still editable (toggle ✓ works)
8. CSV download + print view work
9. Register a new user (e.g., `test@example.com`) → redirected to pending notice → admin approves in /admin/users → new user can now log in and see the app
10. Non-admin sees no Admin link; hitting /admin/users gives 403

- [ ] **Step 4: Design system QA**

1. Verify the header shows the DX3ARS logo (`/images/dx3ars-logo.png`)
2. Verify buttons/inputs across pages use the brand blue (`#1012BF`), alerts/destructive actions use signal red (`#E90101`), live status uses online green (`#2CBB2B`)
3. Verify callsigns and the frequency display render in Space Grotesk; body text in Inter
4. Confirm tablet touch targets (buttons ≥ 40px height) on the console page
5. Screenshot console + dashboard for visual review against the mockup

- [ ] **Step 4: Import the real database**

```bash
# export the DATABASE sheet as CSV, save to storage/app/imports/database.csv
php artisan netcall:import-database
```

Expected: prints "Imported N new entries, updated M." with N + M ≈ 1000.

- [ ] **Step 6: Final commit**

```bash
git add -A && git commit -m "chore: final verification"
```

---

## Self-Review Notes

**Spec coverage:**
- Auth + full-profile registration → Task 3; approval gate → Task 4; admin approve/reject + roles → Task 5
- Database shared info + search → Task 6; import → Task 7
- Sessions (start/end, editable archive) → Tasks 8, 11, 12
- Check-in flow (search, duplicate warning, quick-add, ✓ acknowledge) → Tasks 9, 10, 11
- Split-screen UI → Task 11; CSV + print → Task 12; dashboard → Task 8
- Polling → Task 11 (5s Inertia reload while live)
- Design system (shadcn-vue, brand tokens, fonts, logo) → Task 1 Steps 5-6, QA in Task 14 Step 4

**Known follow-ups (post-MVP, not in scope):** Pinia usage — currently session state lives in the page component; Pinia can be introduced if a second console or cross-component state is needed. Real-time (Echo/WebSockets) can replace polling later. shadcn-vue component adoption is incremental — Breeze's stock components on auth pages are restyled via tokens in Task 1; deeper pages use shadcn primitives where added.
