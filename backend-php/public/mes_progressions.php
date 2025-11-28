<?php
session_start();
require_once __DIR__ . '/../config/database.php';
$conn = getConnection();

// Vérification utilisateur connecté
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$userId = $_SESSION['user_id'];

// Récupérer les tentatives avec jointures pour tout afficher proprement
$stmt = $conn->prepare("
    SELECT 
        f.titre AS formation,
        m.type AS module_type,
        t.score,
        t.pourcentage,
        t.date_tentative
    FROM tentatives t
    JOIN quizzes q ON q.id = t.quiz_id
    JOIN modules m ON m.id = q.module_id
    JOIN formations f ON f.id = m.formation_id
    WHERE t.user_id = ?
    ORDER BY t.date_tentative DESC
");
$stmt->execute([$userId]);
$progressions = $stmt->fetchAll(PDO::FETCH_ASSOC);

$msg = isset($_GET['msg']) ? urldecode($_GET['msg']) : null;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mes progressions</title>
    <style>
        body {
            background-color: #0b1120;
            color: #d1d5db;
            font-family: 'Segoe UI', sans-serif;
            margin: 0;
            padding: 0;
        }
        .container {
            width: 80%;
            margin: 50px auto;
        }
        h1 {
            color: #818cf8;
            font-size: 2.2em;
            margin-bottom: 20px;
        }
        a {
            color: #818cf8;
            text-decoration: none;
        }
        a:hover {
            text-decoration: underline;
        }
        .msg {
            background-color: #1e293b;
            padding: 15px;
            border-left: 4px solid #10b981;
            margin-bottom: 20px;
            border-radius: 6px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            background-color: #1e293b;
            border-radius: 6px;
            overflow: hidden;
        }
        th, td {
            padding: 12px;
            text-align: left;
        }
        th {
            background-color: #374151;
            color: #93c5fd;
        }
        tr:nth-child(even) {
            background-color: #111827;
        }
        em {
            color: #9ca3af;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="index.php">← Retour au tableau de bord</a>
        <h1>📊 Mes progressions</h1>

        <?php if ($msg): ?>
            <div class="msg"><?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>

        <?php if (empty($progressions)): ?>
            <p><em>Aucune progression enregistrée pour le moment.</em></p>
        <?php else: ?>
            <table>
                <tr>
                    <th>Formation</th>
                    <th>Type</th>
                    <th>Score</th>
                    <th>Pourcentage</th>
                    <th>Date</th>
                </tr>
                <?php foreach ($progressions as $p): ?>
                    <tr>
                        <td><?= htmlspecialchars($p['formation']) ?></td>
                        <td><?= htmlspecialchars($p['module_type']) ?></td>
                        <td><?= htmlspecialchars($p['score']) ?></td>
                        <td><?= htmlspecialchars($p['pourcentage']) ?>%</td>
                        <td><?= htmlspecialchars($p['date_tentative']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
</body>
</html>
