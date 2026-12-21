<?php

$ai_local_config = __DIR__ . "/ai_config.local.php";
if (is_file($ai_local_config)) {
    require_once $ai_local_config;
}

if (!defined("OPENAI_API_KEY")) {
    define("OPENAI_API_KEY", (string) getenv("OPENAI_API_KEY"));
}

if (!defined("OPENAI_MODEL")) {
    $ai_model = getenv("OPENAI_MODEL");
    define("OPENAI_MODEL", $ai_model ? (string) $ai_model : "gpt-4o-mini");
}

if (!defined("AI_TIMEOUT_SECONDS")) {
    define("AI_TIMEOUT_SECONDS", 20);
}

if (!defined("AI_CACHE_MINUTES")) {
    define("AI_CACHE_MINUTES", 15);
}

function ai_enabled() {
    return OPENAI_API_KEY !== "" && function_exists("curl_init");
}

?>
