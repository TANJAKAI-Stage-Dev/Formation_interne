<?php
session_start();
require_once __DIR__ . '/../config/database.php';
$conn = getConnection();

// 🔒 Vérifier la connexion
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Vérifier que le rôle est bien "apprenant"
if ($_SESSION['role'] !== 'apprenant') {
    header('Location: dashboard.php?msg=' . urlencode('⛔ Accès réservé aux apprenants.'));
    exit;
}

$user_id = $_SESSION['user_id'];
$nom = $_SESSION['nom'];

// 🔍 Récupérer les formations auxquelles l'utilisateur est inscrit
$sql = "
    SELECT f.id, f.titre, f.formateur, f.date_debut, f.date_fin, f.statut, f.description, i.date_inscription
    FROM inscriptions i
    JOIN formations f ON i.formation_id = f.id
    WHERE i.user_id = ?
    ORDER BY f.date_debut DESC
";
$stmt = $conn->prepare($sql);
$stmt->execute([$user_id]);
$formations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mes formations - Formation Interne</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gradient-to-b from-gray-50 to-gray-100 dark:from-gray-900 dark:to-gray-950 
             text-gray-800 dark:text-gray-100 min-h-screen transition-colors duration-500">

    <!-- 🔝 Navbar -->
    <nav class="bg-white/80 dark:bg-gray-800/80 backdrop-blur-md shadow-md sticky top-0 z-50 transition-all duration-500">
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

    <!-- 📚 Contenu principal -->
    <main class="max-w-5xl mx-auto px-6 py-10">
        <h2 class="text-3xl font-bold mb-6 text-indigo-600 dark:text-indigo-400 flex items-center gap-2">
            📘 Mes formations
        </h2>
        <p class="text-gray-600 dark:text-gray-300 mb-10">
            Voici la liste des formations auxquelles <strong><?= htmlspecialchars($nom) ?></strong> est inscrit :
        </p>

        <?php if (empty($formations)): ?>
            <div class="bg-white/70 dark:bg-gray-800/50 rounded-2xl shadow-lg p-6 text-center">
                <p class="text-gray-500">❌ Vous n’êtes inscrit à aucune formation pour le moment.</p>
                <a href="formations.php" class="inline-block mt-4 bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg transition">
                    📚 Voir les formations disponibles
                </a>
            </div>
        <?php else: ?>
            <div class="grid md:grid-cols-2 gap-6">
                <?php foreach ($formations as $f): ?>
                    <div class="bg-white/80 dark:bg-gray-800/70 backdrop-blur-md rounded-2xl shadow-xl p-6 transition hover:-translate-y-1">
                        <h3 class="text-xl font-semibold text-indigo-600 dark:text-indigo-400 mb-2">
                            <?= htmlspecialchars($f['titre']) ?>
                        </h3>
                        <p class="text-sm text-gray-500 mb-3">👨‍🏫 Formateur : <?= htmlspecialchars($f['formateur']) ?></p>
                        <p class="text-sm text-gray-600 dark:text-gray-300 mb-3">
                            📅 Du <?= htmlspecialchars($f['date_debut']) ?> au <?= htmlspecialchars($f['date_fin']) ?>
                        </p>
                        <p class="text-sm text-gray-600 dark:text-gray-300 mb-3">
                            🕓 Inscrit le <?= date('d/m/Y à H:i', strtotime($f['date_inscription'])) ?>
                        </p>
                        <p class="text-sm text-gray-600 dark:text-gray-300 mb-4">
                            <?= nl2br(htmlspecialchars($f['description'])) ?>
                        </p>
                        <span class="px-3 py-1 text-xs font-semibold rounded-lg 
                            <?= $f['statut'] === 'active' ? 'bg-green-100 text-green-700' : 'bg-gray-300 text-gray-700' ?>">
                            <?= $f['statut'] === 'active' ? 'Active' : 'Inactive' ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <!-- ⚙️ Footer -->
    <footer class="text-center text-sm text-gray-500 dark:text-gray-400 py-6 border-t border-gray-200 dark:border-gray-700 mt-10">
        © <?= date('Y') ?> Formation Interne — Développé avec ❤️ en PHP & Tailwind
    </footer>
</body>
</html>
