
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitLife | My Profile</title>
    <link rel="stylesheet" href="../css/profile.css">
    <link rel="stylesheet" href="../css/layout.css">
    <script src="../js/profile.js" defer></script>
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
            <a class="nav-item active" href="profile.html" aria-current="page">
                ♙ &nbsp; Profile
            </a>
            <a class="nav-item" href="settings.php">⚙ &nbsp; Settings</a>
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
                <p class="eyebrow">YOUR FITNESS JOURNEY ✦</p>
                <h1>My <span>Profile</span></h1>
                <p class="subtitle">Your personal fitness space, all in one place.</p>
            </div>
            <div class="header-icon">✦</div>
        </header>

        <!-- PROFILE HEADER -->
        <section class="profile-banner">
            <div class="profile-identity">
                <div class="profile-avatar" id="profileAvatar">FL</div>
                <div>
                    <span class="member-badge">✦ FITLIFE MEMBER</span>
                    <h2 id="displayName">FitLife Member</h2>
                    <p id="displayEmail">No email added</p>
                    <small>Your fitness journey, your way</small>
                </div>
            </div>

            <div class="banner-actions">
                <a class="primary-btn" href="settings.php">
                    ⚙ Manage Account
                </a>
                <button class="outline-btn" id="changeAvatarBtn" type="button">
                    ◉ Change Avatar
                </button>
            </div>
        </section>

        <!-- PROFILE CARDS -->
        <div class="profile-grid">

            <!-- PERSONAL INFO -->
            <section class="panel">
                <div class="section-heading">
                    <div>
                        <h3>Personal Information</h3>
                        <p>Your account details</p>
                    </div>
                    <span class="panel-icon">♙</span>
                </div>

                <div class="detail-row">
                    <span>Full Name</span>
                    <strong id="infoName">FitLife Member</strong>
                </div>
                <div class="detail-row">
                    <span>Email</span>
                    <strong id="infoEmail">Not provided</strong>
                </div>
                <div class="detail-row">
                    <span>Age</span>
                    <strong id="infoAge">Not provided</strong>
                </div>
                <div class="detail-row">
                    <span>Fitness Level</span>
                    <strong id="infoLevel">Beginner</strong>
                </div>

                <button class="card-action" id="editInfoBtn" type="button">
                    Edit Details →
                </button>
            </section>

            <!-- PREFERENCES -->
            <section class="panel">
                <div class="section-heading">
                    <div>
                        <h3>Fitness Preferences</h3>
                        <p>Make your workouts your own</p>
                    </div>
                    <span class="panel-icon">◈</span>
                </div>

                <div class="detail-row">
                    <span>Training Location</span>
                    <strong id="infoLocation">Not selected</strong>
                </div>
                <div class="detail-row">
                    <span>Fitness Goal</span>
                    <strong id="infoGoal">Not selected</strong>
                </div>
                <div class="detail-row">
                    <span>Favorite Activity</span>
                    <strong id="infoActivity">Not selected</strong>
                </div>

                <button class="card-action" id="editPreferencesBtn" type="button">
                    Customize Preferences →
                </button>
            </section>

            <!-- ACHIEVEMENTS -->
            <section class="panel">
                <div class="section-heading">
                    <div>
                        <h3>My Achievements</h3>
                        <p>Celebrate your milestones</p>
                    </div>
                    <span class="panel-icon">★</span>
                </div>

                <div class="achievement-list">
                    <div class="achievement">
                        <span class="achievement-icon">✦</span>
                        <div>
                            <strong>First Workout</strong>
                            <small id="firstWorkoutStatus">Not unlocked yet</small>
                        </div>
                    </div>

                    <div class="achievement">
                        <span class="achievement-icon">★</span>
                        <div>
                            <strong>Consistency Star</strong>
                            <small id="consistencyStatus">Not unlocked yet</small>
                        </div>
                    </div>

                    <div class="achievement">
                        <span class="achievement-icon">◈</span>
                        <div>
                            <strong>Workout Explorer</strong>
                            <small id="explorerStatus">Not unlocked yet</small>
                        </div>
                    </div>
                </div>

                <button class="card-action" id="viewBadgesBtn" type="button">
                    View Badges →
                </button>
            </section>

            <!-- WORKOUT STREAK -->
            <section class="panel">
                <div class="section-heading">
                    <div>
                        <h3>Workout Streak</h3>
                        <p>Your weekly activity</p>
                    </div>
                    <span class="panel-icon">⚡</span>
                </div>

                <div class="streak-number">
                    <strong id="streakCount">0</strong>
                    <span>day streak</span>
                </div>

                <p class="streak-message" id="streakMessage">
                    Your next workout is a fresh start!
                </p>

                <div class="streak-days" id="streakDays">
                    <div><span>M</span><b>·</b></div>
                    <div><span>T</span><b>·</b></div>
                    <div><span>W</span><b>·</b></div>
                    <div><span>T</span><b>·</b></div>
                    <div><span>F</span><b>·</b></div>
                    <div><span>S</span><b>·</b></div>
                    <div><span>S</span><b>·</b></div>
                </div>

                <a class="card-action" href="progress.php">
                    View Progress →
                </a>
            </section>

        </div>

        <!-- FAVORITE WORKOUTS -->
        <section class="panel favorites-panel">
            <div class="section-heading">
                <div>
                    <h3>Favorite Workouts</h3>
                    <p>Your favorite ways to stay active</p>
                </div>
                <span class="panel-icon">♡</span>
            </div>

            <div class="favorite-tags" id="favoriteTags">
                <p class="empty-message">
                    No favorites yet. Choose activities you enjoy!
                </p>
            </div>

            <button class="card-action" id="manageFavoritesBtn" type="button">
                Manage Favorites →
            </button>
        </section>

        <footer>FITLIFE © 2026 · Progress at your own pace.</footer>
    </main>
