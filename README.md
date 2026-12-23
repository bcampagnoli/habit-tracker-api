<div align="center">

# 💪 Habit Tracker API

**An API to build healthy habits, made with Laravel.**<br>
Token authentication, private habits, progress logs and a weekly report by email.

![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)
![SQLite](https://img.shields.io/badge/SQLite-003B57?logo=sqlite&logoColor=white)
![Pest](https://img.shields.io/badge/tested_with-Pest_4-F471B5)
![License](https://img.shields.io/badge/license-MIT-green)

</div>

---

## 📖 Table of contents

- [About](#-about)
- [Features](#-features)
- [How it works](#-how-it-works)
- [Technical highlights](#-technical-highlights)
- [Tech stack](#️-tech-stack)
- [Getting started](#-getting-started)
- [API reference](#-api-reference)
- [Weekly report](#-weekly-report)
- [Tests](#-tests)
- [Project structure](#-project-structure)
- [License](#-license)

---

## 💡 About

Habit Tracker API is the backend for a habit app. It was built to practice how a Laravel API is put together:

- how to **authenticate** clients with Sanctum tokens;
- how to keep each user's data **private** with policies and scoped routes;
- how to **shape responses** with API resources, links and optional relations;
- how to **schedule** a command that sends notifications by email.

> This is a study project. It has no interface, only the API.

## ✨ Features

| | |
|---|---|
| 🔐 **Accounts** | Register and log in to get an access token. |
| 🎯 **Habits** | Create, list, update and delete habits. |
| 📅 **Logs** | Record each time a habit was done. |
| 🛡️ **Private data** | Users can only reach their own habits and logs. |
| 🔗 **Optional relations** | Add `?with=logs,user` to get related data in the same request. |
| 📬 **Weekly report** | An email shows, day by day, which habits were done. |

## 🔄 How it works

```mermaid
sequenceDiagram
    autonumber
    actor C as Client
    participant S as Sanctum
    participant P as HabitPolicy
    participant H as HabitLogController
    participant D as Database

    C->>S: POST /api/habits/{habit}/logs
    S->>S: Checks the token (or 401)
    S->>D: Finds the habit by UUID (or 404)
    S->>P: Does the habit belong to the user?
    P-->>S: Yes (or 403)
    S->>H: Validates completed_at (or 422)
    H->>D: Saves the log
    H-->>C: 201 with the log and its links
```

## 🧠 Technical highlights

- **Ownership in one place.** A single policy rule protects every habit and log route, as controller middleware. → [`HabitPolicy.php`](app/Policies/HabitPolicy.php)
- **UUIDs in URLs.** Numeric habit and log IDs stay internal, and a trait creates each UUID and keeps it from changing. → [`HasUuid.php`](app/Models/Traits/HasUuid.php)
- **Scoped routes.** A log is only found through the habit it belongs to. → [`api.php`](routes/api.php)
- **A calendar in SQL.** The report uses a recursive query to build the week, so days without logs also appear. → [`WeeklyReportCommand.php`](app/Console/Commands/WeeklyReportCommand.php)
- **Safer accounts.** Leaked passwords are rejected, and login and register are rate limited. → [`RegisterRequest.php`](app/Http/Requests/RegisterRequest.php), [`web.php`](routes/web.php)

## 🛠️ Tech stack

| Layer | Tools |
|---|---|
| **Language** | PHP 8.3+ |
| **Framework** | Laravel 12 |
| **Authentication** | Laravel Sanctum |
| **Database** | SQLite, Eloquent |
| **Tests** | Pest 4 |
| **Code quality** | Pint, Rector |

## 🚀 Getting started

**Requirements:** PHP 8.3+ with the SQLite extension, and [Composer](https://getcomposer.org).

```bash
git clone https://github.com/bcampagnoli/habit-tracker-api.git
cd habit-tracker-api

composer setup
php artisan serve
```

`composer setup` installs the dependencies, creates the `.env` file and prepares the database. The API runs at **http://localhost:8000**.

> [!TIP]
> For sample data, run `php artisan db:seed` (it can take a few minutes) and log in with `test@example.com` / `password`.

> [!NOTE]
> The weekly report uses SQLite date functions. To use MySQL or PostgreSQL, adapt its query first.

## 📡 API reference

Send `Accept: application/json` on every request. Routes with 🔒 also need `Authorization: Bearer <token>`.

| Method | Route | Description | Success |
|---|---|---|---|
| `POST` | `/api/register` | Creates an account and returns a token | `200` |
| `POST` | `/api/login` | Returns a token | `200` |
| `GET` | `/api/user` 🔒 | Shows the authenticated user | `200` |
| `GET` | `/api/habits` 🔒 | Lists your habits, 10 per page | `200` |
| `POST` | `/api/habits` 🔒 | Creates a habit | `201` |
| `GET` | `/api/habits/{habit}` 🔒 | Shows a habit | `200` |
| `PUT` | `/api/habits/{habit}` 🔒 | Updates a habit | `200` |
| `DELETE` | `/api/habits/{habit}` 🔒 | Deletes a habit and its logs | `204` |
| `GET` | `/api/habits/{habit}/logs` 🔒 | Lists the logs, 15 per page | `200` |
| `POST` | `/api/habits/{habit}/logs` 🔒 | Creates a log | `201` |
| `GET` | `/api/habits/{habit}/logs/{log}` 🔒 | Shows a log | `200` |
| `DELETE` | `/api/habits/{habit}/logs/{log}` 🔒 | Deletes a log | `204` |

`{habit}` and `{log}` are UUIDs. Logging the same date and time twice returns the existing log with `200`. The two `GET` routes for habits accept `?with=logs`, `?with=user` or `?with=logs,user`.

**Fields** (all required)

| Field | Used in | Rules |
|---|---|---|
| `name` | Register | Up to 255 characters |
| `email` | Register, login | Valid email, not registered yet when creating an account |
| `password` | Register, login | When registering: 8+ characters with upper and lower case letters, numbers and symbols, and not in known data leaks |
| `password_confirmation` | Register | Same as `password` |
| `title` | Habits | 3 to 255 characters |
| `completed_at` | Logs | A date, such as `2025-12-20 08:00:00` |

**Habit**

```json
{
  "data": {
    "uuid": "a656eaa6-0ba5-4870-82a9-bf8e4d914811",
    "title": "Drink water",
    "links": {
      "self": "http://localhost:8000/api/habits/a656eaa6-0ba5-4870-82a9-bf8e4d914811",
      "logs": "http://localhost:8000/api/habits/a656eaa6-0ba5-4870-82a9-bf8e4d914811/logs"
    }
  }
}
```

**Errors**

| Status | When |
|---|---|
| `401` | The token is missing or invalid. |
| `403` | The habit belongs to another user. |
| `404` | The habit or log does not exist. |
| `422` | A field is invalid, or the email or password is wrong. |
| `429` | More than 5 login or 5 register attempts in one minute. |

**Examples** (replace `<token>`, `<password>` and `<id>`; use Git Bash on Windows)

```bash
# Create an account
curl -X POST http://localhost:8000/api/register \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"name":"Ana","email":"ana@example.com","password":"<password>","password_confirmation":"<password>"}'

# Create a habit
curl -X POST http://localhost:8000/api/habits \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -H "Authorization: Bearer <token>" \
  -d '{"title":"Drink water"}'

# Log it
curl -X POST http://localhost:8000/api/habits/<id>/logs \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -H "Authorization: Bearer <token>" \
  -d '{"completed_at":"2025-12-20 08:00:00"}'

# List habits with their logs
curl "http://localhost:8000/api/habits?with=logs" \
  -H "Accept: application/json" -H "Authorization: Bearer <token>"
```

## 📬 Weekly report

Every user receives one row per day, from Monday to Sunday, and one column per habit:

| | Drink water | Read |
|:---:|:---:|:---:|
| Mon 15 | Ok | X |
| Tue 16 | Ok | Ok |

```bash
php artisan report:weekly   # send now
php artisan schedule:work   # send on Sundays at 23:59
```

By default, emails are only written to `storage/logs/laravel.log`. Set the `MAIL_*` variables in `.env` to send them.

## ✅ Tests

```bash
composer test:pest
```

The tests cover accounts and rate limits, habits, logs, access to other users' data, and the weekly report.

## 📁 Project structure

```
app/
├── Console/Commands/   # Weekly report command
├── Http/
│   ├── Controllers/    # Accounts, habits and logs
│   ├── Requests/       # Validation rules
│   └── Resources/      # JSON responses
├── Models/             # User, Habit, HabitLog and the UUID trait
├── Notifications/      # Weekly report email
└── Policies/           # Who can access a habit
routes/                 # API routes, accounts and schedule
tests/Feature/          # API and report tests
```

## 📄 License

MIT, as declared in [`composer.json`](composer.json).

<div align="center">
<sub>Made by <a href="https://github.com/bcampagnoli">@bcampagnoli</a></sub>
</div>
