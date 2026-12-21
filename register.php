<?php

require_once "security.php";

start_session();

require_once "database.php";

// Citizens no longer need accounts. This page only bootstraps the first
// administrator account and is disabled once an admin already exists.
$admin_exists = $conn->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetch_row()[0];

if ($admin_exists > 0) {
    redirect_to("login.php");
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    verify_csrf();

    $full_name = trim($_POST["full_name"]);
    $email = trim($_POST["email"]);
    $phone = trim($_POST["phone"]);
    $password = $_POST["password"];
    $confirm_password = $_POST["confirm_password"];

    // Check empty fields
    if (
        empty($full_name) ||
        empty($email) ||
        empty($phone) ||
        empty($password) ||
        empty($confirm_password)
    ) {
        $message = "Please fill in all fields.";
    }

    // Check valid email
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
    }

    // Check password match
    elseif ($password !== $confirm_password) {
        $message = "Passwords do not match.";
    }

    // Check password length
    elseif (strlen($password) < 6) {
        $message = "Password must be at least 6 characters.";
    }

    else {

        // Check if email already exists
        $stmt = $conn->prepare(
            "SELECT id FROM users WHERE email = ?"
        );

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows > 0) {

            $message = "Email already exists.";

        } else {

            // Hash password
            $hashed_password = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            // Insert administrator
            $stmt = $conn->prepare(
                "INSERT INTO users 
                (full_name, email, phone, password, role)
                VALUES (?, ?, ?, ?, 'admin')"
            );

            $stmt->bind_param(
                "ssss",
                $full_name,
                $email,
                $phone,
                $hashed_password
            );

            if ($stmt->execute()) {

                header("Location: login.php?registered=1");
                exit;

            } else {

                $message = "Registration failed. Please try again.";
            }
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

    <title>Register - Community Reporting Services</title>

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

        .register-box {
            background: #ffffff;
            padding: 18px 40px;
            border-radius: 18px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.25);
            width: 100%;
            max-width: 460px;
            animation: slideUp 0.5s ease;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .brand {
            text-align: center;
            margin-bottom: 8px;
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
            padding: 8px 16px;
            border-radius: 10px;
            font-size: 14px;
            margin-bottom: 10px;
            text-align: center;
        }

        .form-group {
            margin-bottom: 8px;
        }

        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            color: #4a5568;
            margin-bottom: 4px;
        }

        .form-group input {
            width: 100%;
            padding: 7px 14px;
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

        .btn-register {
            width: 100%;
            padding: 8px;
            border: none;
            border-radius: 10px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: #fff;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .btn-register:hover {
            transform: translateY(-2px);
        }

        .footer {
            text-align: center;
            margin-top: 10px;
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
            margin-top: 10px;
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

    <div class="register-box">

        <div class="brand">

            <h1>Community Reporting Services</h1>

            <p>One-time administrator setup</p>

        </div>

        <p style="text-align:center; color:#718096; font-size:13px; margin-bottom:14px;">
            Citizens report issues without an account. This page creates the first
            administrator only and closes automatically afterwards.
        </p>

        <?php if (!empty($message)): ?>

            <div class="message">

                <?php echo htmlspecialchars($message); ?>

            </div>

        <?php endif; ?>

        <form method="POST">

            <?php echo csrf_field(); ?>

            <div class="form-group">

                <label for="full_name">Full Name</label>

                <input
                    type="text"
                    id="full_name"
                    name="full_name"
                    placeholder="e.g. John Doe"
                    required
                >

            </div>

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

                <label for="phone">Phone Number</label>

                <input
                    type="text"
                    id="phone"
                    name="phone"
                    placeholder="e.g. 0712 345 678"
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
                        placeholder="Min 6 characters"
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

            <div class="form-group">

                <label for="confirm_password">Confirm Password</label>

                <div class="password-wrap">

                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        placeholder="Re-enter your password"
                        required
                    >

                    <button
                        type="button"
                        class="toggle-password"
                        onclick="togglePassword('confirm_password', this)"
                        title="Show/Hide password"
                        aria-label="Show/Hide password"
                    >
                        <svg class="eye-open" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="eye-closed" style="display:none" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                    </button>

                </div>

            </div>

            <button type="submit" class="btn-register">
                Create Account
            </button>

        </form>

        <div class="footer">

            Already have an account?
            <a href="login.php">Login here</a>

        </div>

        <a class="back-link" href="index.php">&larr; Back to Home</a>

    </div>

    <script>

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