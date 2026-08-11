# Ham Radio Control Panel Login — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Redesign the `/login` page with a modern ham radio "control panel" aesthetic — dark machined panel, signal gold accents, radio terminology, and decorative signal meter.

**Architecture:** Transform the existing `GuestLayout.vue` card shell into a machined control panel surface, add a `SignalMeter` decorative component, and restyle `Login.vue` inputs and button with radio equipment metaphors. All changes are CSS/Vue-only — no backend changes.

**Tech Stack:** Laravel + Vue 3 + Inertia + Tailwind CSS v4 + shadcn-vue + Lucide icons

---

## File Structure

| File | Responsibility |
|------|---------------|
| `resources/css/app.css` | New CSS custom properties for panel colors, keyframe animations for signal meter and input glow |
| `resources/js/Components/SignalMeter.vue` | Decorative 7-bar signal strength meter (S-meter style) |
| `resources/js/Layouts/GuestLayout.vue` | Control panel card shell, background pattern, signal meter placement |
| `resources/js/Pages/Auth/Login.vue` | Form controls with radio terminology, icons, PTT-style button |

---

## Task 1: Add Panel CSS Custom Properties and Animations

**Files:**
- Modify: `resources/css/app.css`

- [ ] **Step 1: Add panel color tokens and animations to app.css**

Add the following CSS at the end of `app.css` (after the existing `@layer base` block):

```css
/* ── Ham Radio Control Panel Tokens ── */
@layer base {
  :root {
    --panel-bg: oklch(0.18 0.02 264);
    --panel-border: oklch(0.25 0.01 264);
    --panel-inset: oklch(0.12 0.01 264);
    --display-glow: oklch(0.82 0.17 79 / 0.15);
    --readout-text: oklch(0.82 0.17 79);
  }

  .dark {
    --panel-bg: oklch(0.18 0.02 264);
    --panel-border: oklch(0.25 0.01 264);
    --panel-inset: oklch(0.12 0.01 264);
    --display-glow: oklch(0.82 0.17 79 / 0.15);
    --readout-text: oklch(0.82 0.17 79);
  }
}

/* ── Signal Meter Animation ── */
@keyframes signal-bar-grow {
  from {
    transform: scaleY(0);
  }
  to {
    transform: scaleY(1);
  }
}

@keyframes signal-meter-boot {
  0%, 100% {
    opacity: 1;
  }
  50% {
    opacity: 0.6;
  }
}

/* ── Input Focus Glow ── */
@keyframes input-glow-pulse {
  0%, 100% {
    box-shadow: inset 0 0 6px var(--display-glow);
  }
  50% {
    box-shadow: inset 0 0 12px var(--display-glow);
  }
}

/* ── Background Waveform Pattern ── */
.control-panel-bg {
  background-image:
    radial-gradient(ellipse 80% 50% at 50% 40%, oklch(0.3768 0.2429 266 / 0.05), transparent),
    linear-gradient(oklch(0.145 0 0 / 0.03) 1px, transparent 1px),
    linear-gradient(90deg, oklch(0.145 0 0 / 0.03) 1px, transparent 1px);
  background-size: 100% 100%, 40px 40px, 40px 40px;
}

/* ── Signal Meter Bar Styling ── */
.signal-bar {
  transform-origin: bottom;
  animation: signal-bar-grow 0.4s ease-out forwards;
}

/* ── PTT Button States ── */
.ptt-button {
  transition: all 150ms ease;
}

.ptt-button:hover {
  transform: scale(1.02);
}

.ptt-button:active {
  transform: scale(0.98);
  box-shadow: inset 0 2px 4px oklch(0.12 0.01 264 / 0.3);
}

/* ── Reduced Motion ── */
@media (prefers-reduced-motion: reduce) {
  .signal-bar {
    animation: none;
    transform: scaleY(1);
  }
  .control-panel-bg {
    background-image: none;
  }
}
```

- [ ] **Step 2: Verify CSS compiles**

Run: `npm run build`
Expected: Build completes without errors

- [ ] **Step 3: Commit**

```bash
git add resources/css/app.css
git commit -m "feat: add ham radio control panel CSS tokens and animations"
```

---

## Task 2: Create SignalMeter Component

**Files:**
- Create: `resources/js/Components/SignalMeter.vue`

- [ ] **Step 1: Write SignalMeter.vue**

```vue
<script setup>
// Decorative signal strength meter (S-meter style)
// Purely visual — no functional purpose
</script>

<template>
  <div
    aria-hidden="true"
    class="flex items-end justify-center gap-[2px] h-5"
  >
    <!-- 7 bars: 3 green, 2 yellow, 2 red -->
    <div
      v-for="i in 7"
      :key="i"
      class="signal-bar w-1 rounded-sm"
      :class="[
        i <= 3 ? 'bg-online' : i <= 5 ? 'bg-signal' : 'bg-danger',
      ]"
      :style="{ animationDelay: `${i * 100}ms`, height: `${8 + i * 2}px` }"
    />
  </div>
</template>
```

