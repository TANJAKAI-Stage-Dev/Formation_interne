<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../api/create_notification.php';
require_once __DIR__ . '/../api/send_email.php';

$conn = getConnection();

// 🔐 Vérifie que l'utilisateur est connecté
$userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;

// 🔔 Nombre de notifications non lues
$nbNotif = 0;
if ($userId > 0) {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND statut = 'non_lu'");
    $stmt->execute([$userId]);
    $nbNotif = (int)$stmt->fetchColumn();
}
?>

<nav class="navbar">
    <div class="nav-left">
        <h1>🎓 Formation Interne</h1>
    </div>

    <div class="nav-right">

        <a href="dashboard.php">🏠 Tableau de bord</a>

        <?php if ($_SESSION['role'] === 'admin'): ?>
        <a href="users.php">👥 Utilisateurs</a>
        <?php endif; ?>

        <a href="formations.php">📚 Formations</a>

        <!-- 🔔 Bouton Notifications avec badge -->
        <a href="notifications.php" class="relative">
            🔔 Notifications

            <?php if ($nbNotif > 0): ?>
                <span
                    style="
                        position:absolute;
                        top:-8px;
                        right:-10px;
                        background:red;
                        color:white;
                        border-radius:50%;
                        font-size:12px;
                        padding:2px 6px;
                        font-weight:bold;
                        box-shadow:0 0 5px rgba(0,0,0,0.3);
                    ">
                    <?= $nbNotif ?>
                </span>
            <?php endif; ?>
        </a>

        <a href="profile.php">👤 Profil</a>
        <a href="logout.php">🚪 Déconnexion</a>

    </div>
</nav>
