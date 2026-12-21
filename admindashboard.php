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

// Fetch statistics
$total_users = $conn->query("SELECT COUNT(*) FROM users")->fetch_row()[0];
$total_reports = $conn->query("SELECT COUNT(*) FROM reports")->fetch_row()[0];

$status_counts = $conn->query(
    "SELECT status, COUNT(*) AS count
     FROM reports
     GROUP BY status"
)->fetch_all(MYSQLI_ASSOC);

$counts = [
    "Pending" => 0,
    "Under Review" => 0,
    "In Progress" => 0,
    "Resolved" => 0,
    "Rejected" => 0,
];

foreach ($status_counts as $row) {
    $counts[$row["status"]] = (int) $row["count"];
}

// Fetch latest reports
$latest_reports = $conn->query(
    "SELECT r.id, r.reference_code, r.title, r.status, r.location, r.created_at,
            COALESCE(u.full_name, r.reporter_name, 'Mtumiaji wa jamii') AS full_name,
            c.name AS category
     FROM reports r
     LEFT JOIN users u ON u.id = r.user_id
     JOIN categories c ON c.id = r.category_id
     ORDER BY r.created_at DESC
     LIMIT 6"
)->fetch_all(MYSQLI_ASSOC);

$category_counts_raw = $conn->query(
    "SELECT c.name AS category, COUNT(*) AS count
     FROM reports r
     JOIN categories c ON c.id = r.category_id
     GROUP BY c.id
     ORDER BY count DESC"
)->fetch_all(MYSQLI_ASSOC);

$category_counts = [];
foreach ($category_counts_raw as $row) {
    $category_counts[] = [
        "category" => $row["category"],
        "count" => (int) $row["count"],
    ];
}

$open_reports = $conn->query(
    "SELECT r.reference_code, r.title, r.status, r.created_at, c.name AS category
     FROM reports r
     JOIN categories c ON c.id = r.category_id
     WHERE r.status IN ('Pending', 'Under Review', 'In Progress')
     ORDER BY FIELD(r.status, 'Pending', 'Under Review', 'In Progress'), r.created_at ASC
     LIMIT 5"
)->fetch_all(MYSQLI_ASSOC);

require_once "ai_helper.php";

