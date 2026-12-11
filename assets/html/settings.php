
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitLife | Settings</title>
    <link rel="stylesheet" href="../css/settings.css">
    <link rel="stylesheet" href="../css/layout.css">
    <script src="../js/settings.js" defer></script>
</head>
<body>

<div class="app">

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <a class="logo" href="index.php">✦ Fit<span>Life</span></a>

        <div class="small-label">MAIN MENU</div>
        <nav>
            <a class="nav-item" href="index.php">◫ &nbsp; Dashboard</a>
            <a class="nav-item" href="welcome.php">◈ &nbsp; Workouts</a>
            <a class="nav-item" href="schedule.php">▦ &nbsp; Schedule</a>
            <a class="nav-item" href="nutrition.php">♡ &nbsp; Nutrition</a>
            <a class="nav-item" href="progress.php">▥ &nbsp; Progress</a>
        </nav>

        <div class="small-label second">ACCOUNT</div>
        <nav>
            <a class="nav-item" href="profile.php">♙ &nbsp; Profile</a>
            <a class="nav-item active" href="settings.html" aria-current="page">
                ⚙ &nbsp; Settings
            </a>
        </nav>

        <div class="sidebar-bottom">
            <div class="avatar" id="sidebarAvatar">FL</div>
            <div>
                <strong id="sidebarName">FitLife Member</strong>
                <small>Personal account</small>
            </div>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <header class="page-header">
            <div>
                <p class="eyebrow">YOUR ACCOUNT ✦</p>
                <h1>Account <span>Settings</span></h1>
                <p class="subtitle">
                    Manage your security, privacy and preferences.
                </p>
            </div>
            <div class="header-icon">⚙</div>
        </header>

        <!-- ACCOUNT BANNER -->
        <section class="settings-banner">
            <div class="banner-icon">✦</div>
            <div class="banner-text">
                <span class="member-label">FITLIFE ACCOUNT</span>
                <h2>Make FitLife yours.</h2>
                <p>Personalize your experience and manage your account.</p>
            </div>
        </section>

        <div class="settings-grid">

            <!-- SECURITY -->
            <section class="settings-card">
                <div class="card-top">
                    <div class="card-icon">♙</div>
                    <div>
                        <h3>Security</h3>
                        <p>Keep your account secure</p>
                    </div>
                </div>

                <div class="setting-row">
                    <div>
                        <strong>Change Password</strong>
                        <small>Update your account password</small>
                    </div>
                    <button class="arrow-btn" id="changePasswordBtn"
                            type="button" aria-label="Change password">→</button>
                </div>

                <div class="setting-row">
                    <div>
                        <strong>Password Visibility</strong>
                        <small>Show or hide password fields</small>
                    </div>
                    <span class="setting-hint">In password form</span>
                </div>
            </section>

            <!-- PRIVACY -->
            <section class="settings-card">
                <div class="card-top">
                    <div class="card-icon">◇</div>
                    <div>
                        <h3>Privacy</h3>
                        <p>Choose what others can see</p>
                    </div>
                </div>

                <div class="setting-row">
                    <div>
                        <strong>Private Profile</strong>
                        <small>Keep your profile private</small>
                    </div>
                    <label class="switch">
                        <input type="checkbox" id="privateProfile">
                        <span class="switch-slider"></span>
                    </label>
                </div>

                <div class="setting-row">
                    <div>
                        <strong>Show Achievements</strong>
                        <small>Allow achievements on your profile</small>
                    </div>
                    <label class="switch">
                        <input type="checkbox" id="showAchievements">
                        <span class="switch-slider"></span>
                    </label>
                </div>
            </section>

            <!-- NOTIFICATIONS -->
            <section class="settings-card">
                <div class="card-top">
                    <div class="card-icon">♧</div>
                    <div>
                        <h3>Notifications</h3>
                        <p>Control your reminders</p>
                    </div>
                </div>

                <div class="setting-row">
                    <div>
                        <strong>Workout Reminders</strong>
                        <small>Enable workout reminder preferences</small>
                    </div>
                    <label class="switch">
                        <input type="checkbox" id="workoutReminders">
                        <span class="switch-slider"></span>
                    </label>
                </div>

                <div class="setting-row">
                    <div>
                        <strong>Progress Updates</strong>
                        <small>Enable progress update preferences</small>
                    </div>
                    <label class="switch">
                        <input type="checkbox" id="progressUpdates">
                        <span class="switch-slider"></span>
                    </label>
                </div>
            </section>

            <!-- ACCOUNT ACTIONS -->
            <section class="settings-card">
                <div class="card-top">
                    <div class="card-icon">⚙</div>
                    <div>
                        <h3>Account Management</h3>
                        <p>Manage your FitLife account</p>
                    </div>
                </div>

                <div class="setting-row">
                    <div>
                        <strong>My Profile</strong>
                        <small>View and edit your personal information</small>
                    </div>
                    <a class="arrow-btn" href="profile.php"
                       aria-label="Go to profile">→</a>
                </div>

                <div class="setting-row">
                    <div>
                        <strong>Log Out</strong>
                        <small>Leave your FitLife session</small>
                    </div>
                    <button class="arrow-btn logout-arrow" id="logoutBtn"
                            type="button" aria-label="Log out">→</button>
                </div>
            </section>

        </div>

        <footer>FITLIFE © 2026 · Your journey, your choices.</footer>

    </main>
</div>

<!-- CHANGE PASSWORD MODAL -->
<div class="modal-overlay" id="passwordModal" hidden>
    <div class="modal" role="dialog" aria-modal="true"
         aria-labelledby="passwordTitle">

        <div class="modal-header">
            <div>
                <p class="eyebrow">ACCOUNT SECURITY ✦</p>
                <h2 id="passwordTitle">Change Password</h2>
                <p>Update your password to keep your account secure.</p>
            </div>
            <button class="close-btn" type="button" data-close
                    aria-label="Close">×</button>
        </div>

        <form id="passwordForm">
            <div class="form-field">
                <label for="currentPassword">Current Password *</label>
                <input type="password" id="currentPassword"
                       autocomplete="current-password" required>
            </div>

            <div class="form-field">
                <label for="newPassword">New Password *</label>
                <input type="password" id="newPassword"
                       autocomplete="new-password" minlength="8" required>
            </div>

            <div class="form-field">
                <label for="confirmPassword">Confirm New Password *</label>
                <input type="password" id="confirmPassword"
                       autocomplete="new-password" minlength="8" required>
            </div>

            <label class="show-password">
                <input type="checkbox" id="showPasswords">
                Show passwords
            </label>

            <p class="form-message" id="passwordMessage" role="status"></p>

            <div class="modal-actions">
                <button type="button" class="cancel-btn" data-close>Cancel</button>
                <button type="submit" class="primary-btn">Update Password</button>
            </div>
        </form>
    </div>
</div>

<!-- LOGOUT MODAL -->
<div class="modal-overlay" id="logoutModal" hidden>
    <div class="modal logout-modal" role="dialog" aria-modal="true"
         aria-labelledby="logoutTitle">

        <div class="logout-symbol">↪</div>
        <h2 id="logoutTitle">Log Out?</h2>
        <p>Are you sure you want to leave your FitLife account?</p>

        <div class="modal-actions centered-actions">
            <button type="button" class="cancel-btn" data-close>
                Stay Here
            </button>
            <button type="button" class="primary-btn" id="confirmLogout">
                Log Out
            </button>
        </div>
    </div>
</div>

<div class="toast" id="toast" role="status" aria-live="polite"></div>

</body>
</html>
