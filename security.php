<?php

function start_session() {
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_set_cookie_params([
        "lifetime" => 0,
        "path" => "/",
        "secure" => isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
        "httponly" => true,
        "samesite" => "Lax",
    ]);

    session_name("CRS_SESSION");
    session_start();
}

function csrf_token() {
    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf_token"];
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

function verify_csrf() {
    $token = isset($_POST["csrf_token"]) ? (string) $_POST["csrf_token"] : "";
    if ($token === "" || !hash_equals(csrf_token(), $token)) {
        http_response_code(403);
        exit("Invalid or missing CSRF token.");
    }
}

function redirect_to($url) {
    header("Location: " . $url);
    exit;
}

function require_login() {
    if (empty($_SESSION["user_id"])) {
        redirect_to("login.php");
    }
}

function require_admin() {
    require_login();
    if (($_SESSION["role"] ?? "") !== "admin") {
        redirect_to("dashboard.php");
    }
}

function field($key, $default = "") {
    $value = isset($_REQUEST[$key]) ? (string) $_REQUEST[$key] : $default;
    return htmlspecialchars($value, ENT_QUOTES, "UTF-8");
}

function generate_reference_code() {
    $chars = "ABCDEFGHJKLMNPQRSTUVWXYZ23456789";
    $code = "CRS-";
    for ($i = 0; $i < 6; $i++) {
        $code .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $code;
}

function unique_reference_code($conn) {
    do {
        $code = generate_reference_code();
        $stmt = $conn->prepare("SELECT id FROM reports WHERE reference_code = ?");
        $stmt->bind_param("s", $code);
        $stmt->execute();
        $exists = $stmt->get_result()->num_rows > 0;
    } while ($exists);
    return $code;
}

?>