$ai_insights = ai_admin_insights([
    "totals" => [
        "users" => (int) $total_users,
        "reports" => (int) $total_reports,
    ],
    "status_counts" => $counts,
    "category_counts" => $category_counts,
    "open_reports" => $open_reports,
]);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard - Community Reporting Services</title>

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

        .welcome {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            padding: 28px 30px;
            margin-bottom: 30px;
        }

        .welcome .avatar {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: #fff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            font-weight: 700;
            margin-right: 16px;
            vertical-align: middle;
        }

        .welcome .avatar-info {
            display: inline-block;
            vertical-align: middle;
        }

        .welcome .avatar-info h2 {
            font-size: 22px;
        }

        .welcome .avatar-info p {
            color: #718096;
            font-size: 14px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        @media (max-width: 900px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        .stat-card {
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.06);
            padding: 22px;
            text-align: center;
            transition: transform 0.2s;
        }

        .stat-card:hover {
            transform: translateY(-3px);
        }

        .stat-card .num {
            font-size: 32px;
            font-weight: 800;
            color: #2d3748;
        }

        .stat-card .lbl {
            font-size: 13px;
            color: #718096;
            margin-top: 4px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .quick-actions {
            display: flex;
            gap: 16px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }

        .quick-actions a {
            flex: 1;
            min-width: 180px;
            text-align: center;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: #fff;
            text-decoration: none;
            font-size: 14px;
            font-weight: 700;
            padding: 14px 18px;
            border-radius: 12px;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .quick-actions a:hover {
            transform: translateY(-2px);
        }

        .card {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            padding: 30px;
        }

        .card h3 {
            font-size: 18px;
            margin-bottom: 20px;
        }

        .report-item {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 14px 16px;
            margin-bottom: 14px;
        }

        .report-item .r-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }

        .report-item h4 {
            font-size: 15px;
        }

        .report-item h4 a {
            color: #2d3748;
            text-decoration: none;
        }

        .report-item h4 a:hover {
            color: #667eea;
        }

        .report-item .meta {
            font-size: 13px;
            color: #718096;
            margin-top: 4px;
        }

        .badge {
            font-size: 12px;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 20px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .badge.Pending { background: #fefcbf; color: #975a16; }
        .badge.Under Review { background: #fef0d5; color: #b7791f; }
        .badge.In Progress { background: #bee3f8; color: #2b6cb0; }
        .badge.Resolved { background: #c6f6d5; color: #22543d; }
        .badge.Rejected { background: #fed7d7; color: #9b2c2c; }

        .empty {
            text-align: center;
            color: #a0aec0;
            font-size: 14px;
            padding: 20px 0;
        }

        .link {
            display: inline-block;
            margin-top: 8px;
            font-size: 14px;
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }

        .link:hover {
            text-decoration: underline;
        }

        .ai-insights {
            margin-bottom: 30px;
            border-left: 4px solid #667eea;
        }

        .ai-insights .summary {
            font-size: 14px;
            line-height: 1.7;
            color: #4a5568;
        }

        .ai-insights h4 {
            font-size: 13px;
            margin: 18px 0 8px;
            color: #4c4bb1;
        }

        .ai-insights ul {
            margin-left: 18px;
            font-size: 13px;
            line-height: 1.7;
            color: #4a5568;
        }

        .ai-insights .prio {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 10px 12px;
            margin-bottom: 8px;
            font-size: 13px;
        }

        .ai-insights .prio strong {
            display: block;
            font-size: 13px;
        }

        .ai-insights .prio span {
            font-size: 12px;
            color: #718096;
        }

    </style>

</head>

<body>

    <div class="topbar">

        <div class="brand">

            <h1>Community Reporting Services</h1>

        </div>

        <div class="nav">

            <a href="admindashboard.php">Dashboard</a>

            <a href="logout.php">Logout</a>

        </div>

    </div>

    <div class="container">

        <div class="welcome">

            <div class="avatar">
                <?php echo strtoupper(substr(htmlspecialchars($_SESSION["full_name"]), 0, 1)); ?>
            </div>

            <div class="avatar-info">

                <h2>Welcome, <?php echo htmlspecialchars($_SESSION["full_name"]); ?>!</h2>

                <p>Admin Panel &middot; <?php echo htmlspecialchars($_SESSION["email"]); ?></p>

            </div>

        </div>

        <div class="stats-grid">

            <div class="stat-card users">

                <div class="num">
                    <?php echo (int) $total_users; ?>
                </div>

                <div class="lbl">Total Users</div>

            </div>

            <div class="stat-card reports">

                <div class="num">
                    <?php echo (int) $total_reports; ?>
                </div>

                <div class="lbl">Total Reports</div>

            </div>

            <div class="stat-card pending">

                <div class="num">
                    <?php echo $counts["Pending"]; ?>
                </div>

                <div class="lbl">Pending</div>

            </div>

            <div class="stat-card review">

                <div class="num">
                    <?php echo $counts["Under Review"]; ?>
                </div>

                <div class="lbl">Under Review</div>

            </div>

            <div class="stat-card progress">

                <div class="num">
                    <?php echo $counts["In Progress"]; ?>
                </div>

                <div class="lbl">In Progress</div>

            </div>

            <div class="stat-card resolved">

                <div class="num">
                    <?php echo $counts["Resolved"]; ?>
                </div>

                <div class="lbl">Resolved</div>

            </div>

            <div class="stat-card rejected">

                <div class="num">
                    <?php echo $counts["Rejected"]; ?>
                </div>

                <div class="lbl">Rejected</div>

            </div>

        </div>

        <div class="card ai-insights">

            <h3>Uchambuzi wa AI</h3>

            <?php if (!$ai_insights["available"]): ?>

                <p class="empty">
                    Uchambuzi wa AI unapatikana baada ya kusanidi kitufe cha API cha OpenAI.
                </p>

            <?php elseif (!$ai_insights["ok"]): ?>

                <p class="empty">
                    Uchambuzi wa AI haupatikani kwa sasa. Takwimu za kawaida zinaendelea kufanya kazi.
                </p>

            <?php else: ?>

                <?php $insight = $ai_insights["data"]; ?>

                <?php if ($insight["summary"] !== ""): ?>

                    <p class="summary">
                        <?php echo nl2br(htmlspecialchars($insight["summary"])); ?>
                    </p>

                <?php endif; ?>

                <?php if (!empty($insight["priorities"])): ?>

                    <h4>Ripoti za kipaumbele</h4>

                    <?php foreach ($insight["priorities"] as $item): ?>

                        <div class="prio">
                            <strong>
                                <?php echo htmlspecialchars($item["reference_code"]); ?>
                                &middot;
                                <?php echo htmlspecialchars($item["title"]); ?>
                            </strong>
                            <span><?php echo htmlspecialchars($item["reason"]); ?></span>
                        </div>

                    <?php endforeach; ?>

                <?php endif; ?>

                <?php if (!empty($insight["recommendations"])): ?>

                    <h4>Mapendekezo</h4>

                    <ul>
                        <?php foreach ($insight["recommendations"] as $recommendation): ?>

                            <li><?php echo htmlspecialchars($recommendation); ?></li>

                        <?php endforeach; ?>
                    </ul>

                <?php endif; ?>

            <?php endif; ?>

        </div>

        <div class="quick-actions">

            <a href="manage_reports.php">Manage Reports</a>

            <a href="manage_users.php">Manage Users</a>

            <a href="manage_categories.php">Manage Categories</a>

        </div>

        <div class="card">

            <h3>Latest Reports</h3>

            <?php if (empty($latest_reports)): ?>

                <p class="empty">
                    No reports submitted yet.
                </p>

            <?php else: ?>

                <?php foreach ($latest_reports as $report): ?>

                    <div class="report-item">

                        <div class="r-top">

                            <h4>

                                <a href="report_details.php?id=<?php echo (int) $report["id"]; ?>">

                                    <?php echo htmlspecialchars($report["title"]); ?>

                                </a>

                            </h4>

                            <span class="badge <?php echo htmlspecialchars($report["status"]); ?>">
                                <?php echo htmlspecialchars($report["status"]); ?>
                            </span>

                        </div>

                        <div class="meta">

                            <?php echo htmlspecialchars($report["full_name"]); ?>
                            &middot;
                            <?php echo htmlspecialchars($report["category"]); ?>
                            &middot;
                            <?php echo htmlspecialchars($report["location"]); ?>
                            &middot;
                            <?php echo date("d M Y", strtotime($report["created_at"])); ?>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>

    </div>

    <?php include "ai_assistant.php"; ?>

</body>

</html>