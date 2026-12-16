# PACE — Planning And Capacity Engine

A self-hosted sprint capacity planning tool for project managers. Calculates realistic sprint capacity from actual team availability — accounting for PTO, holidays, and focus time — and uses normalized historical velocity to project a reliable commitment ceiling.

**[Live Demo →](https://demo.cracco.ch/pace?src=github)** — demo / demo

---

## Why I Built This

JIRA's velocity average ignores team availability. A sprint with three people on PTO and a holiday week is not the same as a full-strength sprint, but JIRA will suggest the same number regardless. Consistently over-committing erodes trust with stakeholders and demoralizes teams.

PACE closes that gap by calculating capacity from the ground up each sprint: who is available, for how many days, at what focus percentage. It then normalizes historical velocity to a 100% availability baseline and scales it to the current sprint's actual availability.

---

## How It Works

For each sprint, PACE asks:

1. **Who is available?** — Each team member's working days minus holidays and PTO, adjusted by their focus percentage
2. **What is the team's availability %?** — The ratio of actual available member-days to the theoretical maximum (everyone at 100%)
3. **What is the capacity ceiling?** — Historical velocities are normalized to 100% availability, averaged, then scaled back to the current sprint's availability

This gives a number the team can commit to with confidence — not an average that ignores reality.

---

## Features

- **Team-based** — create multiple teams, each with its own sprint settings and member roster
- **Availability table** — per-member holidays, PTO, and focus % with 0.5-day precision
- **Sprint context bar** — sprint business days, holidays input, working days, live availability % and capacity ceiling
- **Sprint table** — to plan → in progress → completed, with Start and Close sprint actions
- **Concurrency rules** — max 2 sprints in progress; oldest must close before next can start
- **Capacity locks** — availability and capacity are locked to the database on sprint start
- **Low availability warning** — visual flag when team availability drops below 50%
- **Team member access** — share a password-protected link with team members so they can update their own availability before planning
- **Jira integration (optional)** — connect a team to its Jira board to bring in sprints, points and status instead of typing them
- **Phone and tablet layout** — sprint and availability tables become cards on small screens
- **Velocity window** — configurable (default: last 5 sprints) with option to use all history
- **Hash-based routing** — back/forward buttons work correctly; team URLs are bookmarkable; no server rewrite rules needed
- **Demo mode** — same codebase, in-memory data, resets on tab close

---

## Jira Integration

Optional, per team. Choose **Connect to Jira** when creating a team, then enter your Jira Cloud domain, email, [API token](https://id.atlassian.com/manage-profile/security/api-tokens) and board ID. An existing manual team can't be switched to Jira.

The team owner clicks **Sync from Jira** to update the sprints:

| Jira sprint | In PACE | What is updated |
|---|---|---|
| Future | To plan | Planned points, refreshed on every sync |
| Active | In progress | Planned points; availability and capacity are locked |
| Closed | Completed | Velocity: points done when PACE syncs |

- **Read-only** — PACE never changes anything in Jira
- **History** — the first sync imports the last 5, 10, 20 or all closed sprints. Later syncs add any sprint closed since
- **Estimated availability** — sprints PACE didn't see before they started use 80% availability
- **Token storage** — the API token is encrypted in the database and never sent back to the browser

Points are read at the time of the sync, so sync when a sprint starts and when it ends for the most accurate numbers.

---

## Tech Stack

| Layer | Technology |
|---|---|
| Frontend | React 18 (CDN + Babel standalone, no build step) |
| Backend | PHP 8, PDO |
| Database | MySQL / MariaDB |
| Hosting | Shared hosting (Plesk) |
| Auth | bcrypt password hash, session-based, configurable persistence |

No npm, no webpack, no framework — intentional. Runs on any shared PHP host with zero build tooling.

---

## Project Structure

```
PACE/
├── public-frontend/               # Web root
│   ├── index.php                  # Single page app shell
│   ├── api.php                    # REST-ish API (all CRUD)
│   ├── admin.php                  # Hidden user management page
│   ├── style.css                  # Styles (dark + light theme)
│   ├── mock-api.js                # Demo mode: in-memory data, API override
│   └── bootstrap.example.php     # Copy to bootstrap.php, set PRIVATE_PATH
│
├── private-backend/               # Above web root (never web-accessible)
│   ├── config.example.php         # Configuration template → copy to config.php
│   ├── words.example.php          # Password word lists template → copy to words.php
│   ├── jira.php                   # Jira API calls and token encryption
│   ├── setup.sql                  # Database schema (fresh install)
│   └── migrate_v2_jira.sql        # Migration: v1 → v2 (if upgrading)
│
├── .gitignore
├── LICENSE
└── README.md
```

---

## Setup (self-hosting)

> The demo at the link above requires no setup.

**1. Database**

Create a database and user, then run `private-backend/setup.sql` in phpMyAdmin.

```sql
CREATE DATABASE pace_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'pace_user'@'localhost' IDENTIFIED BY 'your_password';
GRANT ALL PRIVILEGES ON pace_db.* TO 'pace_user'@'localhost';
```

**2. Configuration**

Copy `private-backend/config.example.php` to `config.php` in the same folder and fill in your values — DB credentials, demo domain, admin token, session name, and the key that encrypts Jira API tokens (`JIRA_ENCRYPTION_KEY`). Don't change that key once teams are connected to Jira, or their saved tokens stop working.

**3. Word lists**

Copy `private-backend/words.example.php` to `words.php` in the same folder. Edit the adjective and noun lists if you want to customize the generated team passwords.

**4. Bootstrap**

Copy `public-frontend/bootstrap.example.php` to `bootstrap.php` and set `PRIVATE_PATH` to the absolute path of your `private-backend/` directory.

**5. First user**

Visit `/pace/admin.php?token=YOUR_ADMIN_TOKEN` to create your first user. The admin token is set in `config.php`.

To generate a bcrypt hash manually:
```php
<?php echo password_hash('your_password', PASSWORD_DEFAULT);
```

**6. Deploy**

- Upload `private-backend/` above your web root
- Upload `public-frontend/` contents to your web root (e.g. `/pace/`)
- Confirm `bootstrap.php` points to the correct `PRIVATE_PATH`
- No URL rewrite rules needed — PACE uses hash-based routing (`/#/team/abc123`)

---

## Upgrading from v1 to v2

Follow this order, because the v2 code needs the new database columns:

1. Back up your database
2. Run `private-backend/migrate_v2_jira.sql` once. Don't run it on a fresh install: `setup.sql` already includes these columns
3. Add `JIRA_ENCRYPTION_KEY` to your `config.php` (see `config.example.php`)
4. Upload the new files, including `private-backend/jira.php`. Keep your own `config.php`, `words.php` and `bootstrap.php`
5. In `bootstrap.php`, add this line after the one that loads `words.php`:
   ```php
   require_once PRIVATE_PATH . 'jira.php';
   ```

---

## Demo Mode

Same codebase, hostname-based detection:

```php
$IS_DEMO = strpos($_SERVER['HTTP_HOST'], IS_DEMO_DOMAIN) !== false;
```

When demo mode is active:
- `mock-api.js` loads and overrides all API calls
- Data is served from an in-memory JavaScript dataset (Team Calypso with 4 developers, 2 QA, 4 completed sprints)
- Changes persist in `sessionStorage` — survive refresh, reset on tab close
- An amber banner identifies the demo
- Login with `demo / demo`

---

## Related Tools

PACE is the third tool in this suite:

- [CATS](https://github.com/jcracco/cats) — Candidate Application Tracking System
- [RAFT](https://github.com/jcracco/raft) — Range And Forecasting Tool (initiative-level delivery forecasting)
- **PACE** — Planning And Capacity Engine (sprint-level capacity planning)

---

## Author

**Jerome Cracco** — Technical Program Manager / Senior Product Owner  
[LinkedIn](https://www.linkedin.com/in/jeromecracco/) · Boston, MA