# Netcall Logger — Design Doc

**Date:** 2026-08-10
**Status:** Approved
**Project:** DX3ARS Netcall Logger (Laravel + Vue SPA)

## Overview

A web app that replaces the DX3ARS Google Sheets netcall logger ("DX3ARS APP"). Club members register (with admin approval), controllers run live netcall sessions from a split-screen console — callsign search on the left, live session log on the right — mirroring the existing spreadsheet workflow exactly.

## Background: Existing Spreadsheet

The current system is a Google Sheet with:

- **DX3ARS FORM** — the interface: search box (F6), auto-filled details (callsign/name/group/location), NEW ENTRY fields, action buttons (Submit / Add Data / Add + Submit / Clear), time-date stamp. Header: "DX3ARS NETCALL · 145.620 Mhz".
- **DATABASE** — ~1,000 rows of shared info: `CALLSIGN, NAME, LOCATION, GROUP AFFILIATION`.
- **NETCALL** — master log of all check-ins: `CALLSIGN, NAME, LOCATION, GROUP, ✓` (✓ = controller's acknowledgment).
- **Per-date session sheets** (e.g., `03/31/23@8PM`) — one sheet per net session with the same columns.

Apps Script behaviors to replicate:
- **Submit** → copies searched callsign's details to NETCALL + adds ✓
- **Add Data** → saves NEW ENTRY to DATABASE only
- **Add + Submit** → saves NEW ENTRY to DATABASE and NETCALL + adds ✓
- **Clear** → clears search box and new entry fields

## Decisions (from brainstorming)

| Topic | Decision |
|-------|----------|
| Users | Club members; anyone can register; **admin approval required** (pending → approved/rejected) |
| Usage | All approved users can use the app freely |
| Sessions | Session-based: controller starts a netcall (name, frequency, start time auto), stations check in, end archives it |
| Archive | Sessions stay **editable** after END NETCALL |
| Unknown callsign | "Not found + quick-add" — one click adds to database AND logs into session |
| ✓ column | Controller's acknowledgment tag — manual toggle per row |
| UI (live) | **Split screen: 1/2 form left, 1/2 live log table right** (approved via mockup) |
| Session setup | Structured fields: name, frequency, notes; start time auto-recorded |
| Duplicate check-in | Warn ("already in log at 20:01") but **allow** logging anyway |
| Registration | Full profile: callsign, name, location, group affiliation, email, password |
| Home | Session list + big "START NETCALL" button; past sessions clickable |
| Export | CSV/Excel export AND print-friendly view |
| Scope | Single club (DX3ARS); stations from other groups still check in with their affiliation shown |
| Migration | Import DATABASE only (~1,000 entries); old logs stay in the spreadsheet |
| Admin | Approve/reject users; edit/delete database entries; manage sessions |

## Architecture

```
┌─────────────────────────────────────────────┐
│  Laravel 12 (backend)                       │
│  • Auth: Breeze (login/register)            │
│  • Inertia.js bridge                        │
│  • MySQL/MariaDB database                   │
│  • Migrations + seeders (import command)    │
├─────────────────────────────────────────────┤
│  Vue 3 SPA (frontend)                       │
│  • Inertia + Vue Router                     │
│  • Pinia (session state during live net)    │
│  • Tailwind CSS                             │
│  • Axios for API calls (search, check-ins)  │
└─────────────────────────────────────────────┘
```

- All pages are Inertia-rendered Vue components
- Live console talks to JSON endpoints; session log updates via polling (~5s; sufficient since typically one writer)

## Data Model

```
users
  id, name, email, password, callsign, location, group_affiliation
  role (admin | user), status (pending | approved | rejected)

database_entries        ← the shared callsign database (from sheet)
  id, callsign (unique), name, location, group_affiliation, created_by

sessions                ← netcall sessions
  id, name, frequency, started_at, ended_at (nullable), notes, created_by

checkins                ← each station check-in in a session
  id, session_id, database_entry_id (nullable), callsign, name,
  location, group_affiliation, acknowledged (bool), checked_in_at

netcall_logs            ← the master NETCALL log (all check-ins ever)
  id, session_id, database_entry_id, callsign, name, location,
  group_affiliation, acknowledged, checked_in_at
```

Design notes:
- `checkins` mirrors the date sheets; `netcall_logs` mirrors the NETCALL tab (master history)
- Unknown callsigns: checkin row still stores raw callsign/name/location so the log is complete
- `acknowledged` = the ✓ toggle
- History is **snapshotted** per check-in: editing/deleting a database entry never rewrites old check-ins (required for editable archive)

## Screens

1. **Auth pages** (Breeze) — login, register (full profile), password reset
2. **Dashboard** (`/`) — session list (date, name, frequency, station count) + **START NETCALL**; unapproved users see a pending notice
3. **Start Netcall** — modal/form: name (prefilled "DX3ARS NET"), frequency (prefilled "145.620"), notes
4. **Live console** (`/sessions/{id}`) — split screen:
   - Left: callsign search → auto-filled details card → LOG CHECK-IN → duplicate warning → NEW ENTRY quick-add ("Add to DB + Log" / "Add to DB only")
   - Right: live log table with ✓ toggle per row, timestamps, live update via polling
   - END NETCALL button; session remains editable after close; CSV export + print
5. **Session archive** — same log view (editable), export/print
6. **Database management** — searchable table; admin add/edit/delete
7. **Admin area** — pending registrations (approve/reject), user list, role management

## Data Flow: Check-In (critical path)

1. Controller types callsign → debounced `GET /api/stations/search?q=...` → matches shown
2. Details card fills from database entry
3. **LOG CHECK-IN** → `POST /api/sessions/{id}/checkins`:
   - Duplicate in session → returns warning flag; UI shows "already in log at 20:01 — log anyway?" → confirm → row created
   - Creates `checkins` row + `netcall_logs` row, timestamped
4. Row appears in right log; controller clicks ✓ to acknowledge
5. Unknown callsign → NEW ENTRY panel → "Add to DB + Log" creates database entry + checkin in one transaction

## Error Handling

- Inline Vue form validation errors
- Duplicate callsign in database (new entry) → inline error, no duplicates
- Session ended → API rejects new check-ins with clear message; reopen allowed for edits

## Testing

- Pest/PHPUnit: auth approval flow, check-in logic (duplicate warning, unknown callsign), database CRUD, session start/end
- Vue component tests: console search, duplicate warning UI
- Manual smoke test of live console flow

## Data Migration

Artisan command (`php artisan netcall:import-database`) reads the DATABASE sheet (CSV export or direct API) and imports ~1,000 entries. Run once after setup.
