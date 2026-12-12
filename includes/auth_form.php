<?php

if (!isset($isSignup)) {
    http_response_code(403);
    exit;
}

$full_name = $full_name ?? '';
$email = $email ?? '';
$username = $username ?? '';
$identifier = $identifier ?? $email;
$error = $error ?? '';
$success = $success ?? '';

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <script src="../js/fitlife-appearance.js"></script>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        <?= $isSignup ? 'Sign Up' : 'Login' ?> | Fitora
    </title>

    <link rel="stylesheet" href="../css/auth.css">

    <script src="../js/auth-password.js" defer></script>

    <link rel="stylesheet" href="../css/fitlife-appearance.css">
</head>

<body>

<!-- HEADER -->

<header class="auth-header">

    <a href="login.php" class="logo">
        Fit<span>ora.</span>
    </a>

    <a href="<?= $isSignup ? 'login.php' : 'signup.php' ?>"
       class="outline-btn">

        <?= $isSignup ? 'Log in' : 'Sign up' ?>

    </a>

</header>


<main class="auth-container">

    <!-- LEFT SECTION -->

    <section class="visual-side">

        <span class="eyebrow">
            YOUR FITNESS SPACE
        </span>

        <div class="art">

            <div class="orbit orbit-1"></div>
            <div class="orbit orbit-2"></div>
            <div class="orbit orbit-3"></div>

            <svg class="dumbbell"
                 viewBox="0 0 200 150"
                 aria-hidden="true">

                <defs>

                    <linearGradient id="purpleGradient"
                                    x1="0%" y1="0%"
                                    x2="100%" y2="100%">

                        <stop offset="0%"
                              style="stop-color: var(--fl-accent)"/>

                        <stop offset="100%"
                              style="stop-color: var(--fl-primary)"/>

                    </linearGradient>

                </defs>

                <g transform="translate(100 75) rotate(-35)"
                   fill="url(#purpleGradient)">

                    <rect x="-47" y="-9"
                          width="94" height="18" rx="5"/>

                    <rect x="-65" y="-34"
                          width="23" height="68" rx="6"/>

                    <rect x="42" y="-34"
                          width="23" height="68" rx="6"/>

                    <rect x="-80" y="-22"
                          width="12" height="44" rx="4"/>

                    <rect x="68" y="-22"
                          width="12" height="44" rx="4"/>

                </g>

            </svg>


            <div class="floating pulse">

                <svg viewBox="0 0 100 35">

                    <path d="M0 20 H20 L30 5 L42 30
                             L55 15 L65 20 H100"
                          fill="none"
                          style="stroke: var(--fl-primary)"
                          stroke-width="3"/>

                </svg>

            </div>


            <div class="floating chart">

                <i></i>
                <i></i>
                <i></i>
                <i></i>
                <i></i>
                <i></i>

            </div>

        </div>


        <?php if ($isSignup): ?>

            <h1>
                Your journey starts <span>here.</span>
            </h1>

            <p>
                Build healthy habits, organize your routine
                and enjoy every step of your journey.
            </p>

        <?php else: ?>

            <h1>
                Move at your own <span>pace.</span>
            </h1>

            <p>
                Your workouts, daily routines and progress.
                All in one place.
            </p>

        <?php endif; ?>


        <div class="features">

            <div>

                <svg viewBox="0 0 24 24">
                    <path d="M6 7v10M3 9v6M18 7v10
                             M21 9v6M6 12h12"/>
                </svg>

                Training & Workouts

            </div>


            <div>

                <svg viewBox="0 0 24 24">
                    <rect x="3" y="5"
                          width="18" height="16" rx="3"/>
                    <path d="M7 3v5M17 3v5M3 11h18"/>
                </svg>

                Personal Schedule

            </div>


            <div>

                <svg viewBox="0 0 24 24">
                    <path d="M3 3v18h18
                             M7 15l5-5 4 3 5-7"/>
                </svg>

                Track Your Progress

            </div>

        </div>

    </section>


    <!-- RIGHT SECTION -->

    <section class="form-side">

        <div class="form-content">


            <div class="form-icon">

                <svg viewBox="0 0 24 24">

                    <?php if ($isSignup): ?>

                        <circle cx="9" cy="7" r="4"/>

                        <path d="M2 21v-2a7 7 0 0 1 14 0v2"/>

                        <path d="M19 7v6M16 10h6"/>

                    <?php else: ?>

                        <circle cx="12" cy="8" r="4"/>

                        <path d="M4 21v-2a8 8 0 0 1 16 0v2"/>

                    <?php endif; ?>

                </svg>

            </div>


            <span class="eyebrow">

                <?= $isSignup
                        ? 'GET STARTED'
                        : 'WELCOME TO FITORA' ?>

            </span>


            <h2>

                <?= $isSignup
                        ? 'Create account'
                        : 'Welcome back!' ?>

            </h2>


            <p class="subtitle">

                <?= $isSignup
                        ? 'Create your personal fitness space.'
                        : 'Enter your details to access your account.' ?>

            </p>


            <form id="<?= $isSignup ? 'signupForm' : 'loginForm' ?>"
                  method="POST"
                  action="<?= $isSignup
                          ? 'signup.php'
                          : 'login.php' ?>">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= e(csrf_token()) ?>">


                <!-- FULL NAME -->

                <?php if ($isSignup): ?>

                    <div class="field">

                        <label for="fullName">
                            Full name
                        </label>

                        <input type="text"
                               id="fullName"
                               name="full_name"
                               placeholder="Enter your full name"
                               autocomplete="name"
                               maxlength="100"
                               value="<?= e($full_name) ?>"
                               required>

                    </div>

                <?php endif; ?>


                <?php if ($isSignup): ?>

                    <div class="field">
                        <label for="username">Username</label>
                        <input type="text"
                               id="username"
                               autocapitalize="none"
                               spellcheck="false"
                               name="username"
                               placeholder="Choose a username"
                               autocomplete="username"
                               autocapitalize="none"
                               spellcheck="false"
                               minlength="3"
                               maxlength="30"
                               pattern="[A-Za-z0-9_]{3,30}"
                               title="Use 3 to 30 letters, numbers or underscores."
                               value="<?= e($username) ?>"
                               required>
                    </div>

                    <div class="field">
                        <label for="email">Email address</label>
                        <input type="email"
                               id="email"
                               name="email"
                               placeholder="Enter your email"
                               autocomplete="email"
                               maxlength="150"
                               value="<?= e($email) ?>"
                               required>
                    </div>

                <?php else: ?>

                    <div class="field">
                        <label for="identifier">Username or email</label>
                        <input type="text"
                               id="identifier"
                               name="identifier"
                               placeholder="Enter your username or email"
                               autocomplete="username"
                               autocapitalize="none"
                               spellcheck="false"
                               maxlength="150"
                               value="<?= e($identifier) ?>"
                               required>
                    </div>

                <?php endif; ?>


                <!-- PASSWORD -->

                <div class="field">

                    <label for="password">
                        Password
                    </label>

                    <div class="password-box">

                        <input type="password"
                               id="password"
                               name="password"
                               placeholder="Enter your password"

                               autocomplete="<?= $isSignup
                                       ? 'new-password'
                                       : 'current-password' ?>"

                                <?= $isSignup
                                        ? 'minlength="8"'
                                        : '' ?>

                               required>


                        <button type="button"
                                class="toggle-password"
                                data-target="password"
                                aria-label="Show password"
                                aria-pressed="false">

                            <svg viewBox="0 0 24 24">

                                <path d="M2 12s4-7 10-7
                                         10 7 10 7-4 7-10 7
                                         -10-7-10-7z"/>

                                <circle cx="12"
                                        cy="12" r="3"/>

                            </svg>

                        </button>

                    </div>

                </div>


                <!-- CONFIRM PASSWORD -->

                <?php if ($isSignup): ?>

                    <div class="field">

                        <label for="confirmPassword">
                            Confirm password
                        </label>

                        <div class="password-box">

                            <input type="password"
                                   id="confirmPassword"
                                   name="confirm_password"
                                   placeholder="Confirm your password"
                                   autocomplete="new-password"
                                   required>

                            <button type="button"
                                    class="toggle-password"
                                    data-target="confirmPassword"
                                    aria-label="Show password"
                                    aria-pressed="false">

                                <svg viewBox="0 0 24 24">

                                    <path d="M2 12s4-7 10-7
                                             10 7 10 7-4 7-10 7
                                             -10-7-10-7z"/>

                                    <circle cx="12"
                                            cy="12" r="3"/>

                                </svg>

                            </button>

                        </div>

                    </div>

                <?php endif; ?>


                <!-- ERROR MESSAGE -->

                <?php if (!empty($error)): ?>

                    <div class="message error"
                         role="alert">

                        <?= e($error) ?>

                    </div>

                <?php endif; ?>


                <!-- SUCCESS MESSAGE -->

                <?php if (!empty($success)): ?>

                    <div class="message success"
                         role="status">

                        <?= e($success) ?>

                    </div>

                <?php endif; ?>


                <p class="message error"
                   id="jsMessage"
                   role="alert"></p>


                <!-- SUBMIT BUTTON -->

                <button type="submit"
                        class="primary-btn">

                    <?= $isSignup
                            ? 'Create account'
                            : 'Log in' ?>

                    <span>→</span>

                </button>

            </form>


            <?php if (!$isSignup): ?>
                <p class="switch-page"><a href="forgot_password.php">Forgot password?</a></p>
            <?php endif; ?>

            <!-- SWITCH PAGE -->

            <p class="switch-page">

                <?php if ($isSignup): ?>

                    Already have an account?

                    <a href="login.php">
                        Log in
                    </a>

                <?php else: ?>

                    New to Fitora?

                    <a href="signup.php">
                        Create an account
                    </a>

                <?php endif; ?>

            </p>

        </div>

    </section>

</main>


<footer>

    © 2026 Fitora. All rights reserved.

</footer>

</body>
</html>
