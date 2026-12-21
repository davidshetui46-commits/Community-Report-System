<?php

require_once "security.php";

start_session();

require_once "database.php";

function tarehe_swahili($timestamp, $format = "d M Y, H:i")
{
    $miezi = [
        "Jan" => "Jan",
        "Feb" => "Feb",
        "Mar" => "Mac",
        "Apr" => "Apr",
        "May" => "Mei",
        "Jun" => "Jun",
        "Jul" => "Jul",
        "Aug" => "Ago",
        "Sep" => "Sep",
        "Oct" => "Okt",
        "Nov" => "Nov",
        "Dec" => "Des",
    ];

    return strtr(date($format, $timestamp), $miezi);
}

$message = "";
$message_type = "";
$status_swahili = [
    "Pending" => "Inasubiri",
    "Under Review" => "Inakaguliwa",
    "In Progress" => "Inaendelea",
    "Resolved" => "Imetatuliwa",
    "Rejected" => "Imekataliwa",
];
$report = null;
$updates = [];
$existing_feedback = null;

$ref = "";

if (isset($_POST["ref"])) {
    $ref = trim($_POST["ref"]);
} elseif (isset($_GET["ref"])) {
    $ref = trim($_GET["ref"]);
}

// Handle feedback submission from an anonymous citizen
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["feedback_submit"])) {

    verify_csrf();

    $report_id = (int) $_POST["report_id"];
    $rating = (int) $_POST["rating"];
    $feedback_comment = trim($_POST["feedback_comment"]);

    // Make sure the report exists and is resolved
    $stmt = $conn->prepare("SELECT status FROM reports WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $report_id);
    $stmt->execute();
    $check = $stmt->get_result()->fetch_assoc();

    if (!$check || $check["status"] !== "Resolved") {
        $message = "Maoni hayawezi kutumwa kwa ripoti hii.";
        $message_type = "error";
    } elseif ($rating < 1 || $rating > 5) {
        $message = "Tafadhali chagua tathmini halali.";
        $message_type = "error";
    } else {

        $user_id = null;

        $stmt = $conn->prepare(
            "INSERT INTO feedback (report_id, user_id, rating, comment)
             VALUES (?, ?, ?, ?)"
        );

        $stmt->bind_param("iiis", $report_id, $user_id, $rating, $feedback_comment);

        if ($stmt->execute()) {
            header("Location: track.php?ref=" . urlencode($ref) . "&feedback=1");
            exit;
        } else {
            $message = "Imeshindwa kutuma maoni.";
            $message_type = "error";
        }
    }
}

// Load the report by its reference code
if ($ref !== "") {

    $stmt = $conn->prepare(
        "SELECT r.id, r.reference_code, r.reporter_name, r.title, r.description,
                r.location, r.image, r.status, r.created_at, c.name AS category
         FROM reports r
         JOIN categories c ON c.id = r.category_id
         WHERE r.reference_code = ?
         LIMIT 1"
    );

    $stmt->bind_param("s", $ref);
    $stmt->execute();
    $report = $stmt->get_result()->fetch_assoc();

    if ($report) {

        $stmt = $conn->prepare(
            "SELECT ru.status, ru.comment, ru.created_at, u.full_name
             FROM report_updates ru
             LEFT JOIN users u ON u.id = ru.user_id
             WHERE ru.report_id = ?
             ORDER BY ru.created_at DESC"
        );

        $stmt->bind_param("i", $report["id"]);
        $stmt->execute();
        $updates = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $stmt = $conn->prepare(
            "SELECT rating, comment, created_at
             FROM feedback
             WHERE report_id = ?
             ORDER BY created_at DESC
             LIMIT 1"
        );

        $stmt->bind_param("i", $report["id"]);
        $stmt->execute();
        $existing_feedback = $stmt->get_result()->fetch_assoc();
    } else {
        $message = "Hakuna ripoti yenye namba hii. Tafadhali angalia namba uliyoingiza.";
        $message_type = "error";
    }
}

if (isset($_GET["submitted"])) {
    $message = "Ripoti yako imetumwa kikamilifu. Hifadhi namba yako ya kumbukumbu ili kufuatilia.";
    $message_type = "success";
}

if (isset($_GET["feedback"])) {
    $message = "Asante kwa maoni yako!";
    $message_type = "success";
}

?>

<!DOCTYPE html>
<html lang="sw">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Fuatilia Ripoti - Huduma za Kuripoti Jamii</title>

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

        .search-box {
            margin-top: 20px;
        }

        .search-box p {
            color: #718096;
            font-size: 14px;
            margin-bottom: 16px;
        }

        .search-box form {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .search-box input {
            flex: 1;
            min-width: 200px;
            padding: 13px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 15px;
            font-family: inherit;
            outline: none;
        }

        .search-box input:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.15);
        }

        .search-box button {
            padding: 13px 26px;
            border: none;
            border-radius: 10px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: #fff;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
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
        .badge.Under Review { background: #fef0d5; color: #b7791f; }
        .badge.In Progress { background: #bee3f8; color: #2b6cb0; }
        .badge.Resolved { background: #c6f6d5; color: #22543d; }
        .badge.Rejected { background: #fed7d7; color: #9b2c2c; }

        .ref-chip {
            display: inline-block;
            margin-top: 6px;
            background: #edf2f7;
            border: 1px dashed #a0aec0;
            color: #2d3748;
            font-size: 15px;
            font-weight: 700;
            letter-spacing: 1px;
            padding: 8px 16px;
            border-radius: 10px;
        }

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
            transition: opacity 0.4s ease;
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

            <a class="menu-btn" href="index.php" title="Rudi mwanzo">

                <span></span>

                <span></span>

                <span></span>

            </a>

            <h1>Huduma za Kuripoti Jamii</h1>

        </div>

        <div class="nav">

            <a href="report.php">Ripoti Tatizo</a>

            <a href="track.php">Fuatilia Ripoti</a>

        </div>

    </div>

    <div class="container">

        <div class="card">

            <h2>Fuatilia Ripoti Yako</h2>

            <p class="meta">
                Ingiza namba ya kumbukumbu uliyopewa ulipoweka ripoti.
            </p>

            <?php if (!empty($message)): ?>

                <div class="message <?php echo htmlspecialchars($message_type); ?>">

                    <?php echo htmlspecialchars($message); ?>

                </div>

            <?php endif; ?>

            <div class="search-box">

                <form method="GET">

                    <input
                        type="text"
                        name="ref"
                        placeholder="mf. CRS-4F8K2Q"
                        value="<?php echo htmlspecialchars($ref); ?>"
                        required
                    >

                    <button type="submit">Fuatilia</button>

                </form>

            </div>

            <?php if ($report): ?>

                <hr style="border:none; border-top:1px solid #e2e8f0; margin:26px 0;">

                <div class="head">

                    <h2>
                        <?php echo htmlspecialchars($report["title"]); ?>
                    </h2>

                    <span class="badge <?php echo htmlspecialchars($report["status"]); ?>">
                        <?php echo htmlspecialchars(isset($status_swahili[$report["status"]]) ? $status_swahili[$report["status"]] : $report["status"]); ?>
                    </span>

                </div>

                <div>
                    Namba ya Kumbukumbu:
                    <span class="ref-chip"><?php echo htmlspecialchars($report["reference_code"]); ?></span>
                </div>

                <p class="meta" style="margin-top:14px;">
                    Ilitumwa
                    <?php echo tarehe_swahili(strtotime($report["created_at"])); ?>
                    <?php if (!empty($report["reporter_name"])): ?>
                        &middot; na <?php echo htmlspecialchars($report["reporter_name"]); ?>
                    <?php endif; ?>
                </p>

                <div class="status-tracker">

                    <div class="st-label">Maendeleo ya Ripoti</div>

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

                        <div class="<?php echo $css_class; ?>">

                            <?php echo ($s === $current && !$is_rejected) ? "&#10003; " : ""; ?>

                            <?php echo $status_swahili[$s]; ?>

                        </div>

                    <?php endforeach; ?>

                    <div class="status-step <?php echo $is_rejected ? "current Rejected" : ""; ?>">

                        <?php echo $is_rejected ? "&#10007; " : ""; ?>

                        Imekataliwa

                    </div>

                </div>

                <div class="detail-row">

                    <div class="label">Kategoria</div>

                    <div class="value">
                        <?php echo htmlspecialchars($report["category"]); ?>
                    </div>

                </div>

                <div class="detail-row">

                    <div class="label">Eneo</div>

                    <div class="value"><?php echo htmlspecialchars($report["location"]); ?></div>

                </div>

                <div class="detail-row">

                    <div class="label">Maelezo</div>

                    <div class="value">
                        <?php echo htmlspecialchars($report["description"]); ?>
                    </div>

                </div>

                <?php if (!empty($report["image"])): ?>

                    <img
                        class="report-image"
                        src="<?php echo htmlspecialchars($report["image"]); ?>"
                        alt="Picha ya ripoti"
                    >

                <?php endif; ?>

                <?php if ($report["status"] === "Resolved"): ?>

                    <div class="feedback-box">

                        <?php if ($existing_feedback): ?>

                            <h3>Maoni Yametumwa</h3>

                            <div class="my-feedback">

                                <div class="stars">

                                    <?php echo str_repeat("&#9733;", (int) $existing_feedback["rating"]); ?>
                                    <?php echo str_repeat("&#9734;", 5 - (int) $existing_feedback["rating"]); ?>

                                </div>

                                <?php if (!empty($existing_feedback["comment"])): ?>

                                    <p class="fc">
                                        <?php echo htmlspecialchars($existing_feedback["comment"]); ?>
                                    </p>

                                <?php endif; ?>

                                <p style="color:#a0aec0; font-size:12px; margin-top:6px;">
                                    Yalitumwa tarehe
                                    <?php echo tarehe_swahili(strtotime($existing_feedback["created_at"]), "d M Y"); ?>
                                </p>

                            </div>

                        <?php else: ?>

                            <h3>Tatizo Limetatuliwa!</h3>

                            <p class="fb-note">
                                Tatizo lako limetatuliwa. Tungependa kusikia maoni yako:
                            </p>

                            <form method="POST">

                                <input type="hidden" name="feedback_submit" value="1">

                                <input type="hidden" name="ref" value="<?php echo htmlspecialchars($report["reference_code"]); ?>">

                                <input type="hidden" name="report_id" value="<?php echo (int) $report["id"]; ?>">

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
                                    placeholder="Maoni: shirikiana uzoefu wako..."
                                ></textarea>

                                <button type="submit" class="btn-feedback">Wasilisha Maoni</button>

                            </form>

                        <?php endif; ?>

                    </div>

                <?php endif; ?>

                <div class="updates">

                    <h3>Sasisho za Hali</h3>

                    <?php if (empty($updates)): ?>

                        <p class="empty">
                            Hakuna sasisho za hali bado.
                        </p>

                    <?php else: ?>

                        <?php foreach ($updates as $update): ?>

                            <div class="update-item">

                                <div class="u-top">

                                    <strong>
                                        <?php echo htmlspecialchars(isset($status_swahili[$update["status"]]) ? $status_swahili[$update["status"]] : $update["status"]); ?>
                                    </strong>

                                    <span class="u-from">
                                        <?php echo htmlspecialchars($update["full_name"] ?: "Mamlaka"); ?>
                                        &middot;
                                        <?php echo tarehe_swahili(strtotime($update["created_at"])); ?>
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

            <?php endif; ?>

            <a class="link" href="report.php">&larr; Ripoti tatizo jipya</a>

        </div>

    </div>

    <script>

        var ujumbeFanisi = document.querySelector(".message.success");

        if (ujumbeFanisi) {
            setTimeout(function () {
                ujumbeFanisi.style.opacity = "0";
                setTimeout(function () {
                    ujumbeFanisi.remove();
                }, 400);
            }, 5000);
        }

    </script>

    <?php include "ai_assistant.php"; ?>

</body>

</html>
