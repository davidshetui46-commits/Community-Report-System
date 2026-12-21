<?php

require_once "security.php";

start_session();

require_once "database.php";

$message = "";

// Simple brute-force protection
$max_attempts = 5;
$lockout_seconds = 15 * 60;

if (
    $_SERVER["REQUEST_METHOD"] == "POST" &&
    isset($_SESSION["login_attempts"]) &&
    $_SESSION["login_attempts"] >= $max_attempts
) {
    $lock_until = isset($_SESSION["login_lockout"]) ? (int) $_SESSION["login_lockout"] : 0;
    if (time() < $lock_until) {
        $message = "Too many failed login attempts. Please try again in " . ceil(($lock_until - time()) / 60) . " minute(s).";
    } else {
        $_SESSION["login_attempts"] = 0;
        unset($_SESSION["login_lockout"]);
    }
}

// Show registration success message
if (isset($_GET["registered"]) && empty($message)) {
    $message = "Registration successful. Please login.";
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    if (empty($message)) {
        verify_csrf();
    }

    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    if (empty($email) || empty($password)) {

        $message = "Please enter email and password.";

    } else {

        $stmt = $conn->prepare(
            "SELECT id, full_name, email, password, role
             FROM users
             WHERE email = ?"
        );

        $stmt->bind_param("s", $email);

        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows == 1) {

            $user = $result->fetch_assoc();

            // Verify password
            if (password_verify($password, $user["password"])) {

                // Only administrators log in. Citizens report without an account.
                if ($user["role"] !== "admin") {

                    $message = "This login is for administrators only. Citizens can report issues without an account.";

                } else {

                    // Session fixation protection
                    session_regenerate_id(true);

                    unset($_SESSION["login_attempts"], $_SESSION["login_lockout"]);

                    // Store user information in session
                    $_SESSION["user_id"] = $user["id"];
                    $_SESSION["full_name"] = $user["full_name"];
                    $_SESSION["email"] = $user["email"];
                    $_SESSION["role"] = $user["role"];

                    header("Location: admindashboard.php");
                    exit;
                }

            } else {

                // Register failed attempt
                $_SESSION["login_attempts"] = (isset($_SESSION["login_attempts"]) ? $_SESSION["login_attempts"] : 0) + 1;
                $_SESSION["login_lockout"] = time() + $lockout_seconds;

                $message = "Incorrect password.";
            }

        } else {

            $_SESSION["login_attempts"] = (isset($_SESSION["login_attempts"]) ? $_SESSION["login_attempts"] : 0) + 1;
            $_SESSION["login_lockout"] = time() + $lockout_seconds;

            $message = "Account not found.";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Login - Community Reporting Services</title>

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: "Segoe UI", Arial, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            animation: fadeIn 0.6s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .login-box {
            background: #ffffff;
            padding: 45px 40px;
            border-radius: 18px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.25);
            width: 100%;
            max-width: 420px;
            animation: slideUp 0.5s ease;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .brand {
            text-align: center;
            margin-bottom: 28px;
        }

        .brand h1 {
            font-size: 22px;
            color: #2d3748;
            font-weight: 700;
        }

        .brand p {
            color: #718096;
            font-size: 14px;
            margin-top: 4px;
        }

        .message {
            background: #fff5f5;
            color: #e53e3e;
            border: 1px solid #fed7d7;
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 14px;
            margin-bottom: 18px;
            text-align: center;
        }

        .message.success {
            background: #f0fff4;
            color: #38a169;
            border-color: #c6f6d5;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            color: #4a5568;
            margin-bottom: 8px;
        }

        .form-group input {
            width: 100%;
            padding: 13px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 15px;
            color: #2d3748;
            outline: none;
            transition: border-color 0.3s, box-shadow 0.3s;
        }

        .password-wrap {
            position: relative;
        }

        .password-wrap input {
            padding-right: 46px;
        }

        .toggle-password {
            position: absolute;
            top: 50%;
            right: 14px;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: #a0aec0;
            line-height: 1;
            padding: 0;
            display: flex;
        }

        .toggle-password svg {
            width: 22px;
            height: 22px;
        }

        .toggle-password:hover {
            color: #667eea;
        }

        .form-group input:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.15);
        }

        .btn-login {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 10px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: #fff;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .btn-login:hover {
            transform: translateY(-2px);
        }

        .footer {
            text-align: center;
            margin-top: 22px;
            font-size: 14px;
            color: #718096;
        }

        .footer a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }

        .footer a:hover {
            text-decoration: underline;
        }

        .back-link {
            display: block;
            text-align: center;
            margin-top: 18px;
            font-size: 13px;
            color: #a0aec0;
            text-decoration: none;
        }

        .back-link:hover {
            color: #667eea;
        }

    </style>

</head>

<body>

    <div class="login-box">

        <div class="brand">

            <h1>Community Reporting Services</h1>

            <p>Administrator Login</p>

        </div>

        <?php if (!empty($message)): ?>

            <div class="message <?php echo isset($_GET["registered"]) ? "success" : ""; ?>">

                <?php echo htmlspecialchars($message); ?>

            </div>

        <?php endif; ?>

        <form method="POST">

            <?php echo csrf_field(); ?>

            <div class="form-group">

                <label for="email">Email Address</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="you@example.com"
                    required
                >

            </div>

            <div class="form-group">

                <label for="password">Password</label>

                <div class="password-wrap">

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Enter your password"
                        required
                    >

                    <button
                        type="button"
                        class="toggle-password"
                        onclick="togglePassword('password', this)"
                        title="Show/Hide password"
                        aria-label="Show/Hide password"
                    >
                        <svg class="eye-open" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="eye-closed" style="display:none" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                    </button>

                </div>

            </div>

            <button type="submit" class="btn-login">
                Log In
            </button>

        </form>

        <div class="footer">

            Want to report an issue?
            <a href="report.php">Report without an account</a>

        </div>

        <a class="back-link" href="index.php">&larr; Back to Home</a>

    </div>

    <script>

        window.addEventListener("DOMContentLoaded", function () {

            var success = document.querySelector(".message.success");

            if (success) {

                setTimeout(function () {

                    success.style.transition = "opacity 0.6s ease";
                    success.style.opacity = "0";

                    setTimeout(function () {
                        success.remove();
                    }, 600);
                }, 1000);
            }
        });

        function togglePassword(id, button) {

            var input = document.getElementById(id);
            var eyeOpen = button.querySelector(".eye-open");
            var eyeClosed = button.querySelector(".eye-closed");

            if (input.type === "password") {

                input.type = "text";
                eyeOpen.style.display = "none";
                eyeClosed.style.display = "block";

            } else {

                input.type = "password";
                eyeOpen.style.display = "block";
                eyeClosed.style.display = "none";
            }
        }

    </script>

</body>

</html>