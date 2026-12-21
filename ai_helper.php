<?php

require_once "ai_config.php";
require_once "security.php";

function ai_text($value, $max_length) {
    $value = str_replace(["\0", "\r"], "", (string) $value);
    $value = trim($value);
    if (function_exists("mb_substr")) {
        return mb_substr($value, 0, $max_length, "UTF-8");
    }
    return substr($value, 0, $max_length);
}

function ai_rate_limit($bucket, $limit, $window_seconds) {
    start_session();

    if (empty($_SESSION["ai_rate"][$bucket]) || !is_array($_SESSION["ai_rate"][$bucket])) {
        $_SESSION["ai_rate"][$bucket] = [];
    }

    $now = time();
    $hits = [];
    foreach ($_SESSION["ai_rate"][$bucket] as $timestamp) {
        if (($now - (int) $timestamp) < $window_seconds) {
            $hits[] = (int) $timestamp;
        }
    }

    if (count($hits) >= $limit) {
        $_SESSION["ai_rate"][$bucket] = $hits;
        return false;
    }

    $hits[] = $now;
    $_SESSION["ai_rate"][$bucket] = $hits;
    return true;
}

function ai_openai_request($system_prompt, $user_prompt, $max_tokens = 500, $force_json = false) {
    if (!ai_enabled()) {
        return ["ok" => false, "error" => "unconfigured"];
    }

    $messages = [
        ["role" => "system", "content" => $system_prompt],
        ["role" => "user", "content" => $user_prompt],
    ];

    $payload = [
        "model" => OPENAI_MODEL,
        "messages" => $messages,
        "max_tokens" => $max_tokens,
        "temperature" => 0.4,
    ];

    if ($force_json) {
        $payload["response_format"] = ["type" => "json_object"];
    }

    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        return ["ok" => false, "error" => "request"];
    }

    $ch = curl_init("https://api.openai.com/v1/chat/completions");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $json,
        CURLOPT_HTTPHEADER => [
            "Authorization: Bearer " . OPENAI_API_KEY,
            "Content-Type: application/json",
        ],
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => AI_TIMEOUT_SECONDS,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);

    $response = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);

    if ($response === false || $curl_error !== "") {
        error_log("OpenAI request failed: " . $curl_error);
        return ["ok" => false, "error" => "network"];
    }

    $decoded = json_decode($response, true);
    if (!is_array($decoded)) {
        return ["ok" => false, "error" => "response"];
    }

    if ($status < 200 || $status >= 300) {
        $api_message = isset($decoded["error"]["message"]) ? (string) $decoded["error"]["message"] : "";
        error_log("OpenAI API returned HTTP " . $status . ($api_message !== "" ? ": " . $api_message : ""));
        return ["ok" => false, "error" => "api"];
    }

    $content = isset($decoded["choices"][0]["message"]["content"])
        ? trim((string) $decoded["choices"][0]["message"]["content"])
        : "";

    if ($content === "") {
        return ["ok" => false, "error" => "empty"];
    }

    return ["ok" => true, "content" => $content];
}

function ai_json_result($content) {
    $content = preg_replace("/^```(?:json)?\s*|\s*```$/i", "", trim($content));
    $decoded = json_decode($content, true);
    return is_array($decoded) ? $decoded : [];
}

function ai_unavailable_message() {
    return "Msaidizi wa AI bado hajasasanidiwa. Kwa sasa unaweza kuripoti tatizo kupitia ‘Ripoti Tatizo’ na kulifuatilia kupitia ‘Fuatilia Ripoti’ ukitumia namba ya kumbukumbu.";
}

function ai_chat_reply($message, $page = "") {
    $message = ai_text($message, 1000);
    if ($message === "") {
        return "Tafadhali andika swali lako.";
    }

    if (!ai_enabled()) {
        return ai_unavailable_message();
    }

    if (!ai_rate_limit("chat", 20, 600)) {
        return "Umefikia kikomo cha maswali kwa muda huu. Tafadhali subiri dakika chache kabla ya kuuliza tena.";
    }

    $system = "Wewe ni msaidizi wa Kiswahili wa mfumo wa 'Huduma za Kuripoti Jamii' nchini Tanzania. " .
        "Jibu kwa Kiswahili sanifu, fupi (sentensi 2 hadi 5), na la kirafiki. " .
        "Ukweli wa mfumo: wananchi waripoti bila akaunti kupitia report.php; baada ya kutuma hupata namba ya kumbukumbu (reference code) ya kufuatilia; " .
        "kufuatilia hufanyika track.php; hali za ripoti ni Pending, Under Review, In Progress, Resolved na Rejected; " .
        "wasimamizi huingia kupitia login.php; picha za JPG, PNG, GIF au WEBP hadi 5MB zinaruhusiwa; " .
        "kategoria ni barabara, maji, umeme, taka, mifereji, afya, elimu, mazingira, kelele, usalama na nyingine. " .
        "Usidai kuona database, ripoti za watu wengine, au taarifa za kibinafsi. Usiombe nywila au vitufe vya API. " .
        "Kama swali halihusiani na mfumo huu, elekeza mtumiaji kwenye kuripoti tatizo la jamii.";

    $user = "Ukurasa wa sasa: " . ai_text($page, 80) . "\nSwali: " . $message;
    $result = ai_openai_request($system, $user, 250);

    if (!$result["ok"]) {
        return "Samahani, msaidizi wa AI hawezi kujibu kwa sasa. Tafadhali jaribu tena baadaye.";
    }

    return ai_text($result["content"], 1500);
}

