```php
<?php
session_start();

/* =========================================
   FORT WORTH, TEXAS AIRBNB ANALYTICS SYSTEM
   ADMINISTRATOR ACCOUNT
   ========================================= */

// Fixed administrator credentials
$admin_email = "fortworth@gmail.com";
$admin_password = "FortWorthAirbnb123!!";

// Login error message
$error_message = "";


/* =========================================
   LOGOUT ADMINISTRATOR
   ========================================= */

if (isset($_GET["logout"]) && $_GET["logout"] == "1") {

    $_SESSION = array();

    session_destroy();

    header("Location: login_interface.php");
    exit();

}


/* =========================================
   CHECK ADMINISTRATOR SESSION
   ========================================= */

if (
    isset($_SESSION["admin_logged_in"]) &&
    $_SESSION["admin_logged_in"] === true
) {

    header("Location: ../dashboard/dashboard.php");
    exit();

}


/* =========================================
   PROCESS LOGIN FORM
   ========================================= */

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = "";
    $password = "";

    if (isset($_POST["email"])) {
        $email = trim($_POST["email"]);
    }

    if (isset($_POST["password"])) {
        $password = $_POST["password"];
    }


    /* =====================================
       VALIDATE LOGIN INPUTS
       ===================================== */

    if ($email == "" || $password == "") {

        $error_message = "Please enter your email and password.";

    } else {


        /* =================================
           VERIFY ADMINISTRATOR CREDENTIALS
           ================================= */

        if (
            strtolower($email) == strtolower($admin_email) &&
            $password === $admin_password
        ) {

            // Generate a new session ID after login
            session_regenerate_id(true);

            // Store administrator session information
            $_SESSION["admin_logged_in"] = true;
            $_SESSION["admin_email"] = $admin_email;
            $_SESSION["admin_name"] = "Administrator";
            $_SESSION["admin_role"] = "Administrator";


            /* =============================
               SUCCESSFUL LOGIN
               ============================= */

            header("Location: ../dashboard/dashboard.php");
            exit();

        } else {

            $error_message = "Invalid email address or password.";

        }

    }

}

?>


<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description" content="Administrator login for the Fort Worth, Texas Airbnb Pricing and Listing Performance Optimization System.">

    <title>Administrator Login | Fort Worth Airbnb Analytics</title>

    <link rel="stylesheet" href="login_design.css">

    <script src="login.js" defer></script>

</head>

<body>

<div id="loader">
    <div class="spinner"></div>
    <p>Loading...</p>
</div>

<main class="login_container">

    <section class="login_card">

        <header class="login_header">

            <div class="system_logo" style="
                display: inline-flex;
                width: auto;
                height: auto;
                min-height: 0;
                padding: 10px 16px;
                margin: 0 auto 12px;
                white-space: nowrap;
                justify-content: center;
                align-items: center;
            ">
                FORT WORTH, TEXAS
            </div>

            <p class="system_name">
                AIRBNB ANALYTICS
            </p>

            <h1>Administrator Login</h1>

            <p class="login_description">
                Sign in to access the Fort Worth Airbnb Pricing and Listing Performance Optimization System.
            </p>

        </header>


        <!-- LOGIN FORM -->

        <form
            class="login_form"
            id="loginForm"
            action="login_interface.php"
            method="POST"
            autocomplete="off"
        >

            <div class="form_group">

                <label for="email">
                    Email Address
                </label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter administrator email"
                    autocomplete="off"
                    required
                >

            </div>


            <div class="form_group">

                <label for="password">
                    Password
                </label>

                <div class="password_container">

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Enter your password"
                        autocomplete="new-password"
                        required
                    >

                    <button
                        type="button"
                        class="toggle_password"
                        id="togglePassword"
                        aria-label="Show password"
                        aria-controls="password"
                        aria-pressed="false"
                    >
                        Show
                    </button>

                </div>

            </div>


            <div class="login_options">

                <label class="remember_label" for="remember">

                    <input
                        type="checkbox"
                        id="remember"
                        name="remember"
                        value="yes"
                    >

                    <span>Remember Me</span>

                </label>

            </div>


            <?php if ($error_message != ""): ?>

                <div
                    class="error_message"
                    id="errorMessage"
                    role="alert"
                    aria-live="polite"
                >
                    <?php
                        echo htmlspecialchars(
                            $error_message,
                            ENT_QUOTES,
                            "UTF-8"
                        );
                    ?>
                </div>

            <?php endif; ?>


            <button
                type="submit"
                class="login_button"
                id="loginButton"
            >

                <span class="button_text">
                    Sign In
                </span>

            </button>

        </form>


        <!-- LOGIN FOOTER -->

        <footer class="login_footer">

            <p>
                Authorized Administrator Access Only
            </p>

            <p class="location_text">
                Fort Worth, Texas, USA
                <span>&copy; 2026</span>
            </p>

            <p class="location_text">
                Airbnb Pricing and Listing Performance Optimization System
            </p>

        </footer>

    </section>

</main>

</body>

</html>