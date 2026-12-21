<?php

require_once "security.php";

start_session();

if (isset($_SESSION["user_id"])) {
    header("Location: " . ($_SESSION["role"] === "admin" ? "admindashboard.php" : "dashboard.php"));
} else {
    header("Location: index.php");
}

exit;