</div>

<!-- PERSONAL INFORMATION MODAL -->
<div class="modal-overlay" id="personalModal" hidden>
    <div class="modal" role="dialog" aria-modal="true"
         aria-labelledby="personalModalTitle">

        <div class="modal-header">
            <div>
                <p class="eyebrow">PERSONAL DETAILS ✦</p>
                <h2 id="personalModalTitle">Edit Personal Info</h2>
            </div>
            <button class="close-btn" type="button" data-close aria-label="Close">×</button>
        </div>

        <form id="personalForm">
            <div class="form-grid">
                <div class="form-field">
                    <label for="fullName">Full Name *</label>
                    <input id="fullName" type="text" maxlength="80" required>
                </div>
                <div class="form-field">
                    <label for="email">Email Address</label>
                    <input id="email" type="email">
                </div>
                <div class="form-field">
                    <label for="age">Age (optional)</label>
                    <input id="age" type="number" min="1" max="120">
                </div>
                <div class="form-field">
                    <label for="fitnessLevel">Fitness Level</label>
                    <select id="fitnessLevel">
                        <option value="Beginner">Beginner</option>
                        <option value="Intermediate">Intermediate</option>
                        <option value="Advanced">Advanced</option>
                    </select>
                </div>
            </div>

            <p class="required-note">Fields with * are required.</p>

            <div class="modal-actions">
                <button class="cancel-btn" type="button" data-close>Cancel</button>
                <button class="primary-btn" type="submit">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- PREFERENCES MODAL -->
<div class="modal-overlay" id="preferencesModal" hidden>
    <div class="modal" role="dialog" aria-modal="true"
         aria-labelledby="preferencesModalTitle">

        <div class="modal-header">
            <div>
                <p class="eyebrow">YOUR WORKOUT STYLE ✦</p>
                <h2 id="preferencesModalTitle">Customize Preferences</h2>
            </div>
            <button class="close-btn" type="button" data-close aria-label="Close">×</button>
        </div>

        <form id="preferencesForm">
            <div class="form-field">
                <label>Where do you prefer to train?</label>
                <div class="choice-grid">
                    <label class="choice-card">
                        <input type="radio" name="trainingLocation" value="Gym">
                        <span class="choice-symbol">◈</span>
                        <strong>Gym</strong>
                        <small>Train at the gym</small>
                    </label>

                    <label class="choice-card">
                        <input type="radio" name="trainingLocation" value="In Home">
                        <span class="choice-symbol">⌂</span>
                        <strong>In Home</strong>
                        <small>Train at home</small>
                    </label>
                </div>
            </div>

            <div class="form-grid preferences-fields">
                <div class="form-field">
                    <label for="fitnessGoal">Fitness Goal</label>
                    <select id="fitnessGoal">
                        <option value="">Not selected</option>
                        <option>Build Strength</option>
                        <option>Improve Endurance</option>
                        <option>Stay Active</option>
                        <option>Improve Flexibility</option>
                        <option>General Wellness</option>
                    </select>
                </div>

                <div class="form-field">
                    <label for="favoriteActivity">Favorite Activity</label>
                    <select id="favoriteActivity">
                        <option value="">Not selected</option>
                        <option>Strength Training</option>
                        <option>Cardio</option>
                        <option>Yoga Flow</option>
                        <option>Indoor Cycling</option>
                    </select>
                </div>
            </div>

            <div class="modal-actions">
                <button class="cancel-btn" type="button" data-close>Cancel</button>
                <button class="primary-btn" type="submit">Save Preferences</button>
            </div>
        </form>
    </div>
