<?php
session_start();
require_once __DIR__ . '/../config/database.php';

$conn = getConnection();
$user_id = $_SESSION['user_id'];

// Récupération notifications
$sql = $conn->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY id DESC");
$sql->execute([$user_id]);
$notifications = $sql->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100 p-8">

<div class="max-w-3xl mx-auto bg-white shadow-xl p-6 rounded-xl">
    <h1 class="text-2xl font-bold mb-4">🔔 Mes notifications</h1>

    <?php foreach ($notifications as $n): ?>
    <div class="p-4 mb-4 border rounded-xl <?= $n['statut']=='non_lu' ? 'bg-indigo-50' : 'bg-gray-50' ?>">
        <p class="font-semibold"><?= htmlspecialchars($n['type']) ?></p>
        <p class="text-gray-700"><?= htmlspecialchars($n['contenu']) ?></p>
        <p class="text-xs text-gray-500">📅 <?= $n['created_at'] ?></p>
    </div>
    <?php endforeach; ?>
</div>
</body>
</html>
