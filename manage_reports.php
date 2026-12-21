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

    $action = isset($_POST["action"]) ? $_POST["action"] : "update_status";

    if ($action === "delete") {

        $report_id = (int) $_POST["report_id"];

        $stmt = $conn->prepare("DELETE FROM report_updates WHERE report_id = ?");
        $stmt->bind_param("i", $report_id);
        $stmt->execute();

        $stmt = $conn->prepare("DELETE FROM feedback WHERE report_id = ?");
        $stmt->bind_param("i", $report_id);
        $stmt->execute();

        $stmt = $conn->prepare("DELETE FROM reports WHERE id = ?");
        $stmt->bind_param("i", $report_id);
        $stmt->execute();

        $message = "Report deleted successfully.";
        $message_type = "success";

    } elseif ($action === "update_status") {

        $report_id = (int) $_POST["report_id"];
        $new_status = $_POST["status"];
        $comment = trim($_POST["comment"]);
        $admin_id = (int) $_SESSION["user_id"];

        $allowed_status = ["Pending", "Under Review", "In Progress", "Resolved", "Rejected"];

        if (!in_array($new_status, $allowed_status)) {
            $message = "Invalid status.";
            $message_type = "error";
        } else {

            $stmt = $conn->prepare("UPDATE reports SET status = ? WHERE id = ?");
            $stmt->bind_param("si", $new_status, $report_id);
            $stmt->execute();

            $stmt = $conn->prepare(
                "INSERT INTO report_updates (report_id, user_id, status, comment)
                 VALUES (?, ?, ?, ?)"
            );

            $stmt->bind_param("iiss", $report_id, $admin_id, $new_status, $comment);

            if ($stmt->execute()) {
                $message = "Report status updated successfully.";
                $message_type = "success";
            } else {
                $message = "Failed to update status.";
                $message_type = "error";
            }
        }
    }
}

// Fetch all reports
$statuses = ["Pending", "Under Review", "In Progress", "Resolved", "Rejected"];

$status_filter = isset($_GET["status"]) ? $_GET["status"] : "";

if (!in_array($status_filter, $statuses)) {
    $status_filter = "";
}

$sql =
    "SELECT r.id, r.reference_code, r.title, r.location, r.status, r.created_at,
            COALESCE(u.full_name, r.reporter_name, 'Mtumiaji wa jamii') AS full_name,
            c.name AS category
     FROM reports r
     LEFT JOIN users u ON u.id = r.user_id
     JOIN categories c ON c.id = r.category_id";