- [ ] **Step 2: Commit**

```bash
git add resources/js/Components/SignalMeter.vue
git commit -m "feat: add SignalMeter decorative component"
```

---

## Task 3: Redesign GuestLayout.vue

**Files:**
- Modify: `resources/js/Layouts/GuestLayout.vue`

- [ ] **Step 1: Update GuestLayout.vue imports and template**

Replace the entire file content:

```vue
<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import SignalMeter from '@/Components/SignalMeter.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';
import { Link } from '@inertiajs/vue3';
</script>

<template>
  <div
    class="relative flex min-h-screen flex-col items-center overflow-hidden bg-background pt-6 sm:justify-center sm:pt-0 control-panel-bg"
  >
    <!-- Radial brand glow behind card -->
    <div
      aria-hidden="true"
      class="pointer-events-none absolute inset-x-0 top-1/3 h-96 -translate-y-1/2 bg-gradient-radial from-primary/5 via-transparent to-transparent"
    ></div>

    <ThemeToggle class="absolute right-4 top-4" />

    <!-- Logo and Signal Meter -->
    <div class="relative flex flex-col items-center gap-3">
      <Link href="/">
        <ApplicationLogo class="h-20 w-20 fill-current text-gray-500" />
      </Link>
      <SignalMeter />
    </div>

    <!-- Control Panel Card -->
    <div
      class="relative mt-6 w-full overflow-hidden px-8 py-6 sm:max-w-lg sm:rounded-xl"
      style="
        background-color: var(--panel-bg);
        border: 1px solid var(--panel-border);
        box-shadow: inset 0 1px 2px var(--panel-inset);
      "
    >
      <slot />
    </div>
  </div>
</template>
```

- [ ] **Step 2: Verify no syntax errors**

Run: `npm run build`
Expected: Build completes without errors

- [ ] **Step 3: Commit**

```bash
git add resources/js/Layouts/GuestLayout.vue
git commit -m "feat: redesign GuestLayout as control panel shell"
```

---

## Task 4: Redesign Login.vue

**Files:**
- Modify: `resources/js/Pages/Auth/Login.vue`

- [ ] **Step 1: Update imports and add radio-themed icons**

Replace the `<script setup>` block:

```vue
<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import { Button } from '@/Components/ui/button';
import { Checkbox } from '@/Components/ui/checkbox';
import { Input } from '@/Components/ui/input';
import { LogIn, Radio, KeyRound } from '@lucide/vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    canResetPassword: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>
```

- [ ] **Step 2: Replace the entire template**

```vue
<template>
    <GuestLayout>
        <Head title="Log in" />

        <!-- Status message -->
        <div v-if="status" class="mb-4 text-sm font-medium text-success">
            {{ status }}
        </div>

        <!-- Page heading -->
        <h1 class="mb-6 text-center font-display text-2xl font-semibold uppercase tracking-widest text-foreground">
            Net Control Access
        </h1>

        <form @submit.prevent="submit">
            <!-- Callsign / Email -->
            <div>
                <InputLabel
                    for="email"
                    value="Callsign / Email"
                    class="font-mono text-xs uppercase tracking-wider"
                    style="color: var(--readout-text);"
                />

                <div class="relative mt-1">
                    <Radio
                        class="absolute left-2.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        id="email"
                        type="email"
                        class="block w-full bg-[oklch(0.14_0.01_264)] pl-9"
                        v-model="form.email"
                        required
                        autofocus
                        autocomplete="username"
                        placeholder="Enter callsign or email"
                    />
                </div>

                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <!-- Passcode -->
            <div class="mt-4">
                <InputLabel
                    for="password"
                    value="Passcode"
                    class="font-mono text-xs uppercase tracking-wider"
                    style="color: var(--readout-text);"
                />

                <div class="relative mt-1">
                    <KeyRound
                        class="absolute left-2.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        id="password"
                        type="password"
                        class="block w-full bg-[oklch(0.14_0.01_264)] pl-9"
                        v-model="form.password"
                        required
                        autocomplete="current-password"
                        placeholder="Enter passcode"
                    />
                </div>

                <InputError class="mt-2" :message="form.errors.password" />
            </div>

            <!-- Keep session active -->
            <div class="mt-4 block">
                <label class="flex items-center gap-2">
                    <Checkbox v-model="form.remember" />
                    <span class="text-sm text-muted-foreground">Keep session active</span>
                </label>
            </div>

            <!-- Forgot passcode -->
            <div class="mt-4 flex items-center justify-end">
                <Link
                    v-if="canResetPassword"
                    :href="route('password.request')"
                    class="rounded-md text-sm text-muted-foreground underline hover:text-foreground focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2"
                >
                    Forgot passcode?
                </Link>
            </div>

            <!-- PTT Login Button -->
            <div class="mt-4">
                <Button
                    type="submit"
                    class="w-full ptt-button font-display text-sm font-medium uppercase tracking-wide"
                    :class="[
                        form.processing
                            ? 'animate-pulse'
                            : 'hover:bg-signal hover:text-ink',
                    ]"
                    :disabled="form.processing"
                >
                    <LogIn class="size-4" />
                    {{ form.processing ? 'Transmitting...' : 'Press to Transmit' }}
                </Button>
            </div>
        </form>

        <!-- Register link -->
        <p class="mt-6 border-t border-border pt-4 text-center text-sm text-muted-foreground">
            Not licensed?
            <Link
                :href="route('register')"
                class="rounded-md font-semibold text-brand underline hover:text-brand/80 focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2"
            >
                Register your callsign
            </Link>
        </p>
    </GuestLayout>
</template>
```

