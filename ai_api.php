<?php

require_once "security.php";

start_session();

header("Content-Type: application/json; charset=utf-8");

function ai_api_error($status, $message) {
    http_response_code($status);
    echo json_encode(["ok" => false, "message" => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    ai_api_error(405, "Njia ya ombi sio sahihi.");
}

$payload = json_decode((string) file_get_contents("php://input"), true);
if (!is_array($payload)) {
    ai_api_error(400, "Ombi halieleweki.");
}

$token = isset($payload["csrf_token"]) ? (string) $payload["csrf_token"] : "";
if ($token === "" || !hash_equals(csrf_token(), $token)) {
    ai_api_error(403, "Token ya usalama si sahihi. Tafadhali onyesha ukurasa upya.");
}

$action = isset($payload["action"]) ? (string) $payload["action"] : "";

require_once "ai_helper.php";

if ($action === "chat") {
    $message = isset($payload["message"]) ? (string) $payload["message"] : "";
    $page = isset($payload["page"]) ? (string) $payload["page"] : "";
    $reply = ai_chat_reply($message, $page);
    echo json_encode(["ok" => true, "reply" => $reply], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === "assist") {
    require_once "database.php";

    $categories = $conn->query("SELECT id, name FROM categories ORDER BY name")->fetch_all(MYSQLI_ASSOC);

    $result = ai_report_assist(
        isset($payload["title"]) ? (string) $payload["title"] : "",
        isset($payload["description"]) ? (string) $payload["description"] : "",
        isset($payload["location"]) ? (string) $payload["location"] : "",
        $categories
    );

    echo json_encode($result, JSON_UNESCAPED_UNICODE);
    exit;
}

ai_api_error(400, "Kitendo hakijulikani.");

?>