function ai_report_assist($title, $description, $location, $categories) {
    $title = ai_text($title, 200);
    $description = ai_text($description, 5000);
    $location = ai_text($location, 255);

    if ($title === "" && $description === "") {
        return ["available" => true, "ok" => false, "message" => "Andika kichwa au maelezo kwanza, kisha ubonyeze ‘Chambua na Usaidie’."];
    }

    if (!ai_enabled()) {
        return ["available" => false, "ok" => false, "message" => ai_unavailable_message()];
    }

    if (!ai_rate_limit("report_assist", 10, 600)) {
        return ["available" => true, "ok" => false, "message" => "Umefikia kikomo cha uchambuzi kwa muda huu. Tafadhali subiri dakika chache."];
    }

    $category_lines = [];
    foreach ($categories as $category) {
        $category_lines[] = (int) $category["id"] . " => " . ai_text($category["name"], 100);
    }

    $system = "Wewe ni msaidizi wa kuandika ripoti za jamii nchini Tanzania. Jibu kwa Kiswahili sanifu. " .
        "Rudisha JSON halali yenye funguo hizi tu: category_id (id iliyotolewa au null), category_name (jina lake), " .
        "title (kichwa kilichoboreshwa, hadi herufi 200), description (maelezo yaliyopangwa vizuri, hadi herufi 2000), " .
        "priority (High, Medium au Low), safety_note (ujumbe mfupi au kamba tupu), tips (orodha ya hadi vidokezo 3). " .
        "Usibadilisha ukweli, usizalishe eneo ambalo halijaandikwa, wala usitoe taarifa za kibinafsi zisizohitajika.";

    $user = "Kategoria zinazopatikana (id => jina):\n" . implode("\n", $category_lines) .
        "\n\nKichwa: " . $title .
        "\nMaelezo: " . $description .
        "\nEneo: " . ($location !== "" ? $location : "(halijaandikwa)");

    $result = ai_openai_request($system, $user, 600, true);
    if (!$result["ok"]) {
        return ["available" => true, "ok" => false, "message" => "Uchambuzi wa AI haukufanikiwa. Tafadhali jaribu tena baadaye."];
    }

    $data = ai_json_result($result["content"]);
    if (empty($data)) {
        return ["available" => true, "ok" => false, "message" => "AI ilirudisha majibu yasiyoeleweka. Tafadhali jaribu tena."];
    }

    return [
        "available" => true,
        "ok" => true,
        "category_id" => isset($data["category_id"]) ? (int) $data["category_id"] : null,
        "category_name" => ai_text(isset($data["category_name"]) ? $data["category_name"] : "", 100),
        "title" => ai_text(isset($data["title"]) ? $data["title"] : $title, 200),
        "description" => ai_text(isset($data["description"]) ? $data["description"] : $description, 2000),
        "priority" => in_array(isset($data["priority"]) ? $data["priority"] : "", ["High", "Medium", "Low"], true) ? $data["priority"] : "Medium",
        "safety_note" => ai_text(isset($data["safety_note"]) ? $data["safety_note"] : "", 300),
        "tips" => isset($data["tips"]) && is_array($data["tips"]) ? array_slice($data["tips"], 0, 3) : [],
    ];
}

function ai_admin_insights($payload) {
    if (!ai_enabled() || !isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
        return ["available" => ai_enabled(), "ok" => false];
    }

    $serialized = json_encode($payload, JSON_UNESCAPED_UNICODE);
    $hash = md5($serialized === false ? "" : $serialized);

    if (
        isset($_SESSION["ai_insights"]) &&
        is_array($_SESSION["ai_insights"]) &&
        ($_SESSION["ai_insights"]["hash"] ?? "") === $hash &&
        (time() - (int) ($_SESSION["ai_insights"]["time"] ?? 0)) < (AI_CACHE_MINUTES * 60)
    ) {
        return ["available" => true, "ok" => true, "data" => $_SESSION["ai_insights"]["data"]];
    }

    $system = "Wewe ni mchambuzi wa data wa mfumo wa Huduma za Kuripoti Jamii. Jibu kwa Kiswahili sanifu. " .
        "Rudisha JSON halali yenye funguo hizi tu: summary (muhtasari mfupi usiozidi sentensi 4), " .
        "priorities (orodha ya hadi ripoti 3 muhimu; kila moja iwe na reference_code, title na reason), " .
        "recommendations (orodha ya hadi mapendekezo 3 ya utekelezaji). " .
        "Tumia takwimu zilizotolewa tu. Usitaje majina ya watu, simu, au taarifa za kibinafsi.";

    $result = ai_openai_request($system, json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 700, true);
    if (!$result["ok"]) {
        return ["available" => true, "ok" => false];
    }

    $data = ai_json_result($result["content"]);
    if (empty($data)) {
        return ["available" => true, "ok" => false];
    }

    $clean = [
        "summary" => ai_text(isset($data["summary"]) ? $data["summary"] : "", 900),
        "priorities" => [],
        "recommendations" => [],
    ];

    if (isset($data["priorities"]) && is_array($data["priorities"])) {
        foreach (array_slice($data["priorities"], 0, 3) as $item) {
            if (!is_array($item)) {
                continue;
            }
            $clean["priorities"][] = [
                "reference_code" => ai_text(isset($item["reference_code"]) ? $item["reference_code"] : "", 20),
                "title" => ai_text(isset($item["title"]) ? $item["title"] : "", 200),
                "reason" => ai_text(isset($item["reason"]) ? $item["reason"] : "", 250),
            ];
        }
    }

    if (isset($data["recommendations"]) && is_array($data["recommendations"])) {
        foreach (array_slice($data["recommendations"], 0, 3) as $item) {
            $clean["recommendations"][] = ai_text($item, 250);
        }
    }

    $_SESSION["ai_insights"] = ["hash" => $hash, "time" => time(), "data" => $clean];
    return ["available" => true, "ok" => true, "data" => $clean];
}

?>
