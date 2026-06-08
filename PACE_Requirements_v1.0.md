# PACE — Planning And Capacity Engine
## Requirements Document v1.0
**Status**: Final
**Last Updated**: June 2026
**Author**: Jerome Cracco (with Claude AI)

---

## 1. Executive Summary

| | |
|---|---|
| **Problem** | Sprint capacity planning relies on static velocity averages that ignore actual team availability — PTO, holidays, focus time — leading to over-commitment or under-delivery |
| **Solution** | Web app hosted on existing PHP/MySQL server that calculates realistic sprint capacity from team availability and normalizes historical velocity to availability |
| **Leading** | Jerome Cracco, assisted by Claude AI |

---

## 2. Use Case

One of the harder parts of sprint planning is getting capacity right. JIRA's insights tool shows an average velocity based on the last N sprints, but it doesn't account for actual team availability — holidays, PTO, or reduced focus time all affect what the team can realistically commit to.

PACE closes that gap by:
- Maintaining a live team availability table per sprint, accounting for PTO, holidays, and focus %
- Normalizing historical velocity to availability to derive a realistic capacity ceiling
- Giving team members a simple way to update their own availability before planning

---

## 3. Overall Flow

1. User creates a team and configures sprint settings
2. Before each sprint planning, user (or team members via shared link) updates the availability table with PTO, holidays, and focus %
3. PACE calculates team availability % and a normalized capacity ceiling for the sprint
4. User starts the sprint, locking availability and capacity in the database
5. After the sprint, user closes it and enters actual velocity
6. Historical data accumulates, improving capacity estimates over time

---

## 4. Authentication & User Management

- Login required to access any write functionality
- Two roles: **user** (full access to their teams) and **teammember** (availability edit only, via shared link)
- First admin user created manually in the database
- Admin accesses a hidden (unlisted) page to create additional users (username + password)
- Authenticated user session is persistent — no re-authentication required for an extended period (duration set in configuration, consistent with other apps in the suite)
- Self-registration: deferred to a future version
- Demo mode available at a specific subdomain (see section 9)

### Team Member Access
- Each team has an auto-generated readable password (e.g. `blue-fox-42`) created at team creation
- Password displayed in team settings, copyable
- Shared as a link + password combination — team members open the link and enter the password to access their team page
- **Regenerate** button in team settings creates a new password instantly, invalidating the old one — handles departed team members
- Team members see the full team page (header, sprint tab, availability tab) but cannot start or close sprints

---

## 5. Team List Page

After login, the user sees their teams displayed as cards. Each card shows:
- Team name
- Current sprint name
- Team availability % for the sprint in planning

Actions per card:
- Open team
- Delete team (requires typing `DELETE` in a confirmation modal)

Button to create a new team.

---

## 6. Creating a Team

A modal collects the following:

### 6.1 Required Fields
- **Team name**
- **Sprint duration** (in weeks)

### 6.2 Optional Fields
- Team link 1 (e.g. JIRA backlog URL) + link text
- Team link 2 (e.g. Confluence team page) + link text
- **Sprint cadence start date** — date of the very first sprint for this team. Required only if sprint dates are to be displayed alongside sprint names. If not provided, sprint names are shown without dates.

### 6.3 Sprint Naming

**Sprint name format options:**
- Prefix — default: `Sprint`
- Include year: yes / no
  - Year format: `yy` or `yyyy`
- Sprint number format: `x` (no leading zero) or `xx` (leading zero)

**Example formats:**
- `Sprint 7` — no year, no leading zero
- `Sprint 07` — no year, with leading zero
- `Sprint 2026.7` — year yyyy, no leading zero
- `Sprint 2026.07` — year yyyy, with leading zero

**Year rollover:** When using year + increment, the sprint number resets to 01 when the year changes. Auto-calculated from cadence start date and sprint duration when dates are configured.

**Preview** of sprint naming shown live in the modal (not a user input).

### 6.4 Planning Starting Sprint
Dropdown auto-populated with sprint names. User selects the first sprint to track in PACE for this team.

### 6.5 Velocity Average Window
- Default: last 5 completed sprints
- User can override to use all completed sprints or a custom number
- Stored in team settings

---

## 7. Team Page

### 7.1 Page Header
- Page title: team name
- Subtitle: team links (if provided) with link texts, or plain URL if no link text

### 7.2 Tabs
Two tabs: **Sprints** | **Availability**

---

### 7.3 Sprints Tab

#### Sprint Table

Columns:

| Sprint Dates | Sprint | Availability % | Capacity | Planned Points | Velocity | Completion |
|---|---|---|---|---|---|---|

- **Sprint Dates**: shown only if cadence start date is configured
- **Availability %**: team availability for that sprint
- **Capacity**: calculated capacity ceiling for that sprint
- **Planned Points**: actual story points committed at sprint start
- **Velocity**: story points delivered at sprint close
- **Completion**: Velocity ÷ Planned Points

Ordered: To Be Planned → In Progress (oldest first) → Completed (most recent first)

#### Sprint States

| State | Description | Available Actions |
|---|---|---|
| **To Be Planned** | Next sprint, not yet started | Start Sprint (see below) |
| **In Progress** | Sprint started, not yet closed | Close Sprint (see below) |
| **Completed** | Sprint closed, all values saved | None |

There is always exactly one **To Be Planned** row. There is no minimum number of In Progress sprints — zero is valid.

