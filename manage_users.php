<?php

require_once "security.php";

start_session();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

if ($_SESSION["role"] !== "admin") {
    header("Location: dashboard.php");
    exit;
}

require_once "database.php";

$message = "";
$message_type = "";

// Handle actions
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    verify_csrf();

    $action = $_POST["action"];
    $user_id = (int) $_POST["user_id"];

    if ($action === "toggle_role") {

        if ($user_id == $_SESSION["user_id"]) {
            $message = "You cannot change your own role.";
            $message_type = "error";
        } else {

            $stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();

            if ($row) {

                if ($row["role"] === "admin") {

                    $admin_count = $conn->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetch_row()[0];

                    if ($admin_count <= 1) {
                        $message = "Cannot demote the last admin account.";
                        $message_type = "error";
                    } else {

                        $stmt = $conn->prepare("UPDATE users SET role = 'citizen' WHERE id = ?");
                        $stmt->bind_param("i", $user_id);
                        $stmt->execute();

                        $message = "User role updated successfully.";
                        $message_type = "success";
                    }

                } else {

                    $stmt = $conn->prepare("UPDATE users SET role = 'admin' WHERE id = ?");
                    $stmt->bind_param("i", $user_id);
                    $stmt->execute();

                    $message = "User role updated successfully.";
                    $message_type = "success";
                }
            }
        }

    } elseif ($action === "delete") {

        $stmt = $conn->prepare("SELECT COUNT(*) FROM reports WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $report_count = $stmt->get_result()->fetch_row()[0];

        if ($report_count > 0) {
            $message = "Cannot delete user: they have " . $report_count . " report(s).";
            $message_type = "error";
        } else if ($user_id == $_SESSION["user_id"]) {
            $message = "You cannot delete your own account.";
            $message_type = "error";
        } else {
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();

            $message = "User deleted successfully.";
            $message_type = "success";
        }
    }
}

