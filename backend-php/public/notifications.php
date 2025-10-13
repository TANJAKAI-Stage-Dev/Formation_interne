<?php
session_start();
require_once __DIR__ . '/../config/database.php';
$conn = getConnection();

// 🔒 Vérifie la connexion
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$user_role = $_SESSION['role'] ?? 'apprenant'; // ⚠️ Assure-toi que ce champ est défini dans la session
$message = "";

// 🧹 Marquer une notification comme lue
if (isset($_POST['mark_read'])) {
    $notif_id = (int)$_POST['notif_id'];
    $stmt = $conn->prepare("UPDATE notifications SET statut = 'lu' WHERE id = ? AND user_id = ?");
    $stmt->execute([$notif_id, $user_id]);
    $message = "✅ Notification marquée comme lue.";
}

// 🧹 Tout marquer comme lu
if (isset($_POST['mark_all'])) {
    $stmt = $conn->prepare("UPDATE notifications SET statut = 'lu' WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $message = "✅ Toutes les notifications ont été marquées comme lues.";
}

// 🗑️ Supprimer une notification
if (isset($_POST['delete'])) {
    $notif_id = (int)$_POST['notif_id'];
    $stmt = $conn->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
    $stmt->execute([$notif_id, $user_id]);
    $message = "🗑️ Notification supprimée.";
}

// 🗑️ Tout supprimer
if (isset($_POST['delete_all'])) {
    $stmt = $conn->prepare("DELETE FROM notifications WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $message = "🧹 Toutes les notifications ont été supprimées.";
}

// 🔎 Récupération des notifications selon le rôle
if ($user_role === 'admin') {
    // 👑 L’admin voit toutes les notifications
    $stmt = $conn->prepare("SELECT n.*, u.nom AS utilisateur
                            FROM notifications n
                            LEFT JOIN users u ON n.user_id = u.id
                            ORDER BY n.date_creation DESC");
    $stmt->execute();
} else {
    // 👨‍🎓 ou 👨‍🏫 : notifications propres à l’utilisateur connecté
    $stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY date_creation DESC");
    $stmt->execute([$user_id]);
}
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Mes Notifications - Formation Interne</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gradient-to-b from-gray-50 to-gray-100 dark:from-gray-900 dark:to-gray-950 
             text-gray-800 dark:text-gray-100 min-h-screen transition-colors duration-500">

  <div class="max-w-5xl mx-auto py-10 px-6">

    <a href="dashboard.php" class="text-indigo-500 hover:text-indigo-700 font-semibold flex items-center gap-1 mb-6">
      ← Retour au tableau de bord
    </a>

    <h1 class="text-3xl font-bold text-indigo-600 dark:text-indigo-400 mb-6">
      🔔 Mes Notifications
      <?php if ($user_role === 'admin'): ?>
        <span class="text-sm text-gray-400">(Vue administrateur)</span>
      <?php elseif ($user_role === 'formateur'): ?>
        <span class="text-sm text-gray-400">(Vue formateur)</span>
      <?php endif; ?>
    </h1>

    <?php if ($message): ?>
      <div id="alert" class="bg-green-500 text-white px-4 py-2 rounded-lg mb-4"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <?php if (count($notifications) === 0): ?>
      <p class="text-gray-500 text-center mt-10">Aucune notification pour le moment 📭</p>
    <?php else: ?>

      <form method="POST" class="flex justify-end gap-3 mb-4">
        <button name="mark_all" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg text-sm transition">
          Tout marquer comme lu
        </button>
        <button name="delete_all" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg text-sm transition"
                onclick="return confirm('⚠️ Êtes-vous sûr de vouloir supprimer toutes les notifications ?');">
          Tout supprimer
        </button>
      </form>

      <div class="bg-white/70 dark:bg-gray-800/50 rounded-2xl shadow-xl divide-y divide-gray-200 dark:divide-gray-700">
        <?php foreach ($notifications as $n): ?>
          <div class="p-5 flex justify-between items-center <?= $n['statut'] === 'non_lu' ? 'bg-yellow-50 dark:bg-yellow-900/30' : '' ?>">
            <div>
              <p class="text-gray-800 dark:text-gray-100 font-medium">
                <?= htmlspecialchars($n['contenu']) ?>
              </p>

              <p class="text-xs text-gray-500 mt-1">
                Type : <?= htmlspecialchars($n['type']) ?> — Canal : <?= htmlspecialchars($n['canal']) ?>
                <?php if ($user_role === 'admin' && !empty($n['utilisateur'])): ?>
                  — Utilisateur : <span class="text-indigo-400"><?= htmlspecialchars($n['utilisateur']) ?></span>
                <?php endif; ?>
              </p>
            </div>

            <div class="flex gap-2">
              <?php if ($n['statut'] === 'non_lu'): ?>
                <form method="POST">
                  <input type="hidden" name="notif_id" value="<?= (int)$n['id'] ?>">
                  <button name="mark_read" class="bg-green-500 hover:bg-green-600 text-white px-3 py-1 rounded text-xs">Marquer lu</button>
                </form>
              <?php endif; ?>

              <form method="POST" onsubmit="return confirm('Supprimer cette notification ?');">
                <input type="hidden" name="notif_id" value="<?= (int)$n['id'] ?>">
                <button name="delete" class="bg-red-500 hover:bg-red-600 text-white px-3 py-1 rounded text-xs">Supprimer</button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <script>
    // 🔄 Auto-disparition du message
    const alertBox = document.getElementById("alert");
    if (alertBox) {
      setTimeout(() => alertBox.style.display = "none", 3000);
    }
  </script>
</body>
</html>