- [ ] **Step 3: Verify build**

Run: `npm run build`
Expected: Build completes without errors

- [ ] **Step 4: Commit**

```bash
git add resources/js/Pages/Auth/Login.vue
git commit -m "feat: redesign login page with ham radio control panel theme"
```

---

## Task 5: Visual Verification

**Files:** None (browser verification)

- [ ] **Step 1: Start dev server and visit login page**

Ensure the Laravel dev server is running on `http://localhost:8000`

Visit: `http://localhost:8000/login` in an incognito/private window

- [ ] **Step 2: Verify visual elements**

Checklist:
- [ ] Background has subtle grid pattern
- [ ] Card has machined panel look (dark bg, subtle border, inner shadow)
- [ ] Signal meter appears below logo with 7 animated bars
- [ ] Heading reads "Net Control Access" in uppercase, wide tracking
- [ ] Input labels are monospace, uppercase, signal gold color
- [ ] Input fields have radio/key icons on the left
- [ ] Input fields have dark background
- [ ] Checkbox label reads "Keep session active"
- [ ] Forgot link reads "Forgot passcode?"
- [ ] Button reads "Press to Transmit" with LogIn icon
- [ ] Button hover changes to signal gold
- [ ] Button active has pressed-in effect
- [ ] Register link reads "Not licensed? Register your callsign"
- [ ] All text is readable and contrast is good
- [ ] No console errors

- [ ] **Step 3: Test form functionality**

Enter credentials and submit:
- Email: `admin@dx3ars.test`
- Password: `password`

Expected: Form submits successfully, redirects to dashboard

- [ ] **Step 4: Test dark/light theme toggle**

Click the theme toggle in the top-right.
Expected: Theme switches, all elements remain readable and styled correctly.

- [ ] **Step 5: Final commit**

```bash
git add -A
git commit -m "feat: ham radio control panel login complete"
```

---

## Spec Coverage Check

| Spec Requirement | Task |
|------------------|------|
| Panel color tokens (`--panel-bg`, `--panel-border`, etc.) | Task 1 |
| Signal meter animation keyframes | Task 1 |
| Background waveform pattern | Task 1 |
| SignalMeter component (7 bars, green/yellow/red) | Task 2 |
| GuestLayout card shell redesign | Task 3 |
| Input labels: monospace, uppercase, signal gold | Task 4 |
| Input icons: Radio, KeyRound | Task 4 |
| Terminology: "Callsign / Email", "Passcode", "Keep session active" | Task 4 |
| PTT button: "Press to Transmit", hover gold, active pressed | Task 4 |
| Register link text | Task 4 |
| Page heading: "Net Control Access" | Task 4 |
| Accessibility: `aria-hidden` on decorative elements | Tasks 2, 3 |
| Reduced motion support | Task 1 |

---

## Placeholder Scan

- [x] No "TBD", "TODO", or "implement later"
- [x] All code blocks contain complete, copy-pasteable code
- [x] All file paths are exact
- [x] All commands have expected outputs
- [x] No vague instructions like "add appropriate styling"

---

## Type Consistency Check

- [x] CSS custom property names consistent: `--panel-bg`, `--panel-border`, `--panel-inset`, `--display-glow`, `--readout-text`
- [x] Component name consistent: `SignalMeter`
- [x] Icon names consistent: `Radio`, `KeyRound`, `LogIn`
- [x] Class names consistent: `control-panel-bg`, `signal-bar`, `ptt-button`