// Fetch all users
$users = $conn->query(
    "SELECT u.id, u.full_name, u.email, u.phone, u.role, u.created_at,
            (SELECT COUNT(*) FROM reports r WHERE r.user_id = u.id) AS report_count
     FROM users u
     ORDER BY u.created_at DESC"
)->fetch_all(MYSQLI_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Manage Users - Community Reporting Services</title>

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: "Segoe UI", Arial, sans-serif;
            background: #f3f4f6;
            color: #2d3748;
        }

        .topbar {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: #fff;
            padding: 18px 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
        }

        .topbar h1 {
            font-size: 20px;
        }

        .topbar .brand {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .menu-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            gap: 4px;
            width: 28px;
            height: 28px;
            cursor: pointer;
            padding: 0;
            text-decoration: none;
            transition: transform 0.2s;
        }

        .menu-btn:hover {
            transform: translateY(-2px);
        }

        .menu-btn span {
            display: block;
            width: 24px;
            height: 3px;
            background: #fff;
            border-radius: 3px;
        }

        .topbar .nav a {
            color: #fff;
            text-decoration: none;
            font-size: 14px;
            margin-left: 18px;
            font-weight: 600;
        }

        .topbar .nav a:hover {
            text-decoration: underline;
        }

        .container {
            max-width: 1150px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .card {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            padding: 28px;
        }

        .card h2 {
            font-size: 22px;
            margin-bottom: 20px;
        }

        .message {
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 14px;
            margin-bottom: 20px;
            text-align: center;
        }

        .message.error {
            background: #fff5f5;
            color: #e53e3e;
            border: 1px solid #fed7d7;
        }

        .message.success {
            background: #f0fff4;
            color: #38a169;
            border: 1px solid #c6f6d5;
        }

        .table-wrap {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        th {
            background: #f7fafc;
            color: #4a5568;
            text-transform: uppercase;
            font-size: 12px;
            letter-spacing: 0.5px;
            padding: 12px 14px;
            text-align: left;
            border-bottom: 2px solid #e2e8f0;
        }

        td {
            padding: 12px 14px;
            border-bottom: 1px solid #edf2f7;
        }

        tr:hover td {
            background: #f7fafc;
        }

        .role-badge {
            font-size: 12px;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 20px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .role-badge.admin {
            background: #fed7d7;
            color: #9b2c2c;
        }

        .role-badge.citizen {
            background: #bee3f8;
            color: #2b6cb0;
        }

        .btn {
            display: inline-block;
            padding: 7px 14px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            border: none;
            cursor: pointer;
        }

        .btn-role {
            background: #ebf8ff;
            color: #2b6cb0;
        }

        .btn-role:hover {
            background: #bee3f8;
        }

        .btn-delete {
            background: #fff5f5;
            color: #e53e3e;
        }

        .btn-delete:hover {
            background: #fed7d7;
        }

        .empty {
            text-align: center;
            color: #a0aec0;
            padding: 30px 0;
        }

        .link {
            display: inline-block;
            margin-top: 20px;
            font-size: 14px;
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }

        .link:hover {
            text-decoration: underline;
        }

    </style>

</head>

<body>

    <div class="topbar">

        <div class="brand">

            <a class="menu-btn" href="home.php" title="Rudi mwanzo">

                <span></span>

                <span></span>

                <span></span>

            </a>

            <h1>Community Reporting Services</h1>

        </div>

        <div class="nav">

            <a href="admindashboard.php">Dashboard</a>

            <a href="manage_reports.php">Reports</a>

            <a href="manage_users.php">Users</a>

            <a href="manage_categories.php">Categories</a>

            <a href="logout.php">Logout</a>

        </div>

    </div>

    <div class="container">

        <div class="card">

            <h2>Manage Users</h2>

            <?php if (!empty($message)): ?>

                <div class="message <?php echo htmlspecialchars($message_type); ?>">

                    <?php echo htmlspecialchars($message); ?>

                </div>

            <?php endif; ?>

            <div class="table-wrap">

                <table>

                    <thead>

                        <tr>

                            <th>ID</th>

                            <th>Full Name</th>

                            <th>Email</th>

                            <th>Phone</th>

                            <th>Role</th>

                            <th>Reports</th>

                            <th>Registered</th>

                            <th>Action</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php if (empty($users)): ?>

                            <tr>
                                <td colspan="8" class="empty">No users found.</td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($users as $user): ?>

                                <tr>

                                    <td>
                                        <strong>#<?php echo (int) $user["id"]; ?></strong>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($user["full_name"]); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($user["email"]); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($user["phone"]); ?>
                                    </td>

                                    <td>

                                        <span class="role-badge <?php echo htmlspecialchars($user["role"]); ?>">
                                            <?php echo htmlspecialchars($user["role"]); ?>
                                        </span>

                                    </td>

                                    <td>
                                        <?php echo (int) $user["report_count"]; ?>
                                    </td>

                                    <td>
                                        <?php echo date("d M Y", strtotime($user["created_at"])); ?>
                                    </td>

                                    <td>

                                        <form method="POST" style="display:inline;">

                                            <?php echo csrf_field(); ?>

                                            <input type="hidden" name="action" value="toggle_role">

                                            <input type="hidden" name="user_id" value="<?php echo (int) $user["id"]; ?>">

                                            <button type="submit" class="btn btn-role">
                                                Make <?php echo ($user["role"] === "admin") ? "Citizen" : "Admin"; ?>
                                            </button>

                                        </form>

                                        <form method="POST" style="display:inline;"
                                              onsubmit="return confirm('Delete user <?php echo htmlspecialchars($user["email"], ENT_QUOTES); ?>?');">

                                            <?php echo csrf_field(); ?>

                                            <input type="hidden" name="action" value="delete">

                                            <input type="hidden" name="user_id" value="<?php echo (int) $user["id"]; ?>">

                                            <button
                                                type="submit"
                                                class="btn btn-delete"
                                                <?php echo ($user["id"] == $_SESSION["user_id"]) ? "disabled" : ""; ?>
                                            >
                                                Delete
                                            </button>

                                        </form>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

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

    </script>

</body>

</html>