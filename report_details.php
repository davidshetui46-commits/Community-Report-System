<?php

require_once "security.php";

start_session();

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    redirect_to("login.php");
}

require_once "database.php";

if (!isset($_GET["id"])) {
    redirect_to("manage_reports.php");
}

$report_id = (int) $_GET["id"];
$user_id = (int) $_SESSION["user_id"];

// Fetch report details
$stmt = $conn->prepare(
    "SELECT r.id, r.reference_code, r.title, r.description, r.location, r.image, r.status, r.created_at,
            r.reporter_name, r.reporter_phone,
            COALESCE(u.full_name, r.reporter_name, 'Mtumiaji wa jamii') AS full_name,
            u.email, c.name AS category
     FROM reports r
     LEFT JOIN users u ON u.id = r.user_id
     JOIN categories c ON c.id = r.category_id
     WHERE r.id = ?
     LIMIT 1"
);

$stmt->bind_param("i", $report_id);
$stmt->execute();
$report = $stmt->get_result()->fetch_assoc();

if (!$report) {
    redirect_to("manage_reports.php");
}

// Fetch report updates history
$stmt = $conn->prepare(
    "SELECT ru.status, ru.comment, ru.created_at, COALESCE(u.full_name, 'Mamlaka') AS full_name
     FROM report_updates ru
     LEFT JOIN users u ON u.id = ru.user_id
     WHERE ru.report_id = ?
     ORDER BY ru.created_at DESC"
);

$stmt->bind_param("i", $report_id);
$stmt->execute();
$updates = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$message = "";
$message_type = "";
$is_admin = ($_SESSION["role"] === "admin");

$status_swahili = [
    "Pending" => "Inasubiri",
    "Under Review" => "Inakaguliwa",
    "In Progress" => "Inaendelea",
    "Resolved" => "Imetatuliwa",
    "Rejected" => "Imekataliwa",
];

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    verify_csrf();

    // Handle citizen feedback for resolved report
    if (isset($_POST["feedback_submit"]) && !$is_admin && $report["status"] === "Resolved") {

        $rating = (int) $_POST["rating"];
        $feedback_comment = trim($_POST["feedback_comment"]);

        if ($rating < 1 || $rating > 5) {
            $message = "Please select a valid rating.";
            $message_type = "error";
        } else {

            $stmt = $conn->prepare(
                "INSERT INTO feedback (report_id, user_id, rating, comment)
                 VALUES (?, ?, ?, ?)"
            );

            $stmt->bind_param("iiss", $report_id, $user_id, $rating, $feedback_comment);

            if ($stmt->execute()) {
                header("Location: report_details.php?id=" . $report_id . "&feedback=1");
                exit;
            } else {
                $message = "Failed to submit feedback.";
                $message_type = "error";
            }
        }
    }

    // Handle admin status update
    if ($is_admin) {

        $new_status = isset($_POST["status"]) ? $_POST["status"] : "";
        $comment = isset($_POST["comment"]) ? trim($_POST["comment"]) : "";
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
                header("Location: report_details.php?id=" . $report_id . "&updated=1");
                exit;
            } else {
                $message = "Failed to update status.";
                $message_type = "error";
            }
        }
    }
}

if (isset($_GET["updated"])) {
    $message = "Report status updated successfully.";
    $message_type = "success";
}

if (isset($_GET["feedback"])) {
    $message = "Feedback submitted successfully. Thank you!";
    $message_type = "success";
}

// Fetch existing feedback for this report from this citizen
$existing_feedback = null;

