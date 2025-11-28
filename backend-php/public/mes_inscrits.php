<?php
session_start();
require_once __DIR__ . '/../config/database.php';
$conn = getConnection();

// 🔒 Sécurité : accès réservé aux formateurs
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'formateur') {
    header('Location: dashboard.php?msg=' . urlencode('⛔ Accès réservé aux formateurs.'));
    exit;
}

$formateur = $_SESSION['nom'];
$email = $_SESSION['email'];

// 🔍 Récupérer les formations du formateur
$stmt = $conn->prepare("
    SELECT f.id, f.titre, f.date_debut, f.date_fin, f.statut
    FROM formations f
    WHERE f.formateur = ?
    ORDER BY f.date_debut DESC
");
$stmt->execute([$formateur]);
$formations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Mes inscrits - Formation Interne</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gradient-to-b from-gray-50 to-gray-100 dark:from-gray-900 dark:to-gray-950 
             text-gray-800 dark:text-gray-100 min-h-screen transition-colors duration-500">

  <!-- 🔝 Navbar -->
  <nav class="bg-white/80 dark:bg-gray-800/80 backdrop-blur-md shadow-md sticky top-0 z-50">
    <div class="max-w-7xl mx-auto px-4 py-3 flex justify-between items-center">
      <h1 class="text-2xl font-bold text-indigo-600 dark:text-indigo-400">🎓 Formation Interne</h1>
      <div class="flex items-center gap-6">
        <a href="dashboard.php" class="text-indigo-500 hover:text-indigo-700 font-semibold">← Retour</a>
        <form action="logout.php" method="POST">
          <button class="bg-red-500 hover:bg-red-600 text-white px-3 py-1 rounded-lg text-sm transition">Déconnexion</button>
        </form>
      </div>
    </div>
  </nav>

  <!-- 📘 Contenu principal -->
  <main class="max-w-6xl mx-auto px-6 py-10">
    <h2 class="text-3xl font-bold mb-8 text-indigo-600 dark:text-indigo-400 flex items-center gap-2">
      👨‍🏫 Mes inscrits
    </h2>

    <?php if (empty($formations)): ?>
      <div class="bg-white/80 dark:bg-gray-800/70 p-6 rounded-xl shadow-lg text-center">
        <p class="text-gray-500">Aucune formation créée pour le moment.</p>
      </div>
    <?php else: ?>
      <?php foreach ($formations as $f): ?>
        <div class="mb-10 bg-white/70 dark:bg-gray-800/40 p-6 rounded-xl shadow-lg backdrop-blur-md">
          <div class="flex justify-between items-center mb-4">
            <h3 class="text-xl font-semibold text-indigo-600 dark:text-indigo-400">
              📚 <?= htmlspecialchars($f['titre']) ?>
            </h3>
            <span class="text-sm px-3 py-1 rounded-lg <?= $f['statut'] === 'active' ? 'bg-green-100 text-green-700' : 'bg-gray-300 text-gray-700' ?>">
              <?= $f['statut'] === 'active' ? 'Active' : 'Inactive' ?>
            </span>
          </div>
          <p class="text-gray-500 mb-4">
            📅 Du <?= htmlspecialchars($f['date_debut']) ?> au <?= htmlspecialchars($f['date_fin']) ?>
          </p>

          <?php
          // 🧾 Récupérer les inscrits à cette formation
          $q = $conn->prepare("
            SELECT u.nom, u.email, i.date_inscription
            FROM inscriptions i
            JOIN users u ON u.id = i.user_id
            WHERE i.formation_id = ?
            ORDER BY i.date_inscription DESC
          ");
          $q->execute([$f['id']]);
          $inscrits = $q->fetchAll(PDO::FETCH_ASSOC);
          ?>

          <?php if (empty($inscrits)): ?>
            <p class="text-gray-400 italic">Aucun apprenant inscrit pour l’instant.</p>
          <?php else: ?>
            <table class="w-full border-collapse mt-3">
              <thead>
                <tr class="text-left text-gray-500 border-b border-gray-300 dark:border-gray-700">
                  <th>Nom</th>
                  <th>Email</th>
                  <th>Date d’inscription</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($inscrits as $i): ?>
                  <tr class="border-b border-gray-200 dark:border-gray-700 hover:bg-gray-50/50 dark:hover:bg-gray-800/50">
                    <td class="py-2"><?= htmlspecialchars($i['nom']) ?></td>
                    <td><?= htmlspecialchars($i['email']) ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($i['date_inscription'])) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </main>

  <footer class="text-center text-sm text-gray-500 dark:text-gray-400 py-6 border-t border-gray-200 dark:border-gray-700 mt-10">
    © <?= date('Y') ?> Formation Interne — Développé avec ❤️ en PHP & Tailwind
  </footer>
</body>
</html>