</div>

<!-- FAVORITES MODAL -->
<div class="modal-overlay" id="favoritesModal" hidden>
    <div class="modal" role="dialog" aria-modal="true"
         aria-labelledby="favoritesModalTitle">

        <div class="modal-header">
            <div>
                <p class="eyebrow">YOUR FAVORITES ♡</p>
                <h2 id="favoritesModalTitle">Choose Favorite Workouts</h2>
                <p class="modal-description">Tap the heart to save an activity.</p>
            </div>
            <button class="close-btn" type="button" data-close aria-label="Close">×</button>
        </div>

        <div class="favorite-choice-grid">
            <button type="button" class="favorite-choice" data-favorite="Strength Training">
                <span class="choice-symbol">✦</span>
                <strong>Strength Training</strong>
                <span class="heart">♡</span>
            </button>

            <button type="button" class="favorite-choice" data-favorite="Cardio">
                <span class="choice-symbol">♥</span>
                <strong>Cardio</strong>
                <span class="heart">♡</span>
            </button>

            <button type="button" class="favorite-choice" data-favorite="Yoga Flow">
                <span class="choice-symbol">☼</span>
                <strong>Yoga Flow</strong>
                <span class="heart">♡</span>
            </button>

            <button type="button" class="favorite-choice" data-favorite="Indoor Cycling">
                <span class="choice-symbol">◉</span>
                <strong>Indoor Cycling</strong>
                <span class="heart">♡</span>
            </button>
        </div>

        <div class="modal-actions">
            <button class="cancel-btn" type="button" data-close>Cancel</button>
            <button class="primary-btn" type="button" id="saveFavoritesBtn">
                Save Favorites
            </button>
        </div>
    </div>
</div>

<!-- ACHIEVEMENTS MODAL -->
<div class="modal-overlay" id="badgesModal" hidden>
    <div class="modal" role="dialog" aria-modal="true"
         aria-labelledby="badgesModalTitle">

        <div class="modal-header">
            <div>
                <p class="eyebrow">YOUR MILESTONES ★</p>
                <h2 id="badgesModalTitle">Achievement Badges</h2>
            </div>
            <button class="close-btn" type="button" data-close aria-label="Close">×</button>
        </div>

        <div class="badge-grid">
            <div class="badge-card">
                <div class="badge-art">✦</div>
                <h3>First Workout</h3>
                <p>Complete your first workout.</p>
                <small id="badgeFirst">Locked</small>
            </div>

            <div class="badge-card">
                <div class="badge-art">★</div>
                <h3>Consistency Star</h3>
                <p>Be active on five different days.</p>
                <small id="badgeConsistency">Locked</small>
            </div>

            <div class="badge-card">
                <div class="badge-art">◈</div>
                <h3>Workout Explorer</h3>
                <p>Try three different workout types.</p>
                <small id="badgeExplorer">Locked</small>
            </div>
        </div>

        <div class="modal-actions">
            <button class="primary-btn" type="button" data-close>Done</button>
        </div>
    </div>
</div>

<!-- AVATAR INPUT -->
<input type="file" id="avatarInput" accept="image/*" hidden>

<!-- NOTIFICATION -->
<div class="toast" id="toast" role="status" aria-live="polite"></div>

</body>
</html>
