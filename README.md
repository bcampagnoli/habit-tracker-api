<div align="center">

# 🧠💪 Habit Tracker API

**A RESTful API to create healthy habits, log your progress and get a weekly report by email.**

![PHP](https://img.shields.io/badge/PHP-8.3+-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)
![Sanctum](https://img.shields.io/badge/Auth-Sanctum-FF2D20?logo=laravel&logoColor=white)
![Pest](https://img.shields.io/badge/Tests-Pest_4-F471B5)
![License](https://img.shields.io/badge/License-MIT-green)

[Features](#-features) •
[Getting started](#-getting-started) •
[API reference](#-api-reference) •
[Weekly report](#-weekly-report) •
[Tests](#-tests-and-code-quality)

</div>

## ✨ Features

- 🔐 **Token authentication** with Laravel Sanctum
- ✅ **Habit management**: create, list, update and delete
- 📅 **Progress logs** for each habit
- 🛡️ **Private by default**: users can only reach their own habits and logs
- 🔗 **Clean responses**: UUIDs in URLs, navigation links and optional relations (`?with=logs,user`)
- 📬 **Weekly email report** with a day-by-day view of every habit

## 🛠️ Tech stack

| | |
|---|---|
| Language | PHP 8.3+ |
| Framework | Laravel 12 |
| Authentication | Laravel Sanctum |
| Database | SQLite |
| Tests | Pest 4 |
| Code quality | Pint and Rector |

> [!NOTE]
> The weekly report uses SQLite date functions. To run on MySQL or PostgreSQL, adapt the query in
> `app/Console/Commands/WeeklyReportCommand.php`.

## 🚀 Getting started

You need PHP 8.3+ (with the SQLite extension) and [Composer](https://getcomposer.org).

```bash
git clone https://github.com/bcampagnoli/habit-tracker-api.git
cd habit-tracker-api

composer install
cp .env.example .env
php artisan key:generate
php artisan migrate        # answer "yes" to create the SQLite file
php artisan serve
```

The API is now available at `http://localhost:8000`.

**Optional: sample data.** `php artisan db:seed` creates 11 users with habits and logs. It can take a
few minutes. Log in with `test@example.com` / `password`.

## 📖 API reference

Send `Accept: application/json` on every request. Routes marked with 🔒 also need the token:

```
Authorization: Bearer <token>
```

### Authentication

| Method | Endpoint | Description |
|---|---|---|
| `POST` | `/api/register` | Create an account and get a token |
| `POST` | `/api/login` | Get a token |
| `GET` | `/api/user` 🔒 | Authenticated user |

Passwords need at least 8 characters, with upper and lower case letters, numbers and symbols, and
must not appear in known data leaks.

### Habits 🔒

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/habits` | List your habits (10 per page) |
| `POST` | `/api/habits` | Create a habit |
| `GET` | `/api/habits/{habit}` | Show a habit |
| `PUT` | `/api/habits/{habit}` | Update a habit |
| `DELETE` | `/api/habits/{habit}` | Delete a habit and its logs |

**Body:** `title` (required, 3 to 255 characters).
**Query:** the `GET` routes accept `?with=logs`, `?with=user` or `?with=logs,user`.

### Logs 🔒

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/habits/{habit}/logs` | List the logs (15 per page) |
| `POST` | `/api/habits/{habit}/logs` | Record progress |
| `GET` | `/api/habits/{habit}/logs/{log}` | Show a log |
| `DELETE` | `/api/habits/{habit}/logs/{log}` | Delete a log |

**Body:** `completed_at` (required, a date such as `2025-12-20 08:00:00`).

`{habit}` and `{log}` are always UUIDs.

### Example

```bash
# 1. Create an account
curl -X POST http://localhost:8000/api/register \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"name":"Ana","email":"ana@example.com","password":"<password>","password_confirmation":"<password>"}'

# 2. Create a habit with the token you received
curl -X POST http://localhost:8000/api/habits \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -H "Authorization: Bearer <token>" \
  -d '{"title":"Drink water"}'
```

```json
{
  "data": {
    "uuid": "8cb1c1c5-3a0e-4a53-9f0e-2f1f0f6f3c11",
    "title": "Drink water",
    "links": {
      "self": "http://localhost:8000/api/habits/8cb1c1c5-3a0e-4a53-9f0e-2f1f0f6f3c11",
      "logs": "http://localhost:8000/api/habits/8cb1c1c5-3a0e-4a53-9f0e-2f1f0f6f3c11/logs"
    }
  }
}
```

### Error codes

| Status | Meaning |
|---|---|
| `401` | Missing or invalid token |
| `403` | The habit belongs to another user |
| `404` | Habit or log not found |
| `422` | Validation error, or wrong email or password |
| `429` | Too many attempts: login and register allow 5 per minute each |

## 📬 Weekly report

Every user receives an email with the current week, Monday to Sunday:

| | Drink water | Read |
|:---:|:---:|:---:|
| Mon 15 | Ok | X |
| Tue 16 | Ok | Ok |

```bash
php artisan report:weekly   # send now
php artisan schedule:work   # send automatically, Sundays at 23:59
```

By default emails are written to `storage/logs/laravel.log`. Set the `MAIL_*` variables in `.env` to
send them for real.

## 🧪 Tests and code quality

```bash
composer test:pest     # tests
composer test:lint     # check code style (Pint)
composer test:rector   # check suggested refactorings (Rector)
composer lint          # fix code style
```

## 📂 Project structure

```
app/
├── Console/Commands/   # report:weekly
├── Http/
│   ├── Controllers/    # Auth, habits and logs
│   ├── Requests/       # Validation
│   └── Resources/      # JSON format
├── Models/
├── Notifications/      # Weekly email
└── Policies/           # Habit ownership
tests/Feature/          # API and report tests
```

## 📄 License

Released under the [MIT License](https://opensource.org/licenses/MIT).
