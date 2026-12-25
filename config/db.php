<?php
$host = getenv("PMA_HOST");
$user = getenv("PMA_USER");
$pass = getenv("MYSQL_ROOT_PASSWORD");
$name = getenv("MYSQL_DATABASE");

try {
    $conn = new mysqli($host, $user, $pass, $name);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    die('Connection failed: ' . $e->getMessage());
}