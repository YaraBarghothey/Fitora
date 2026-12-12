# FitLife

FitLife is a fitness and social web app for planning workouts, tracking progress, logging meals, and staying connected with friends. It uses PHP and MySQL/MariaDB, with a responsive purple interface and Light and Dark modes that remember the user's preference.

## Features

- **Dashboard** — View workout activity, weekly goals, upcoming sessions, and message notifications.
- **Workouts** — Browse and filter workouts, open guided training sessions, and save multiple favorites. The same favorites appear in Workouts, Profile, and Progress.
- **Schedule** — Build a workout plan manually or generate one, navigate between weeks, and mark sessions complete. Users who enable reminders receive an email around 15 minutes before a scheduled workout.
- **Nutrition** — Search foods, log meals, and review daily nutrition totals.
- **Progress** — Follow workout history, streaks, achievements, weekly goals, and activity charts. The favorites count links directly to the saved workouts in Profile.
- **Community** — Share posts and photos, comment and react, send friend requests, and chat with accepted friends. Users can mute individual conversations. Stories are grouped by member, expire after 24 hours, and support likes and replies that appear in the chat with a preview of the story.
- **Accounts** — Sign up with a unique username, sign in with a username or email, and reset a password using a single-use code sent to the registered email. Users can update their profile, avatar, and preferences. Changing the recovery email requires the current password.

## Technology

- PHP and PDO
- MySQL or MariaDB
- HTML, CSS, and vanilla JavaScript
- Chart.js for progress charts
- PHPMailer with Gmail SMTP for password reset emails and workout reminders

## Local setup

1. Run PHP and MySQL/MariaDB using XAMPP or an equivalent local server.
2. Create or import the `fitoradb` database. Configure the local database connection in `includes/db.php` and apply the SQL updates your installation needs.
3. Open `assets/html/login.php` through the local PHP server. Create a test account and sign in with either its username or email.

### Email and reminders

Install the mail dependency from the project root:

```bash
composer require phpmailer/phpmailer
```

Configure the Gmail App Password, reset secret, and schedule time zone in `fitlife-mail.local.php` outside the web root. Keep mail credentials out of version control. Apply `email_features.sql` if the password-reset and reminder tables are missing.

Run `scripts/send_workout_reminders.php` every minute with Windows Task Scheduler or cron. The script checks upcoming workouts for users who enabled **Workout Reminders** in Settings.