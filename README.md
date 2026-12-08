# Helpdesk & Complaint Management System

A web-based helpdesk application that lets employees raise complaints and support requests, and lets support agents and admins track and resolve them.

**Tech stack:** PHP 8.2+, Laravel 12, MySQL, Blade, Bootstrap 5, Git/GitHub

## Features

- **Role-based access** for three roles: Employee, Support Agent and Admin (middleware + Laravel policies).
- **Ticket management**: create, list, search/filter, assign, set priority, update status, and comment.
- **Internal notes**: staff can leave comments that the requester can't see.
- **Activity log** per ticket (created, status changed, priority changed, assigned).
- **Dashboards** tailored to each role (personal stats, agent queue, admin overview with agent workload).
- **Admin tools**: manage users/roles (activate/deactivate) and ticket categories.
- Relational schema built with **Laravel migrations** and accessed through **Eloquent ORM** (relationships, scopes, casts, enums).
- Feature tests (PHPUnit) covering authentication, permissions and the ticket workflow.

## Roles & permissions

| Capability                                   | Employee | Support Agent | Admin |
|----------------------------------------------|:--------:|:-------------:|:-----:|
| Register / log in                            | ✅ | ✅ | ✅ |
| Create tickets                               | ✅ | ✅ | ✅ |
| View tickets                                 | own only | all | all |
| Comment on tickets                           | own (until closed) | all (until closed) | all (until closed) |
| Internal notes (hidden from requester)       | ❌ | ✅ | ✅ |
| Close / reopen own ticket                    | ✅ | – | – |
| Change status & priority                     | ❌ | ✅ | ✅ |
| Pick up an unassigned ticket ("Assign to me")| ❌ | ✅ | – |
| Assign / unassign to any agent               | ❌ | ❌ | ✅ |
| Manage users and categories                  | ❌ | ❌ | ✅ |

Self-registration always creates an **Employee**; admins promote users from *Admin → Users*.

## Ticket lifecycle

`Open` → `In Progress` → `Resolved` → `Closed` (a requester or staff member can reopen).
Priorities: `Low`, `Medium`, `High`, `Urgent`. Every ticket gets a reference like `HD-000042`.

## Getting started (XAMPP / local)

1. Start **Apache** and **MySQL** in XAMPP and create an empty database named `helpdesk_db` (phpMyAdmin).
2. Install dependencies and configure the environment:

   ```bash
   composer install
   cp .env.example .env          # on Windows: copy .env.example .env
   php artisan key:generate
   ```

   Check the `DB_*` values in `.env` (defaults: user `root`, empty password, database `helpdesk_db`).
3. Create the tables and load demo data:

   ```bash
   php artisan migrate --seed        # or: php artisan migrate:fresh --seed
   ```
4. Run the app:

   ```bash
   php artisan serve
   ```

   Open <http://127.0.0.1:8000>.

Bootstrap and Bootstrap Icons are loaded from a CDN, so no `npm install` / Vite build is needed (an internet connection is required in the browser).

### Demo accounts (password for all: `password`)

| Role          | Email                      |
|---------------|----------------------------|
| Admin         | admin@helpdesk.test        |
| Support Agent | agent1@helpdesk.test       |
| Support Agent | agent2@helpdesk.test       |
| Employee      | employee1@helpdesk.test    |
| Employee      | employee2@helpdesk.test    |
| Employee      | employee3@helpdesk.test    |

> These are demo credentials only. Do not seed them on a real deployment.

## Database schema

| Table               | Purpose / key columns |
|---------------------|-----------------------|
| `users`             | `name`, `email`, `password`, **`role`** (employee/agent/admin), `department`, `is_active` |
| `categories`        | `name` (unique), `description`, `is_active` |
| `tickets`           | `ticket_number`, `subject`, `description`, `category_id`→categories, `priority`, `status`, `created_by`→users, `assigned_to`→users (nullable), `resolved_at`, `closed_at` |
| `ticket_comments`   | `ticket_id`, `user_id`, `body`, `is_internal` |
| `ticket_activities` | `ticket_id`, `user_id`, `action`, `description` (audit trail) |

Relationships: a User has many created Tickets and many assigned Tickets; a Ticket belongs to a Category, a creator and an optional assignee, and has many Comments and Activities.

## Project structure (key files)

```
app/
  Enums/                 Role, TicketStatus, TicketPriority
  Http/Controllers/      Auth/*, DashboardController, TicketController,
                         TicketCommentController, CategoryController, UserController
  Http/Middleware/       RoleMiddleware   (alias: role:admin,agent ...)
  Models/                User, Category, Ticket, TicketComment, TicketActivity
  Policies/              TicketPolicy
database/
  migrations/ factories/ seeders/
resources/views/         layouts, auth, dashboard, tickets, categories, users, components
routes/web.php
tests/Feature/           Auth, TicketAccess, TicketWorkflow, AdminManagement
```

## Running the tests

Tests use an in-memory SQLite database (configured in `phpunit.xml`), so they never touch your MySQL data. Make sure the `pdo_sqlite` PHP extension is enabled (it is by default in XAMPP).

```bash
php artisan test
```

## Possible future improvements

- Email notifications (new ticket, assignment, status change)
- File attachments on tickets
- SLA / due dates and overdue highlighting
- CSV export and charts in the admin dashboard
- Password reset flow