if (!$is_admin) {

    $stmt = $conn->prepare(
        "SELECT rating, comment, created_at
         FROM feedback
         WHERE report_id = ? AND user_id = ?
         ORDER BY created_at DESC
         LIMIT 1"
    );

    $stmt->bind_param("ii", $report_id, $user_id);
    $stmt->execute();
    $existing_feedback = $stmt->get_result()->fetch_assoc();
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Report Details - Community Reporting Services</title>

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
            max-width: 800px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .card {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            padding: 36px;
        }

        .card .head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 18px;
        }

        .card h2 {
            font-size: 24px;
        }

        .badge {
            font-size: 13px;
            font-weight: 700;
            padding: 6px 14px;
            border-radius: 20px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .badge.Pending { background: #fefcbf; color: #975a16; }
        .badge.Under Review, .badge.In Progress { background: #bee3f8; color: #2b6cb0; }
        .badge.Resolved { background: #c6f6d5; color: #22543d; }
        .badge.Rejected { background: #fed7d7; color: #9b2c2c; }

        .meta {
            color: #718096;
            font-size: 14px;
            margin-bottom: 20px;
        }

        .status-tracker {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 24px;
            padding: 16px;
            background: #f7fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
        }

        .status-tracker .st-label {
            width: 100%;
            font-size: 13px;
            font-weight: 700;
            color: #4a5568;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }

        .status-step {
            flex: 1;
            min-width: 90px;
            text-align: center;
            font-size: 12px;
            font-weight: 700;
            color: #a0aec0;
            background: #fff;
            border: 2px solid #e2e8f0;
            border-radius: 20px;
            padding: 6px 8px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .status-step-form {
            flex: 1;
            min-width: 90px;
            margin: 0;
        }

        .status-step-form .status-step {
            width: 100%;
            font-family: inherit;
            cursor: pointer;
            transition: transform 0.15s, box-shadow 0.15s;
        }

        .status-step-form .status-step:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.08);
        }

        .status-step.current.Pending {
            border-color: #ecc94b;
            background: #fefcbf;
            color: #975a16;
        }

        .status-step.current.Under_Review {
            border-color: #b7791f;
            background: #fef0d5;
            color: #b7791f;
        }

        .status-step.current.In_Progress {
            border-color: #4299e1;
            background: #bee3f8;
            color: #2b6cb0;
        }

        .status-step.current.Resolved {
            border-color: #48bb78;
            background: #c6f6d5;
            color: #22543d;
        }

        .status-step.current.Rejected {
            border-color: #f56565;
            background: #fed7d7;
            color: #9b2c2c;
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

        .detail-row {
            display: flex;
            padding: 14px 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .detail-row .label {
            width: 150px;
            font-weight: 700;
            color: #4a5568;
            font-size: 14px;
        }

        .detail-row .value {
            flex: 1;
            font-size: 15px;
            color: #2d3748;
        }

        .report-image {
            width: 100%;
            max-height: 380px;
            object-fit: cover;
            border-radius: 12px;
            margin-top: 20px;
        }

        .status-update {
            margin-top: 26px;
            background: #f7fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 20px;
        }

        .status-update h3 {
            font-size: 16px;
            margin-bottom: 14px;
        }

        .status-update form {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            align-items: flex-end;
        }

        .status-update select,
        .status-update input,
        .status-update textarea {
            padding: 10px 12px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
            outline: none;
            flex: 1;
            min-width: 160px;
        }

        .status-update input,
        .status-update textarea {
            flex: 2;
            resize: vertical;
        }

        .btn-save {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: #fff;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
        }

        .feedback-box {
            margin-top: 26px;
            background: #f0fff4;
            border: 2px solid #c6f6d5;
            border-radius: 12px;
            padding: 20px;
        }

        .feedback-box h3 {
            font-size: 16px;
            margin-bottom: 6px;
            color: #22543d;
        }

        .feedback-box .fb-note {
            font-size: 13px;
            color: #276749;
            margin-bottom: 14px;
        }

        .rating-group {
            display: flex;
            gap: 14px;
            flex-wrap: wrap;
            margin-bottom: 14px;
        }

        .rating-group label {
            display: flex;
            flex-direction: column;
            align-items: center;
            font-size: 18px;
            font-weight: 800;
            color: #718096;
            cursor: pointer;
            border: 2px solid #e2e8f0;
            border-radius: 50%;
            width: 44px;
            height: 44px;
            justify-content: center;
            background: #fff;
            transition: all 0.2s;
        }

        .rating-group label:hover {
            border-color: #48bb78;
            color: #22543d;
        }

        .rating-group input {
            display: none;
        }

        .rating-group input:checked + label {
            background: #48bb78;
            border-color: #2f855a;
            color: #fff;
        }

        .feedback-box textarea {
            width: 100%;
            padding: 12px 14px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
            resize: vertical;
            min-height: 80px;
            outline: none;
            margin-bottom: 14px;
        }

        .feedback-box textarea:focus {
            border-color: #48bb78;
            box-shadow: 0 0 0 4px rgba(72, 187, 120, 0.15);
        }

        .btn-feedback {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            background: #48bb78;
            color: #fff;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
        }

        .btn-feedback:hover {
            background: #38a169;
        }

        .my-feedback {
            margin-top: 14px;
            background: #fff;
            border: 1px solid #c6f6d5;
            border-radius: 10px;
            padding: 14px 16px;
            font-size: 14px;
        }

        .my-feedback .stars {
            color: #ecc94b;
            font-size: 18px;
            letter-spacing: 2px;
            margin-bottom: 4px;
        }

        .my-feedback .fc {
            color: #4a5568;
        }

        .updates {
            margin-top: 26px;
        }

        .updates h3 {
            font-size: 17px;
            margin-bottom: 14px;
        }

        .update-item {
            border-left: 4px solid #667eea;
            background: #f7fafc;
            padding: 12px 16px;
            border-radius: 0 10px 10px 0;
            margin-bottom: 12px;
        }

        .update-item .u-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 4px;
        }

        .update-item .u-from {
            font-size: 13px;
            color: #718096;
        }

        .empty {
            text-align: center;
            color: #a0aec0;
            font-size: 14px;
            padding: 20px 0;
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

            <a href="logout.php">Logout</a>

        </div>

    </div>

    <div class="container">

        <div class="card">

            <div class="head">

                <h2>
                    #<?php echo (int) $report["id"]; ?> -
                    <?php echo htmlspecialchars($report["title"]); ?>
                </h2>

                <span class="badge <?php echo htmlspecialchars($report["status"]); ?>">
                    <?php echo htmlspecialchars($report["status"]); ?>
                </span>

            </div>

            <p class="meta">
                Submitted by
                <?php echo htmlspecialchars($report["full_name"]); ?>
                &middot;
                <?php echo date("d M Y, H:i", strtotime($report["created_at"])); ?>
            </p>

            <div class="status-tracker">

                <div class="st-label">Report Progress - Click a step to update the status</div>

                <?php
                $order = ["Pending", "Under Review", "In Progress", "Resolved"];
                $current = $report["status"];
                $is_rejected = ($current === "Rejected");
                ?>

                <?php foreach ($order as $s): ?>

                    <?php
                    $css_class = "status-step";
                    if (!$is_rejected && $s === $current) {
                        $css_class .= " current " . str_replace(" ", "_", $s);
                    }
                    ?>

                    <form method="POST" class="status-step-form">

                        <?php echo csrf_field(); ?>

                        <input type="hidden" name="status" value="<?php echo $s; ?>">

                        <input
                            type="hidden"
                            name="comment"
                            value="<?php echo htmlspecialchars("Hali imesasishwa hadi " . $status_swahili[$s]); ?>"
                        >

                        <button type="submit" class="<?php echo $css_class; ?>">

                            <?php echo ($s === $current && !$is_rejected) ? "&#10003; " : ""; ?>

                            <?php echo $s; ?>

                        </button>

                    </form>

                <?php endforeach; ?>

                <form method="POST" class="status-step-form">

                    <?php echo csrf_field(); ?>

                    <input type="hidden" name="status" value="Rejected">

                    <input type="hidden" name="comment" value="Hali imesasishwa hadi Imekataliwa">

                    <button type="submit" class="status-step <?php echo $is_rejected ? "current Rejected" : ""; ?>">

                        <?php echo $is_rejected ? "&#10007; " : ""; ?>

                        Rejected

                    </button>

                </form>

            </div>

            <?php if (!empty($message)): ?>

                <div class="message <?php echo htmlspecialchars($message_type); ?>">

                    <?php echo htmlspecialchars($message); ?>

                </div>

            <?php endif; ?>

            <div class="detail-row">

                <div class="label">Reference</div>

                <div class="value"><?php echo htmlspecialchars($report["reference_code"]); ?></div>

            </div>

            <div class="detail-row">

                <div class="label">Category</div>

                <div class="value">
                    <?php echo htmlspecialchars($report["category"]); ?>
                </div>

            </div>

            <div class="detail-row">

                <div class="label">Location</div>

                <div class="value"><?php echo htmlspecialchars($report["location"]); ?></div>

            </div>

            <div class="detail-row">

                <div class="label">Contact</div>

                <div class="value">
                    <?php
                    $contact = [];
                    if (!empty($report["full_name"])) {
                        $contact[] = htmlspecialchars($report["full_name"]);
                    }
                    if (!empty($report["reporter_phone"])) {
                        $contact[] = htmlspecialchars($report["reporter_phone"]);
                    }
                    echo empty($contact) ? "Not provided" : implode(" &middot; ", $contact);
                    ?>
                </div>

            </div>

            <div class="detail-row">

                <div class="label">Submission Date</div>

                <div class="value">
                    <?php echo date("d M Y, H:i", strtotime($report["created_at"])); ?>
                </div>

            </div>

            <div class="detail-row">

                <div class="label">Current Status</div>

                <div class="value">
                    <?php echo htmlspecialchars($report["status"]); ?>
                </div>

            </div>

            <div class="detail-row">

                <div class="label">Description</div>

                <div class="value">
                    <?php echo htmlspecialchars($report["description"]); ?>
                </div>

            </div>

            <?php if (!empty($report["image"])): ?>

                <img
                    class="report-image"
                    src="<?php echo htmlspecialchars($report["image"]); ?>"
                    alt="Report image"
                >

            <?php endif; ?>

            <?php if ($is_admin): ?>

                <div class="status-update">

                    <h3>Update Report Status</h3>

                    <form method="POST">

                        <?php echo csrf_field(); ?>

                        <select name="status">

                            <?php foreach (["Pending", "Under Review", "In Progress", "Resolved", "Rejected"] as $s): ?>

                                <option
                                    value="<?php echo $s; ?>"
                                    <?php echo ($report["status"] === $s) ? "selected" : ""; ?>
                                >

                                    <?php echo $s; ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                        <input type="text" name="comment" placeholder="Comment (optional)">

                        <button type="submit" class="btn-save">Update Status</button>

                    </form>

                </div>

            <?php endif; ?>

            <?php if (!$is_admin && $report["status"] === "Resolved"): ?>

                <div class="feedback-box">

                    <?php if ($existing_feedback): ?>

                        <h3>Feedback Submitted</h3>

                        <div class="my-feedback">

                            <div class="stars">

                                <?php echo str_repeat("&#9733;", $existing_feedback["rating"]); ?>
                                <?php echo str_repeat("&#9734;", 5 - $existing_feedback["rating"]); ?>

                            </div>

                            <?php if (!empty($existing_feedback["comment"])): ?>

                                <p class="fc">
                                    <?php echo htmlspecialchars($existing_feedback["comment"]); ?>
                                </p>

                            <?php endif; ?>

                            <p style="color:#a0aec0; font-size:12px; margin-top:6px;">
                                Submitted on
                                <?php echo date("d M Y", strtotime($existing_feedback["created_at"])); ?>
                            </p>

                        </div>

                    <?php else: ?>

                        <h3>Report Resolved!</h3>

                        <p class="fb-note">
                            Hatue, tatizo lako limetatuliwa. Tungependa kusikia maoni yako:
                        </p>

                        <form method="POST">

                            <input type="hidden" name="feedback_submit" value="1">

                            <?php echo csrf_field(); ?>

                            <div class="rating-group">

                                <?php for ($r = 1; $r <= 5; $r++): ?>

                                    <input
                                        type="radio"
                                        name="rating"
                                        id="rating<?php echo $r; ?>"
                                        value="<?php echo $r; ?>"
                                        <?php echo $r === 5 ? "checked" : ""; ?>
                                    >

                                    <label for="rating<?php echo $r; ?>">
                                        <?php echo $r; ?>
                                    </label>

                                <?php endfor; ?>

                            </div>

                            <textarea
                                name="feedback_comment"
                                placeholder="Comment: share your experience..."
                            ></textarea>

                            <button type="submit" class="btn-feedback">Submit Feedback</button>

                        </form>

                    <?php endif; ?>

                </div>

            <?php endif; ?>

            <div class="updates">

                <h3>Status Updates</h3>

                <?php if (empty($updates)): ?>

                    <p class="empty">
                        No status updates yet.
                    </p>

                <?php else: ?>

                    <?php foreach ($updates as $update): ?>

                        <div class="update-item">

                            <div class="u-top">

                                <strong>
                                    <?php echo htmlspecialchars($update["status"]); ?>
                                </strong>

                                <span class="u-from">
                                    <?php echo htmlspecialchars($update["full_name"]); ?>
                                    &middot;
                                    <?php echo date("d M Y, H:i", strtotime($update["created_at"])); ?>
                                </span>

                            </div>

                            <?php if (!empty($update["comment"])): ?>

                                <p>
                                    <?php echo htmlspecialchars($update["comment"]); ?>
                                </p>

                            <?php endif; ?>

                        </div>

                    <?php endforeach; ?>

                <?php endif; ?>

            </div>

            <a class="link" href="javascript:history.back();">&larr; Back</a>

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