if (!empty($status_filter)) {
    $sql .= " WHERE r.status = ?";
    $stmt = $conn->prepare($sql . " ORDER BY r.created_at DESC");
    $stmt->bind_param("s", $status_filter);
    $stmt->execute();
    $reports = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} else {
    $reports = $conn->query($sql . " ORDER BY r.created_at DESC")->fetch_all(MYSQLI_ASSOC);
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Manage Reports - Community Reporting Services</title>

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
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .card {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            padding: 28px;
        }

        .card .head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 14px;
            margin-bottom: 20px;
        }

        .card h2 {
            font-size: 22px;
        }

        .filter form {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .filter select {
            padding: 9px 14px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
            outline: none;
        }

        .filter button {
            padding: 9px 18px;
            border: none;
            border-radius: 8px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: #fff;
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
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

        .badge {
            font-size: 12px;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 20px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            white-space: nowrap;
        }

        .badge.Pending { background: #fefcbf; color: #975a16; }
        .badge.Under Review { background: #fef0d5; color: #b7791f; }
        .badge.In Progress { background: #bee3f8; color: #2b6cb0; }
        .badge.Resolved { background: #c6f6d5; color: #22543d; }
        .badge.Rejected { background: #fed7d7; color: #9b2c2c; }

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

        .btn-view {
            background: #ebf4ff;
            color: #2b6cb0;
        }

        .btn-view:hover {
            background: #bee3f8;
        }

        .btn-edit {
            background: #e6fffa;
            color: #285e61;
        }

        .btn-edit:hover {
            background: #b2f5ea;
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

        /* Status update modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal.show {
            display: flex;
        }

        .modal-box {
            background: #fff;
            border-radius: 14px;
            padding: 28px;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.3);
        }

        .modal-box h3 {
            font-size: 18px;
            margin-bottom: 18px;
        }

        .form-group {
            margin-bottom: 16px;
        }

        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            color: #4a5568;
            margin-bottom: 6px;
        }

        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 11px 14px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
            outline: none;
        }

        .modal-actions {
            display: flex;
            gap: 12px;
            justify-content: flex-end;
        }

        .btn-save {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: #fff;
            padding: 10px 20px;
        }

        .btn-cancel {
            background: #e2e8f0;
            color: #4a5568;
            padding: 10px 20px;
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

            <div class="head">

                <h2>Manage Reports</h2>

                <div class="filter">

                    <form method="GET">

                        <select name="status">

                            <option value="All">All Statuses</option>

                            <?php foreach ($statuses as $s): ?>

                                <option
                                    value="<?php echo $s; ?>"
                                    <?php echo ($status_filter === $s) ? "selected" : ""; ?>
                                >

                                    <?php echo $s; ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                        <button type="submit">Filter</button>

                    </form>

                </div>

            </div>

            <?php if (!empty($message)): ?>

                <div class="message <?php echo htmlspecialchars($message_type); ?>">

                    <?php echo htmlspecialchars($message); ?>

                </div>

            <?php endif; ?>

            <div class="table-wrap">

                <?php if (empty($reports)): ?>

                    <p class="empty">No reports found.</p>

                <?php else: ?>

                    <table>

                        <thead>

                            <tr>

                                <th>ID</th>

                                <th>Citizen</th>

                                <th>Title</th>

                                <th>Category</th>

                                <th>Location</th>

                                <th>Status</th>

                                <th>Date</th>

                                <th>Action</th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($reports as $report): ?>

                                <tr>

                                    <td>

                                        <strong>#<?php echo (int) $report["id"]; ?></strong>

                                        <div style="font-size:12px; color:#718096; margin-top:2px;">
                                            <?php echo htmlspecialchars($report["reference_code"]); ?>
                                        </div>

                                    </td>

                                    <td>

                                        <?php echo htmlspecialchars($report["full_name"]); ?>

                                    </td>

                                    <td>

                                        <?php echo htmlspecialchars($report["title"]); ?>

                                    </td>

                                    <td>

                                        <?php echo htmlspecialchars($report["category"]); ?>

                                    </td>

                                    <td>

                                        <?php echo htmlspecialchars($report["location"]); ?>

                                    </td>

                                    <td>

                                        <span class="badge <?php echo htmlspecialchars($report["status"]); ?>">

                                            <?php echo htmlspecialchars($report["status"]); ?>

                                        </span>

                                    </td>

                                    <td>

                                        <?php echo date("d M Y", strtotime($report["created_at"])); ?>

                                    </td>

                                    <td>

                                        <a class="btn btn-view" href="report_details.php?id=<?php echo (int) $report["id"]; ?>">View</a>

                                        <button
                                            class="btn btn-edit"
                                            onclick="openModal(<?php echo (int) $report["id"]; ?>, '<?php echo htmlspecialchars($report["title"], ENT_QUOTES); ?>')"
                                        >
                                            Update
                                        </button>

                                        <form method="POST" style="display:inline;"
                                              onsubmit="return confirm('Delete report <?php echo htmlspecialchars($report["title"], ENT_QUOTES); ?>?');">

                                            <?php echo csrf_field(); ?>

                                            <input type="hidden" name="action" value="delete">

                                            <input type="hidden" name="report_id" value="<?php echo (int) $report["id"]; ?>">

                                            <button type="submit" class="btn btn-delete">Delete</button>

                                        </form>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                <?php endif; ?>

            </div>

        </div>

    </div>

    <!-- Status update modal -->
    <div class="modal" id="statusModal">

        <div class="modal-box">

            <h3>Update Status</h3>

            <p id="modalTitle" style="color:#718096; font-size:14px; margin-bottom:16px;"></p>

            <form method="POST">

                <?php echo csrf_field(); ?>

                <input type="hidden" name="action" value="update_status">

                <input type="hidden" name="report_id" id="modalReportId">

                <div class="form-group">

                    <label for="status">New Status</label>

                    <select name="status" id="modalStatus">

                        <?php foreach ($statuses as $s): ?>

                            <option value="<?php echo $s; ?>"><?php echo $s; ?></option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="form-group">

                    <label for="comment">Comment</label>

                    <textarea name="comment" id="modalComment" rows="3" placeholder="Add a comment (optional)"></textarea>

                </div>

                <div class="modal-actions">

                    <button type="button" class="btn btn-cancel" onclick="closeModal()">Cancel</button>

                    <button type="submit" class="btn btn-save">Save</button>

                </div>

            </form>

        </div>

    </div>

    <script>

        function openModal(id, title) {

            document.getElementById("modalReportId").value = id;
            document.getElementById("modalTitle").textContent = "Report #" + id + " - " + title;
            document.getElementById("statusModal").classList.add("show");
        }

        function closeModal() {
            document.getElementById("statusModal").classList.remove("show");
        }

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