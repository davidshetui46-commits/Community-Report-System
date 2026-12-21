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

// Handle add / edit / delete
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    verify_csrf();

    $action = $_POST["action"];

    if ($action === "add" || $action === "edit") {

        $name = trim($_POST["name"]);
        $description = trim($_POST["description"]);
        $category_id = isset($_POST["category_id"]) ? (int) $_POST["category_id"] : 0;

        if (empty($name)) {

            $message = "Category name is required.";
            $message_type = "error";

        } else {

            $existing = $conn->prepare("SELECT id FROM categories WHERE name = ? AND id != ?");
            $existing->bind_param("si", $name, $category_id);
            $existing->execute();
            $existing_row = $existing->get_result()->fetch_assoc();

            if ($existing_row) {

                $message = "A category with this name already exists.";
                $message_type = "error";

            } else {

                if ($action === "add") {

                    $stmt = $conn->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
                    $stmt->bind_param("ss", $name, $description);

                    if ($stmt->execute()) {
                        $message = "Category added successfully.";
                        $message_type = "success";
                    } else {
                        $message = "Failed to add category.";
                        $message_type = "error";
                    }

                } else {

                    $stmt = $conn->prepare("UPDATE categories SET name = ?, description = ? WHERE id = ?");
                    $stmt->bind_param("ssi", $name, $description, $category_id);

                    if ($stmt->execute()) {
                        $message = "Category updated successfully.";
                        $message_type = "success";
                    } else {
                        $message = "Failed to update category.";
                        $message_type = "error";
                    }
                }
            }
        }

    } elseif ($action === "delete") {

        $category_id = (int) $_POST["category_id"];

        $stmt = $conn->prepare("SELECT COUNT(*) FROM reports WHERE category_id = ?");
        $stmt->bind_param("i", $category_id);
        $stmt->execute();
        $report_count = $stmt->get_result()->fetch_row()[0];

        if ($report_count > 0) {

            $message = "Cannot delete category: it has " . $report_count . " report(s).";
            $message_type = "error";

        } else {

            $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
            $stmt->bind_param("i", $category_id);
            $stmt->execute();

            $message = "Category deleted successfully.";
            $message_type = "success";
        }
    }
}

// Fetch all categories
$categories = $conn->query(
    "SELECT c.id, c.name, c.description, c.created_at,
            (SELECT COUNT(*) FROM reports r WHERE r.category_id = c.id) AS report_count
     FROM categories c
     ORDER BY c.created_at DESC"
)->fetch_all(MYSQLI_ASSOC);

// Fetch category to edit
$edit_category = null;

if (isset($_GET["edit"])) {

    $stmt = $conn->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->bind_param("i", (int) $_GET["edit"]);
    $stmt->execute();
    $edit_category = $stmt->get_result()->fetch_assoc();
}

$category_options = [
    "Matatizo ya Barabara",
    "Matatizo ya Maji",
    "Matatizo ya Umeme",
    "Taka na Usafi",
    "Taa za Barabarani",
    "Mifereji ya Maji",
    "Afya",
    "Elimu",
    "Mazingira",
    "Kelele",
    "Usalama",
    "Nyingine",
];

$selected_name = "";

if ($edit_category) {
    $selected_name = $edit_category["name"];
} elseif (isset($_POST["name"])) {
    $selected_name = trim($_POST["name"]);
}

if ($selected_name !== "" && !in_array($selected_name, $category_options)) {
    $category_options[] = $selected_name;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Manage Categories - Community Reporting Services</title>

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
            max-width: 1100px;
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

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 11px 14px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
            outline: none;
            transition: border-color 0.2s;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #667eea;
        }

        .btn {
            display: inline-block;
            padding: 10px 20px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
            border: none;
            cursor: pointer;
        }

        .btn-save {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: #fff;
        }

        .btn-edit {
            background: #e6fffa;
            color: #285e61;
            padding: 7px 14px;
            font-size: 13px;
        }

        .btn-edit:hover {
            background: #b2f5ea;
        }

        .btn-delete {
            background: #fff5f5;
            color: #e53e3e;
            padding: 7px 14px;
            font-size: 13px;
        }

        .btn-delete:hover {
            background: #fed7d7;
        }

        .table-wrap {
            overflow-x: auto;
            margin-top: 20px;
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

            <h2>
                <?php echo $edit_category ? "Edit Category" : "Add New Category"; ?>
            </h2>

            <?php if (!empty($message)): ?>

                <div class="message <?php echo htmlspecialchars($message_type); ?>">

                    <?php echo htmlspecialchars($message); ?>

                </div>

            <?php endif; ?>

            <form method="POST">

                <?php echo csrf_field(); ?>

                <input type="hidden" name="action" value="<?php echo $edit_category ? "edit" : "add"; ?>">

                <?php if ($edit_category): ?>

                    <input type="hidden" name="category_id" value="<?php echo (int) $edit_category["id"]; ?>">

                <?php endif; ?>

                <div class="form-group">

                    <label for="name">Category Name</label>

                    <select
                        id="name"
                        name="name"
                        required
                    >

                        <option value="">-- Chagua Kategoria --</option>

                        <?php foreach ($category_options as $option): ?>

                            <option
                                value="<?php echo htmlspecialchars($option); ?>"
                                <?php echo ($selected_name === $option) ? "selected" : ""; ?>
                            >
                                <?php echo htmlspecialchars($option); ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="form-group">

                    <label for="description">Description</label>

                    <textarea
                        id="description"
                        name="description"
                        rows="3"
                        placeholder="Short description (optional)"
                    ><?php echo $edit_category ? htmlspecialchars($edit_category["description"]) : ""; ?></textarea>

                </div>

                <button type="submit" class="btn btn-save">
                    <?php echo $edit_category ? "Update Category" : "Add Category"; ?>
                </button>

                <?php if ($edit_category): ?>

                    <a class="btn btn-edit" href="manage_categories.php">Cancel</a>

                <?php endif; ?>

            </form>

            <div class="table-wrap">

                <h3 style="font-size:16px; margin-bottom:14px;">Existing Categories</h3>

                <table>

                    <thead>

                        <tr>

                            <th>ID</th>

                            <th>Name</th>

                            <th>Description</th>

                            <th>Reports</th>

                            <th>Created</th>

                            <th>Action</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php if (empty($categories)): ?>

                            <tr>
                                <td colspan="6" class="empty">No categories found.</td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($categories as $category): ?>

                                <tr>

                                    <td>
                                        <strong>#<?php echo (int) $category["id"]; ?></strong>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($category["name"]); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($category["description"]); ?>
                                    </td>

                                    <td>
                                        <?php echo (int) $category["report_count"]; ?>
                                    </td>

                                    <td>
                                        <?php echo date("d M Y", strtotime($category["created_at"])); ?>
                                    </td>

                                    <td>

                                        <a class="btn btn-edit" href="manage_categories.php?edit=<?php echo (int) $category["id"]; ?>">
                                            Edit
                                        </a>

                                        <form method="POST" style="display:inline;"
                                              onsubmit="return confirm('Delete category <?php echo htmlspecialchars($category["name"], ENT_QUOTES); ?>?');">

                                            <?php echo csrf_field(); ?>

                                            <input type="hidden" name="action" value="delete">

                                            <input type="hidden" name="category_id" value="<?php echo (int) $category["id"]; ?>">

                                            <button type="submit" class="btn btn-delete">Delete</button>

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