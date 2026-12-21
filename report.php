<?php

require_once "security.php";

start_session();

require_once "database.php";

$message = "";
$message_type = "";

$category_swahili = [
    "road" => "Barabara",
    "road issue" => "Matatizo ya Barabara",
    "water" => "Maji",
    "water issue" => "Matatizo ya Maji",
    "electricity" => "Umeme",
    "electricity issue" => "Matatizo ya Umeme",
    "garbage" => "Taka",
    "waste" => "Taka",
    "garbage collection" => "Ukusanyaji wa Taka",
    "sanitation" => "Usafi wa Mazingira",
    "street light" => "Taa za Barabarani",
    "street lights" => "Taa za Barabarani",
    "drainage" => "Mifereji ya Maji",
    "health" => "Afya",
    "education" => "Elimu",
    "environment" => "Mazingira",
    "noise" => "Kelele",
    "security" => "Usalama",
    "crime" => "Uhalifu",
    "other" => "Nyingine",
];

// Fetch categories for dropdown
$stmt = $conn->query("SELECT id, name FROM categories ORDER BY name");
$categories = $stmt->fetch_all(MYSQLI_ASSOC);

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    verify_csrf();

    $title = trim($_POST["title"]);
    $category_id = (int) $_POST["category_id"];
    $description = trim($_POST["description"]);
    $location = trim($_POST["location"]);
    $reporter_name = isset($_POST["reporter_name"]) ? trim($_POST["reporter_name"]) : "";
    $reporter_phone = isset($_POST["reporter_phone"]) ? trim($_POST["reporter_phone"]) : "";

    if (
        empty($title) ||
        empty($category_id) ||
        empty($description) ||
        empty($location)
    ) {
        $message = "Tafadhali jaza sehemu zote zinazohitajika.";
        $message_type = "error";
    } else {

        $image_path = "";

        // Handle image upload
        if (
            isset($_FILES["image"]) &&
            $_FILES["image"]["error"] == UPLOAD_ERR_OK
        ) {

            $allowed_ext = ["jpg", "jpeg", "png", "gif", "webp"];
            $allowed_mime = ["image/jpeg", "image/png", "image/gif", "image/webp"];
            $ext = strtolower(
                pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION)
            );
            $file_info = @getimagesize($_FILES["image"]["tmp_name"]);
            $mime = $file_info ? $file_info["mime"] : "";

            if (!in_array($ext, $allowed_ext) || !in_array($mime, $allowed_mime)) {
                $message = "Picha za JPG, PNG, GIF au WEBP tu zinaruhusiwa.";
                $message_type = "error";
            } elseif ($_FILES["image"]["size"] > 5 * 1024 * 1024) {
                $message = "Picha lazima iwe chini ya 5MB.";
                $message_type = "error";
            } else {

                $image_name = time() . "_" . bin2hex(random_bytes(8)) . "." . $ext;
                $image_path = "uploads/" . $image_name;

                if (!move_uploaded_file(
                    $_FILES["image"]["tmp_name"],
                    $image_path
                )) {
                    $message = "Imeshindwa kupakia picha.";
                    $message_type = "error";
                    $image_path = "";
                }
            }
        }

        if (empty($message)) {

            $status = "Pending";
            $user_id = null;
            $reference_code = unique_reference_code($conn);

            $stmt = $conn->prepare(
                "INSERT INTO reports
                    (user_id, reference_code, reporter_name, reporter_phone, category_id, title, description, location, image, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "isssisssss",
                $user_id,
                $reference_code,
                $reporter_name,
                $reporter_phone,
                $category_id,
                $title,
                $description,
                $location,
                $image_path,
                $status
            );

            if ($stmt->execute()) {

                header("Location: track.php?ref=" . urlencode($reference_code) . "&submitted=1");
                exit;

            } else {

                $message = "Imeshindwa kutuma ripoti. Tafadhali jaribu tena.";
                $message_type = "error";
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="sw">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Unda Ripoti - Huduma za Kuripoti Jamii</title>

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: "Segoe UI", Arial, sans-serif;
            min-height: 100vh;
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
            max-width: 720px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .card {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            padding: 40px;
        }

        .card h2 {
            font-size: 24px;
            margin-bottom: 6px;
        }

        .card .subtitle {
            color: #718096;
            font-size: 14px;
            margin-bottom: 26px;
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
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            color: #4a5568;
            margin-bottom: 8px;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 13px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 15px;
            color: #2d3748;
            font-family: inherit;
            outline: none;
            transition: border-color 0.3s, box-shadow 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.15);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 120px;
        }

        .btn-submit {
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

        .btn-submit:hover {
            transform: translateY(-2px);
        }

        .back-link {
            display: inline-block;
            margin-top: 20px;
            font-size: 14px;
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }

        .back-link:hover {
            text-decoration: underline;
        }

        .ai-assist-box {
            background: #f7f5ff;
            border: 1px solid #e0d9ff;
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 20px;
        }

        .ai-assist-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
        }

        .ai-assist-head strong {
            font-size: 14px;
            color: #4c4bb1;
        }

        .ai-assist-head span {
            font-size: 11px;
            color: #718096;
            background: #fff;
            border-radius: 12px;
            padding: 3px 8px;
        }

        .ai-assist-hint {
            font-size: 12px;
            color: #718096;
            margin: 8px 0 12px;
            line-height: 1.5;
        }

        .ai-assist-btn {
            background: #fff;
            color: #5a4bb1;
            border: 1px solid #b9aef5;
            border-radius: 8px;
            padding: 9px 14px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
        }

        .ai-assist-btn:hover {
            background: #f0ecff;
        }

        .ai-assist-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .ai-assist-result {
            margin-top: 14px;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 14px;
            font-size: 13px;
        }

        .ai-assist-result[hidden] {
            display: none;
        }

        .ai-assist-row {
            margin-bottom: 10px;
        }

        .ai-assist-row h4 {
            font-size: 13px;
            margin-bottom: 4px;
        }

        .ai-assist-row p {
            margin: 0 0 6px;
            line-height: 1.5;
            white-space: pre-wrap;
        }

        .ai-assist-apply {
            background: #667eea;
            color: #fff;
            border: none;
            border-radius: 6px;
            padding: 5px 10px;
            font-size: 11px;
            font-weight: 700;
            cursor: pointer;
        }

        .ai-assist-tag {
            display: inline-block;
            background: #eef0ff;
            color: #4c4bb1;
            border-radius: 12px;
            padding: 3px 9px;
            font-size: 11px;
            font-weight: 700;
            margin-right: 6px;
        }

        .ai-assist-note {
            color: #975a16;
            background: #fffbeb;
            border: 1px solid #fef3c7;
            border-radius: 8px;
            padding: 8px 10px;
            margin-bottom: 10px;
            line-height: 1.5;
        }

        .ai-assist-list {
            margin: 6px 0 0 18px;
            color: #4a5568;
            line-height: 1.6;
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

            <h2>Unda Ripoti</h2>

            <p class="subtitle">
                Ripoti tatizo bila akaunti. Utapata namba ya kumbukumbu ya kufuatilia.
            </p>

            <?php if (!empty($message)): ?>

                <div class="message <?php echo htmlspecialchars($message_type); ?>">

                    <?php echo htmlspecialchars($message); ?>

                </div>

            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">

                <?php echo csrf_field(); ?>

                <div class="form-group">

                    <label for="title">Kichwa cha Ripoti</label>

                    <input
                        type="text"
                        id="title"
                        name="title"
                        placeholder="mf. Taa iliyovunjika"
                        value="<?php echo isset($title) ? htmlspecialchars($title) : ""; ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="category_id">Kategoria</label>

                    <select
                        id="category_id"
                        name="category_id"
                        required
                    >

                        <option value="">-- Chagua Kategoria --</option>

                        <?php foreach ($categories as $category): ?>

                            <option
                                value="<?php echo $category["id"]; ?>"
                                <?php echo (isset($category_id) && $category_id == $category["id"]) ? "selected" : ""; ?>
                            >

                                <?php
                                $cat_name = $category["name"];
                                $cat_key = mb_strtolower(trim($cat_name));
                                $cat_sw = isset($category_swahili[$cat_key]) ? $category_swahili[$cat_key] : "";
                                echo htmlspecialchars($cat_sw !== "" ? $cat_sw : $cat_name);
                                ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="form-group">

                    <label for="description">Maelezo</label>

                    <textarea
                        id="description"
                        name="description"
                        placeholder="Eleza tatizo kwa kina..."
                        required
                    ><?php echo isset($description) ? htmlspecialchars($description) : ""; ?></textarea>

                </div>

                <div class="ai-assist-box">

                    <div class="ai-assist-head">
                        <strong>Msaidizi wa Kuandika Ripoti</strong>
                        <span>Hiari</span>
                    </div>

                    <p class="ai-assist-hint">
                        AI inaweza kupendekeza kategoria na kuboresha maelezo yako kabla ya kutuma.
                        Wewe ndio unayeamua la kutumia.
                    </p>

                    <button type="button" class="ai-assist-btn" id="aiAssistBtn">
                        Chambua na Usaidie
                    </button>

                    <div class="ai-assist-result" id="aiAssistResult" hidden></div>

                </div>

                <div class="form-group">

                    <label for="location">Eneo</label>

                    <input
                        type="text"
                        id="location"
                        name="location"
                        placeholder="mf. Mwananyamala, Dar es Salaam"
                        value="<?php echo isset($location) ? htmlspecialchars($location) : ""; ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="reporter_name">Jina Lako (Si lazima)</label>

                    <input
                        type="text"
                        id="reporter_name"
                        name="reporter_name"
                        placeholder="mf. Juma Hassan"
                        value="<?php echo isset($reporter_name) ? htmlspecialchars($reporter_name) : ""; ?>"
                    >

                </div>

                <div class="form-group">

                    <label for="reporter_phone">Namba ya Simu (Si lazima)</label>

                    <input
                        type="text"
                        id="reporter_phone"
                        name="reporter_phone"
                        placeholder="mf. 0712 345 678"
                        value="<?php echo isset($reporter_phone) ? htmlspecialchars($reporter_phone) : ""; ?>"
                    >

                </div>

                <div class="form-group">

                    <label for="image">Picha (Si lazima)</label>

                    <input
                        type="file"
                        id="image"
                        name="image"
                        accept="image/*"
                    >

                </div>

                <button type="submit" class="btn-submit">
                    Wasilisha Ripoti
                </button>

            </form>

            <a class="back-link" href="index.php">&larr; Rudi Mwanzo</a>

        </div>

    </div>

    <?php

        $ai_category_map = [];
        foreach ($categories as $ai_category) {
            $ai_key = mb_strtolower(trim($ai_category["name"]));
            $ai_label = isset($category_swahili[$ai_key]) && $category_swahili[$ai_key] !== ""
                ? $category_swahili[$ai_key]
                : $ai_category["name"];
            $ai_category_map[(string) $ai_category["id"]] = $ai_label;
        }

    ?>

    <script>

        (function () {
            var token = <?php echo json_encode(csrf_token(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
            var categoryLabels = <?php echo json_encode((object) $ai_category_map, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
            var btn = document.getElementById("aiAssistBtn");
            var box = document.getElementById("aiAssistResult");
            var titleField = document.getElementById("title");
            var descField = document.getElementById("description");
            var locationField = document.getElementById("location");
            var categoryField = document.getElementById("category_id");

            function clearBox() {
                while (box.firstChild) {
                    box.removeChild(box.firstChild);
                }
            }

            function addRow(label, text, applyLabel, applyFn) {
                var wrap = document.createElement("div");
                wrap.className = "ai-assist-row";

                var heading = document.createElement("h4");
                heading.textContent = label;
                wrap.appendChild(heading);

                var paragraph = document.createElement("p");
                paragraph.textContent = text;
                wrap.appendChild(paragraph);

                if (applyFn) {
                    var apply = document.createElement("button");
                    apply.type = "button";
                    apply.className = "ai-assist-apply";
                    apply.textContent = applyLabel;
                    apply.addEventListener("click", applyFn);
                    wrap.appendChild(apply);
                }

                box.appendChild(wrap);
            }

            function showResult(data) {
                clearBox();
                box.hidden = false;

                var priorityNames = { High: "Juu", Medium: "Kati", Low: "Chini" };
                var tag = document.createElement("span");
                tag.className = "ai-assist-tag";
                tag.textContent = "Kipaumbele: " + (priorityNames[data.priority] || "Kati");
                box.appendChild(tag);

                var categoryId = String(data.category_id || "");
                if (categoryId && categoryLabels[categoryId]) {
                    addRow(
                        "Kategoria inayopendekezwa",
                        categoryLabels[categoryId],
                        "Tumia kategoria",
                        function () {
                            categoryField.value = categoryId;
                        }
                    );
                }

                if (data.title && data.title !== titleField.value.trim()) {
                    addRow("Kichwa kilichoboreshwa", data.title, "Tumia kichwa", function () {
                        titleField.value = data.title;
                    });
                }

                if (data.description && data.description !== descField.value.trim()) {
                    addRow("Maelezo yaliyopangwa", data.description, "Tumia maelezo", function () {
                        descField.value = data.description;
                    });
                }

                if (data.safety_note) {
                    var note = document.createElement("div");
                    note.className = "ai-assist-note";
                    note.textContent = data.safety_note;
                    box.appendChild(note);
                }

                if (data.tips && data.tips.length) {
                    var list = document.createElement("ul");
                    list.className = "ai-assist-list";
                    for (var i = 0; i < data.tips.length; i++) {
                        var item = document.createElement("li");
                        item.textContent = data.tips[i];
                        list.appendChild(item);
                    }
                    box.appendChild(list);
                }
            }

            btn.addEventListener("click", function () {
                btn.disabled = true;
                clearBox();
                box.hidden = false;

                var status = document.createElement("p");
                status.textContent = "AI inachambua ripoti yako...";
                box.appendChild(status);

                fetch("ai_api.php", {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({
                        action: "assist",
                        title: titleField.value,
                        description: descField.value,
                        location: locationField.value,
                        csrf_token: token
                    })
                })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error("http");
                    }
                    return response.json();
                })
                .then(function (data) {
                    clearBox();
                    if (data.ok) {
                        showResult(data);
                    } else {
                        var message = document.createElement("p");
                        message.textContent = data.message || "Uchambuzi haukufanikiwa.";
                        box.appendChild(message);
                    }
                })
                .catch(function () {
                    clearBox();
                    var message = document.createElement("p");
                    message.textContent = "Uchambuzi wa AI haupatikani kwa sasa.";
                    box.appendChild(message);
                })
                .finally(function () {
                    btn.disabled = false;
                });
            });
        })();

    </script>

    <?php include "ai_assistant.php"; ?>

</body>

</html>