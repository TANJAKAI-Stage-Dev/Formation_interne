<?php
require_once __DIR__ . '/config/database.php';

$conn = getConnection();
if ($conn) {
    echo json_encode([
        "status" => "success",
        "message" => "✅ Database connected successfully!"
    ]);
}
?>
