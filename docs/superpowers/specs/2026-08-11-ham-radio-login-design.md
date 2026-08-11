# Ham Radio Control Panel Login — Design Spec

**Date:** 2026-08-11  
**Project:** Netcall Logger (DX3ARS)  
**Scope:** Redesign the `/login` page with a modern ham radio "control panel" aesthetic  
**Status:** Approved — ready for implementation

---

## 1. Overview

The current login page is a generic dark-themed form. This redesign transforms it into a **modern radio transceiver control panel** — dark, machined, purposeful. The user should feel like they're powering up a piece of radio equipment to access the net.

**Tech stack:** Laravel + Vue 3 + Inertia + Tailwind CSS v4 + shadcn-vue

---

## 2. Design Principles

1. **Equipment metaphor** — Every element should feel like part of a radio interface
2. **Readability first** — Thematic but never at the expense of usability
3. **Subtle depth** — Machined panels, inner shadows, glows — not flat design
4. **Consistent tokens** — Build on existing brand colors (brand blue, signal gold)

---

## 3. Color Palette

| Token | OKLCH Value | Hex Approx | Usage |
|-------|-------------|------------|-------|
| `--panel-bg` | `oklch(0.18 0.02 264)` | `#1a1a2e` | Card background |
| `--panel-border` | `oklch(0.25 0.01 264)` | `#252538` | Card bezel edge |
| `--panel-inset` | `oklch(0.12 0.01 264)` | `#0f0f1a` | Inner shadow for machined depth |
| `--display-glow` | `oklch(0.82 0.17 79 / 0.15)` | `rgba(255,182,7,0.15)` | Input focus glow |
| `--ptt-active` | `oklch(0.82 0.17 79)` | `#FFB607` | Button hover/active (signal gold) |
| `--ptt-idle` | `oklch(0.3768 0.2429 266)` | `#1012BF` | Button default (brand blue) |
| `--readout-text` | `oklch(0.82 0.17 79)` | `#FFB607` | Monospace labels |
| `--signal-green` | `oklch(0.69 0.21 143)` | `#2CBB2B` | Success/online indicator |
| `--warning-red` | `oklch(0.58 0.24 29)` | `#E90101` | Error/warning indicator |

**Note:** These are new tokens. Existing `--color-brand`, `--color-signal`, `--color-danger`, `--color-online` from `app.css` should be reused where they match.

---

## 4. Layout Structure

```
┌─────────────────────────────────────────────┐
│  [Theme Toggle]                               │
│                                               │
│           ┌─────────┐                       │
│           │ DX3ARS  │  ← ApplicationLogo    │
│           │  Logo   │                       │
│           └─────────┘                       │
│      ▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓      │
│      │  SignalMeter (decorative)  │          │
│      ▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓      │
│                                               │
│    ┌─────────────────────────────────┐        │
│    │  ◉ CALLSIGN / EMAIL            │        │
│    └─────────────────────────────────┘        │
│                                               │
│    ┌─────────────────────────────────┐        │
│    │  ◉ PASSCODE                     │        │
│    └─────────────────────────────────┘        │
│                                               │
│    [✓] Keep session active                    │
│                [Forgot passcode?] →           │
│                                               │
│    ┌─────────────────────────────────┐        │
│    │  ▶ PRESS TO TRANSMIT (LOGIN)    │        │
│    └─────────────────────────────────┘        │
│                                               │
│    ───────────────────────────────────────    │
│    Not licensed? [Register your callsign]     │
│                                               │
└─────────────────────────────────────────────┘
```

**Card sizing:** `sm:max-w-lg` (up from current `sm:max-w-md`)

---

## 5. Component Details

### 5.1 GuestLayout.vue (Control Panel Shell)

**Background:**
- Keep existing dark page background
- Add a **subtle waveform grid pattern** at ~3% opacity as a CSS background
- Add a soft radial gradient `from-primary/5` centered behind the card

**Card styling:**
- Background: `--panel-bg`
- Border: `1px solid --panel-border`
- Inner shadow: `inset 0 1px 2px --panel-inset`
- Border radius: `0.75rem`
- **No drop shadow** — panels are mounted, not floating
- Padding: `px-8 py-6` (slightly more horizontal padding)

