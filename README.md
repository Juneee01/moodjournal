# Mood Journal
**Live Demo:** https://junemoodjournal.freedev.app

A calm, private, mobile-friendly mood tracker and daily reflection journal built with PHP, MySQL, and vanilla JavaScript.

## Why I Built This
Tracking mood is most useful when it's low-effort, private, and feels safe to use every day. Mood Journal focuses on quick check-ins, visual reflection, inclusive design, and responsible handling of mental-health data.

## Features
- **Secure Authentication:** Password hashing (`password_hash`), sessions, CSRF protection on all POST forms, and password reset flow.
- **One-Tap Mood Logging:** Log mood on a 1–5 scale (Low → Great) with optional notes, quick-add tags, and guided journaling prompts.
- **History & Search:** Filter past entries by mood or tag, search note contents, and delete entries.
- **Monthly Calendar:** Proportional color-coded calendar showing daily moods with month navigation and today highlight.
- **Dashboard & Insights:**
  - 30-day mood trend chart (Chart.js)
  - Current logging streak + Streak Freeze
  - Weekly trend comparison (vs last week)
  - Best day of week & most frequent tag
  - Mood distribution bars & yearly overview heatmap
  - "On This Day" & random journal memory
- **Calm Space:** Guided 4-4-4 breathing animation and 5-4-3-2-1 grounding exercise.
- **Daily Reminders:** Browser notifications via the Web Notifications API.
- **Dark / Light Mode:** Theme toggle saved in `localStorage` and respects system preference.
- **Privacy & Data Ownership:** Download all entries as JSON or CSV, or permanently delete account and data.
- **PWA Ready:** Web App Manifest + Service Worker for installable app experience.
- **Safety First:** Clear disclaimer and dedicated crisis resources page (not medical advice).

## Tech Stack
- **Backend:** PHP 8 (PDO prepared statements, sessions, `password_hash`)
- **Database:** MySQL / MariaDB
- **Frontend:** HTML5, CSS3 (custom properties, responsive mobile-first), Vanilla JavaScript, Chart.js
- **PWA:** `manifest.json` + `sw.js`

## Database Schema
- `users` — id, email, password_hash, display_name, reminder_enabled, reminder_time, streak_freezes, created_at
- `entries` — id, user_id, mood (1–5), note, tags, created_at
- `password_resets` — id, email, token, expires_at

## Run Locally (XAMPP)
1. Clone this repository into `C:\xampp\htdocs\moodjournal`
2. Start **Apache** and **MySQL** in XAMPP
3. Open `http://localhost/phpmyadmin` and create a database named `moodjournal`
4. Import/create the `users`, `entries`, and `password_resets` tables
5. Check `includes/config.php` (`BASE_URL` = `'/moodjournal'`) and `includes/db.php`
6. Visit `http://localhost/moodjournal/register.php`

## What I'd Improve Next
- Real email reminders via SMTP + cron job
- Multi-entry support per day with timestamps
- Normalized tags table for deeper analytics
- Automated tests and CI pipeline