**Start Sprint**: Button on the To Be Planned row. Opens a modal asking the user to enter Planned Points. On save:
- Row becomes In Progress; Availability % and Capacity are locked in the database
- A new To Be Planned row is created for the following sprint with live availability and capacity

**Close Sprint**: Button on an In Progress row. Opens a modal asking the user to enter Velocity. On save:
- Row becomes Completed; Completion ratio is calculated and saved

#### Concurrency Rules
- Maximum 2 sprints In Progress at the same time
- Start Sprint button is greyed out (with tooltip) when 2 sprints are already In Progress
- If 2 sprints are In Progress, Close Sprint is only available on the older one

#### Low Availability Warning
If Availability % for the To Be Planned sprint falls below 50%, a visual warning is shown on that row. No automatic adjustment — the user decides how to handle it.

---

### 7.4 Availability Tab

#### Sprint Context Bar
Displayed above the availability table:
- Sprint name currently in planning
- Sprint business days: `sprint duration in weeks × 5` — the baseline, always calculated on usual business days regardless of holidays
- Holidays input: number of company-wide holidays during the sprint. Auto-fills the Holidays cell for all team members. Individual cells remain editable to allow per-person overrides (e.g. different office locations with different public holidays)
- Current sprint business days: `sprint business days − holidays`, displayed as a running total (e.g. Sprint business days: 10 — Holidays: 2 — Current sprint business days: 8)

#### Availability Table

| Team Member | Role | Holidays | PTOs | Focus % | Notes |
|---|---|---|---|---|---|

- **Holidays** and **PTOs**: dropdowns with 0.5-day increments, from 0 to the total sprint business days (e.g. 0, 0.5, 1 … 10 for a 2-week sprint). The sum of Holidays + PTOs for a team member cannot exceed the current sprint business days — dropdowns update dynamically to enforce this cap as values are entered.
- **Focus %**: percentage of available time dedicated to sprint work (accounts for meetings, admin, etc.)
- **Role** dropdown: pre-filled with Developer and QA. An "Other" option lets the user add custom roles.
- All cells editable by authenticated user and by team member (via shared link)
- Add row (add team member) and delete row (remove team member): authenticated user only
- Team member names and roles are persistent across sprints

#### Calculating Values

**Baseline (100% availability):**
`sprint business days = sprint duration in weeks × 5`

This baseline never changes regardless of holidays. A sprint with 2 days of company holidays still has a baseline of 10 business days for a 2-week sprint — the team is simply not at 100% availability that sprint.

**Team member availability (days):**
`(sprint business days − Holidays − PTOs) × Focus %`

**Team Availability %:**
`sum of all team member availability (days) ÷ (sprint business days × number of team members)`

**Calculated Capacity:**
1. For each completed sprint, compute normalized velocity on load: `Sprint Velocity ÷ Team Availability %` (what velocity would have been at 100% availability — not stored, derived at runtime)
2. Average the normalized velocity over the configured window (default: last 5 completed sprints)
3. Multiply by current sprint's Team Availability %: `average normalized velocity × Team Availability %`

Completion ratio is similarly computed on load: `Velocity ÷ Planned Points` — not stored separately.

Team Availability % and Calculated Capacity on the To Be Planned sprint row update live whenever the availability table is changed. Both are locked in the database when the sprint is started.

---

## 8. Editing Team Settings

Full edit available via a settings link on the team page — opens the same modal as team creation, all fields editable.

Password management (in settings):
- Current team member password displayed (copyable)
- Regenerate button creates a new password and invalidates the previous one

---

## 9. Deleting a Team

Available from the team list page. A delete control on the team card opens a confirmation modal requiring the user to type `DELETE`. Cascades to all sprint rows and availability data for that team.

---

## 10. Demo Mode

Accessible at a specific URL.

- User is automatically logged in as demo/demo
- Single default team displayed — no team list, no team creation, no logout button
- All changes stored in local storage only — not persisted to the database

**Default demo team:**

| Setting | Value |
|---|---|
| Team name | Team Calypso |
| Link 1 | example.com/team — Team page |
| Sprint prefix | Sprint |
| Include year | Yes, `yy` |
| Number format | `xx` (leading zero) |
| Sprint cadence start | First Monday of the current year (dynamic) |
| Sprint duration | 2 weeks |
| Starting sprint | Sprint 3 of the current year |

4 completed sprints with realistic capacity, availability, and velocity numbers.

Availability table: 4 Developers and 2 QA with realistic PTOs and focus percentages.

---

## 11. Technical Notes

- **Stack**: PHP + MySQL (hosted on cracco.ch)
- **Auth**: Standard PHP sessions for user login; single password (no username) for team member access
- **Session persistence**: Authenticated user session persists across browser sessions for a configurable duration — no re-authentication required within that period
- **Demo mode**: Local storage only, no DB writes; served from a specific URL
- **Look and feel**: Consistent with CATS and RAFT — same UI architecture, CSS conventions, and dark/light theme toggle
- **Team member links**: Direct bookmarkable URLs per team; password entered on arrival
- **File structure**: Credentials and non-public files stored in a private folder outside the public web root

---

## 12. Out of Scope (Deferred)

| Feature | Version |
|---|---|
| Editing past sprint rows | Soon |
| Self-registration | Future |
| Per-location holiday calendars | Future |
| Email notifications | Future |
| Export to PDF/Excel | Future |