**SignalMeter decoration:**
- Positioned between the logo and the form
- 7 vertical bars, 4px wide, 20px tall, 2px gap
- Colors: green (bottom 3), yellow (middle 2), red (top 2)
- On mount: bars animate height from 0 to full sequentially (CSS animation, ~1s total)
- Purely decorative, no functional purpose

### 5.2 Login.vue (Form Controls)

**Input labels:**
- Font: `font-mono`, `text-xs`, `uppercase`, `tracking-wider`
- Color: `--readout-text` (signal gold)
- "Email" → "Callsign / Email"
- "Password" → "Passcode"

**Input fields:**
- Add left icon: `Radio` or `Antenna` from `@lucide/vue`
- Icon color: `muted-foreground`
- Focus state: border transitions to signal gold, subtle inner glow `box-shadow: inset 0 0 8px --display-glow`
- Background: slightly darker than card (`--panel-inset` or `oklch(0.14 0.01 264)`)

**Checkbox:**
- Label: "Keep session active" (was "Remember me")

**Forgot password link:**
- Text: "Forgot passcode?" (was "Forgot your password?")

**Submit button (PTT style):**
- Text: "Press to Transmit" with `LogIn` icon
- Default: brand blue background, white text
- Hover: signal gold background, dark text, `scale(1.02)`
- Active/pressed: darker gold, inset shadow
- Loading: text changes to "Transmitting..." with a subtle pulse
- Font: `Space Grotesk`, `font-medium`, `uppercase`, `tracking-wide`

**Register link:**
- Text: "Not licensed? Register your callsign" (was "Not a member yet? Register your callsign")

### 5.3 Typography Summary

| Element | Font | Style |
|---------|------|-------|
| Page heading | `Space Grotesk` | `text-2xl`, `font-semibold`, `uppercase`, `tracking-widest` |
| Input labels | `Inter` (monospace) | `font-mono`, `text-xs`, `uppercase`, `tracking-wider` |
| Input values | `Inter` | Regular body |
| Button | `Space Grotesk` | `font-medium`, `uppercase`, `tracking-wide` |
| Helper text | `Inter` | `text-sm`, `text-muted-foreground` |

---

## 6. Animations & Interactions

| Interaction | Animation | Duration |
|-------------|-----------|----------|
| Signal meter bars mount | Height 0 → full, staggered 100ms each | ~1s total |
| Input focus | Border color + inner glow fade in | 200ms ease |
| Button hover | Background color + scale(1.02) | 150ms ease |
| Button active | Inset shadow + scale(0.98) | 100ms ease |
| Button loading | Subtle opacity pulse | 1.5s infinite |
| Error state | Border flash red + shake (optional) | 300ms |

All animations use CSS transitions/keyframes — no JS animation libraries needed.

---

## 7. Files to Modify

| File | Change Type | Description |
|------|-------------|-------------|
| `resources/js/Layouts/GuestLayout.vue` | Major | Card shell, background pattern, SignalMeter component |
| `resources/js/Pages/Auth/Login.vue` | Major | Form labels, icons, button styling, terminology |
| `resources/css/app.css` | Minor | New CSS custom properties for panel colors, keyframe animations |

---

## 8. Accessibility

- All decorative elements (`SignalMeter`, background pattern) must have `aria-hidden="true"`
- Focus states must be clearly visible (signal gold ring)
- Color contrast: All text must meet WCAG AA (4.5:1 for normal text, 3:1 for large text)
- The "Press to Transmit" button must still clearly communicate "Log in" function — the icon and context help, but the action is unambiguous
- Respect `prefers-reduced-motion`: disable SignalMeter animation and background pattern for users who prefer reduced motion

---

## 9. Out of Scope

- Register page, Forgot Password page, Reset Password page (can apply same theme later)
- Dashboard/session pages (separate design effort)
- Sound effects (no audio)
- Complex canvas animations (keep it CSS-only)

---

## 10. Open Questions

None — design approved by user on 2026-08-11.
