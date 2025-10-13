<?php
function getConnection() {
    $host = "localhost";
    $db_name = "formation_stage";
    $username = "root";
    $password = "";

    try {
        $conn = new PDO("mysql:host=$host;dbname=$db_name;charset=utf8", $username, $password);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $conn;
    } catch (PDOException $e) {
        echo json_encode(["status" => "error", "message" => "Connection failed: " . $e->getMessage()]);
        exit;
    }
}
?>
