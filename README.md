# 🐍 Snakes & Ladders Quiz Game

A complete PHP web-based educational game for English learning.

## Requirements
- PHP 7.4+ (with `json` extension, enabled by default)
- A web server: Apache, Nginx, or PHP's built-in server

## Quick Start

```bash
# From inside the /project folder:
php -S localhost:8080
```
Then open: http://localhost:8080

## Default Admin Credentials
- **URL**: http://localhost:8080/admin/login.php
- **Username**: `admin`
- **Password**: `password`

> To change the password, generate a new bcrypt hash in PHP:
> ```php
> echo password_hash('your_new_password', PASSWORD_DEFAULT);
> ```
> Then paste the result into `data/config.json` under `admin.password`.

## Project Structure
```
/project
├── index.php                  → Redirects to game
├── helpers.php                → Shared functions (JSON read/write, helpers)
├── /game
│   ├── index.php              → Player setup screen
│   ├── game.php               → Main board & gameplay
│   ├── dice.php               → AJAX: dice roll + movement logic
│   └── question.php           → AJAX: question fetch + answer handling
├── /admin
│   ├── login.php              → Admin login
│   ├── auth.php               → Session guard (include in admin pages)
│   ├── nav.php                → Sidebar navigation
│   ├── dashboard.php          → Stats overview
│   ├── questions.php          → Add/Edit/Delete questions
│   ├── bulk_import.php        → Paste multiple questions at once
│   ├── snakes_ladders.php     → Configure snakes & ladders positions
│   ├── logout.php             → Destroys session
│   └── admin.css              → Admin-specific styles
├── /assets
│   ├── style.css              → Game styles
│   └── script.js              → Shared JS utilities
└── /data
    ├── questions.json         → All quiz questions
    ├── snakes_ladders.json    → Board configuration
    ├── categories.json        → Question categories
    └── config.json            → App config (admin credentials, game settings)
```

## Bulk Import Format

Paste questions in the admin panel using this format  
(separate multiple questions with a blank line):

```
Category: Grammar
Question: She ___ to school every day.
A: go
B: goes
C: going
D: gone
Answer: B
Points: 10
```

## Snakes & Ladders JSON Format

```json
{
  "ladders": [
    {"start": 4, "end": 14}
  ],
  "snakes": [
    {"start": 99, "end": 78}
  ]
}
```

## Gameplay Rules
1. 2–6 players take turns rolling the dice
2. Landing on a **ladder** moves you forward, then you answer a question
3. Landing on a **snake** moves you backward, then you answer a question
4. **Correct answer** → keep your position and earn points
5. **Wrong answer** → return to previous position, no points
6. The game ends when any player reaches **tile 100**
7. The player with the **highest score** wins
