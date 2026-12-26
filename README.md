<div align="center">

<img src="docs/logo.svg" width="88" height="88" alt="Kanso logo">

# Kanso

A task manager for small teams, in the spirit of Linear.<br>
Plain PHP and MySQL. No framework, no build step.

[![CI](https://github.com/martian56/kanso/actions/workflows/ci.yml/badge.svg)](https://github.com/martian56/kanso/actions/workflows/ci.yml)
[![Deploy](https://github.com/martian56/kanso/actions/workflows/deploy.yml/badge.svg)](https://github.com/martian56/kanso/actions/workflows/deploy.yml)
[![Live](https://img.shields.io/website?url=https%3A%2F%2Fkanso.ufazien.com%2F%3Fr%3Dlogin&label=kanso.ufazien.com&up_message=online&down_message=offline)](https://kanso.ufazien.com)
<br>
![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)
![MySQL 8](https://img.shields.io/badge/MySQL-8-4479A1?logo=mysql&logoColor=white)
![jQuery](https://img.shields.io/badge/jQuery-3.7-0769AD?logo=jquery&logoColor=white)
![Chart.js](https://img.shields.io/badge/Chart.js-4.4-FF6384?logo=chartdotjs&logoColor=white)
[![License: MIT](https://img.shields.io/badge/license-MIT-green)](LICENSE)

[**Open the live app**](https://kanso.ufazien.com) · [Features](#features) · [Run it locally](#running-it-locally) · [How it's built](#how-its-built)

<br>

<img src="docs/screenshots/issues.png" alt="Issue list grouped by status" width="100%">

</div>

## About

Kanso started as the To-Do List project for Back-End Web Programming 2 at UFAZ. A plain to-do list felt too small, so it grew into a proper issue tracker: workspaces you can invite people into, projects with their own issue keys (`STU-14`, `HOM-3`), a board, sub-issues, comments, an inbox and a reports page.

The rules of the course shaped how it's written. Everything is rendered on the server by PHP, every query is a prepared statement through mysqli, and filtering and statistics happen in SQL. JavaScript (jQuery and Chart.js) is only there to make the pages nicer to use and to draw the charts.

## Features

**Issues**
- List and board views, grouped by status, priority, project or assignee
- Filters for status, priority, label, project, assignee and due date, all done in SQL and kept in the URL so a filtered view can be shared
- Sub-issues with a progress counter on the parent
- Labels (many-to-many), priorities, due dates with overdue warnings, archive
- Comments and an activity log on every issue
- Inline editing from the row: change status, priority or assignee without opening the issue

**Teams**
- Workspaces with three roles: admin, member and viewer
- Invitations by email with a link that lasts 7 days; people who already have an account are added straight away
- One account can be in several workspaces and switch between them
- An inbox of what needs attention: overdue issues, issues due today and in the next three days

**Reports**
- Insights page with Chart.js: monthly created vs completed, issues by status, priority and label, completion rate and average cycle time
- Printable report and CSV export of the current filter

**Speed**
- Command palette on <kbd>Ctrl</kbd> <kbd>K</kbd>
- Linear-style shortcuts: <kbd>C</kbd> new issue, <kbd>G</kbd> <kbd>I</kbd> inbox, <kbd>G</kbd> <kbd>B</kbd> board, <kbd>G</kbd> <kbd>N</kbd> insights and so on
- Custom dropdowns, date pickers and confirm dialogs instead of the browser defaults

**Accounts and admin**
- Registration, login, logout and password reset by email (sent through a small SMTP client written for this project, since `mail()` is disabled on the host)
- A platform admin area for users, workspaces and the role/permission matrix

## Screenshots

<table>
  <tr>
    <td width="50%"><img src="docs/screenshots/board.png" alt="Board view"><p align="center"><sub>Board</sub></p></td>
    <td width="50%"><img src="docs/screenshots/issue.png" alt="Issue with sub-issues and comments"><p align="center"><sub>Issue with sub-issues and comments</sub></p></td>
  </tr>
  <tr>
    <td width="50%"><img src="docs/screenshots/insights.png" alt="Insights with charts"><p align="center"><sub>Insights</sub></p></td>
    <td width="50%"><img src="docs/screenshots/palette.png" alt="Command palette"><p align="center"><sub>Command palette</sub></p></td>
  </tr>
  <tr>
    <td colspan="2"><img src="docs/screenshots/dashboard.png" alt="Dashboard"><p align="center"><sub>Dashboard</sub></p></td>
  </tr>
</table>

## Running it locally

You need PHP 8.2 or newer with the `mysqli` and `mbstring` extensions, and a MySQL 8 server.

```bash
git clone https://github.com/martian56/kanso.git
cd kanso
cp .env.example .env
```

Create an empty database and a user for it, then put them in `.env`:

```sql
CREATE DATABASE kanso CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'kanso'@'localhost' IDENTIFIED BY 'choose-a-password';
GRANT ALL PRIVILEGES ON kanso.* TO 'kanso'@'localhost';
```

Build the tables and load a demo workspace, then start PHP's built-in server:

```bash
php bin/reset-db.php --force --demo
php -S 127.0.0.1:8100
```

Open http://127.0.0.1:8100 and log in as `demo@kanso.test` with the password `KansoDemo2026`. A second demo user, `leyla@kanso.test` / `KansoTeam2026`, is a member of the same workspace.

To open the platform admin with your own account, register first and then run:

```bash
php bin/make-superadmin.php you@example.com
```

Until `MAIL_USERNAME` and `MAIL_FROM_ADDRESS` are filled in, emails are written to `kanso-mail.log` in the system temp folder instead of being sent, which is enough for trying out password reset and invitations locally.

## How it's built

```
index.php            front controller, every page is ?r=route
src/
  Core/              App, Config (.env), Database (mysqli wrapper), Session, Csrf, View
  Http/              Router, Request, Response, HttpException
  Auth/              Auth, LoginThrottle, PasswordResetService
  Controller/        one controller per area, Admin/ for the platform admin
  Service/           IssueService, WorkspaceService, InvitationService
  Repository/        every SQL query lives here, one class per table
  Domain/            readonly classes: Issue, Project, Workspace, User, Role...
  Mail/              SmtpMailer, LogMailer, Message
  Support/           IssueFilter, Format, Icon, Avatar
views/               plain PHP templates with a layout and partials
assets/              CSS and the jQuery/Chart.js scripts
database/schema.sql  18 tables with seed data for statuses, priorities and roles
bin/                 reset-db, seed-demo, make-superadmin
tests/isolation.php  checks that workspaces can't see each other's data
```

Routing goes through `index.php?r=...` because the hosting's nginx has no rewrite to a front controller. The router maps a route to a controller method and checks access first: `guest`, `public`, or a permission like `issues.update` that comes from the user's role in the current workspace.

Controllers stay thin. They read the request, call a service or repository, and return a view or a redirect. Repositories take the workspace id as their first argument on every call, so a query can't forget to scope by workspace.

**Security**
- Prepared statements for every query, no string-built SQL
- `password_hash()` / `password_verify()`, and a session id regenerated on login
- CSRF token on every POST form
- Output escaped with `htmlspecialchars` in every template
- Login throttling: 5 attempts per email and 20 per IP in 15 minutes
- Reset and invitation tokens are stored hashed, expire, and can be used once
- Workspace isolation enforced by the database too: `issues` and `issue_labels` carry `workspace_id` with composite foreign keys, so an issue can't point at another workspace's project or label even if the PHP had a bug

## Database

18 tables. The core of it:

| Table | Purpose |
| --- | --- |
| `users` | accounts, with an `is_superadmin` flag |
| `workspaces`, `workspace_members` | tenants and who is in them, with a role |
| `workspace_invitations` | pending email invitations, hashed token |
| `projects`, `project_aliases` | belong to a workspace and give issues their key (`STU`); old keys keep redirecting after a rename |
| `issues` | number per project, status, priority, assignee, parent issue, due date |
| `labels`, `issue_labels` | many-to-many between issues and labels |
| `statuses`, `priorities` | fixed lookup tables |
| `comments`, `activities` | discussion and history on issues |
| `roles`, `permissions`, `role_permissions` | the access matrix |
| `password_resets`, `login_attempts` | reset tokens and throttling |

The full schema is in [`database/schema.sql`](database/schema.sql). Changes made after the first deployment are also kept in [`database/migrations/`](database/migrations), so an existing database can be updated without a reset: run each new file once, in order.

## Tests and CI

There are three test suites, written in plain PHP with no framework:

```bash
php tests/unit.php                          # no database needed
php tests/isolation.php                     # needs the database
php tests/http.php http://127.0.0.1:8100    # needs the app running with the demo data
```

- **unit.php** covers the parts that don't touch the database: `.env` parsing, the router (parameters, 405s, rejected paths), request parsing, issue filters (unknown or malicious values fall back to safe defaults, and SQL in the sort parameter never reaches `ORDER BY`), date labels and HTML escaping.
- **isolation.php** creates two workspaces with their own users, projects, labels and issues, then checks 27 ways one could leak into the other, down to the foreign keys that refuse cross-workspace rows. It cleans up after itself.
- **http.php** drives the running app like a browser: guests are redirected, POSTs without a valid CSRF token get a 419, wrong passwords and duplicate emails are refused, logins are throttled after 5 failures, a new account can't open the demo workspace's issues, issue titles with `<script>` are escaped, and an issue goes through creation, comments, CSV export, archive and delete.

[GitHub Actions](.github/workflows/ci.yml) runs on every push and pull request:

1. syntax check of every PHP file on PHP 8.2, 8.3 and 8.4
2. the unit tests
3. a fresh MySQL 8 with the schema and the demo data
4. the isolation tests
5. the app started with PHP's built-in server, then the HTTP tests against it

## Deployment

The app runs on [Ufazien](https://ufazien.com) at **https://kanso.ufazien.com**.

When CI passes on `main`, the [deploy workflow](.github/workflows/deploy.yml) writes the production `.env` from a secret, uploads the code with `deploy.py` and checks that the login page answers. Files that the server doesn't need (`bin/`, `database/`, `tests/`, `docs/`, this README) are left out through `.ufazienignore`.

The workflow needs three repository secrets:

| Secret | Value |
| --- | --- |
| `UFAZIEN_HOSTING_EMAIL` | Ufazien account email |
| `UFAZIEN_HOSTING_PASSWORD` | Ufazien account password |
| `KANSO_ENV` | the full production `.env` file |

To deploy by hand instead: `ufazien login`, then `python deploy.py`.

## Releases

Pushing a version tag creates a GitHub release:

```bash
git tag v1.0.0
git push origin v1.0.0
```

The [release workflow](.github/workflows/release.yml) runs the full CI first, then attaches `kanso-v1.0.0.zip` (the app without tests and CI files) and writes the notes from the merged pull requests. Tags with a suffix, like `v1.1.0-rc.1`, are marked as pre-releases.

## License

[MIT](LICENSE)
