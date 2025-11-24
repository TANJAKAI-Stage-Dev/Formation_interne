<?php
session_start();
require_once __DIR__ . '/../config/database.php';
$conn = getConnection();

// 🔒 Vérification session et rôle Apprenant
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'apprenant') {
    header('Location: login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$formationId = (int)($_GET['id'] ?? 0);

if ($formationId === 0) {
    header('Location: mes_formations.php');
    exit;
}

// 1. Récupérer les infos de la formation et vérifier l'inscription
$stmtFormation = $conn->prepare("
    SELECT f.titre, f.description, f.formateur
    FROM formations f
    JOIN inscriptions i ON f.id = i.formation_id
    WHERE f.id = ? AND i.user_id = ?
");
$stmtFormation->execute([$formationId, $userId]);
$formation = $stmtFormation->fetch(PDO::FETCH_ASSOC);

if (!$formation) {
    // Si la formation n'existe pas ou l'utilisateur n'est pas inscrit
    header('Location: mes_formations.php?msg=' . urlencode('⚠️ Vous n\'êtes pas inscrit à cette formation.'));
    exit;
}

// 2. Récupérer tous les modules de cette formation
$stmtModules = $conn->prepare("
    SELECT id, titre, type, url, ordre
    FROM modules
    WHERE formation_id = ?
    ORDER BY ordre ASC
");
$stmtModules->execute([$formationId]);
$modules = $stmtModules->fetchAll(PDO::FETCH_ASSOC);

// 3. Récupérer les statuts de progression de l'utilisateur pour ces modules
$progressions = [];
if (!empty($modules)) {
    $moduleIds = array_column($modules, 'id');
    $placeholders = implode(',', array_fill(0, count($moduleIds), '?'));
    
    $stmtProgress = $conn->prepare("
        SELECT module_id, statut 
        FROM progressions 
        WHERE user_id = ? AND module_id IN ($placeholders)
    ");
    $stmtProgress->execute(array_merge([$userId], $moduleIds));
    
    // Convertir les résultats en un tableau associatif [module_id => statut]
    foreach ($stmtProgress->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $progressions[$row['module_id']] = $row['statut'];
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($formation['titre']) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 dark:bg-gray-900 text-gray-800 dark:text-gray-100 min-h-screen">
<div class="max-w-4xl mx-auto py-10 px-6">

    <a href="mes_formations.php" class="text-indigo-500 hover:text-indigo-700 font-semibold mb-8 block">
        ← Retour à mes formations
    </a>

    <div class="bg-white dark:bg-gray-800 p-8 rounded-xl shadow-lg mb-8">
        <h1 class="text-3xl font-bold text-indigo-600 dark:text-indigo-400 mb-2">
            Formation : <?= htmlspecialchars($formation['titre']) ?>
        </h1>
        <p class="text-lg text-gray-600 dark:text-gray-300 mb-4">
            <?= htmlspecialchars($formation['description'] ?? '') ?>
        </p>
        <p class="text-sm text-gray-500 dark:text-gray-400">
            Formateur : **<?= htmlspecialchars($formation['formateur']) ?>**
        </p>
    </div>

    <div class="space-y-4">
        <h2 class="text-2xl font-semibold text-indigo-500 mb-4">Plan de la formation</h2>

        <?php if (empty($modules)): ?>
            <div class="bg-white dark:bg-gray-800 p-6 rounded-xl shadow-lg text-gray-500">
                Aucun module n'a encore été ajouté à cette formation.
            </div>
        <?php else: ?>
            <?php foreach ($modules as $module): 
                $status = $progressions[$module['id']] ?? 'non_commence';
                $isCompleted = ($status === 'complet');
                $statusColor = $isCompleted ? 'bg-green-100 border-green-500 dark:bg-green-900/50' : 'bg-white border-indigo-500 dark:bg-gray-800/80';
                $linkText = $isCompleted ? 'Revoir' : 'Démarrer';
                
                // Déterminer le lien de destination
                if ($module['type'] === 'quiz') {
                    // Lier vers la page quiz.php, en utilisant 'url' comme quiz_id
                    $moduleLink = 'quiz.php?quiz_id=' . urlencode($module['url']);
                } else {
                    // Lier vers la page d'affichage du contenu
                    $moduleLink = 'affichage_module.php?module_id=' . (int)$module['id'];
                }
            ?>
            <div class="flex items-center justify-between p-4 border-l-4 rounded-lg shadow-md transition hover:shadow-lg <?= $statusColor ?>">
                <div class="flex items-center space-x-4">
                    <span class="text-xl <?= $isCompleted ? 'text-green-600' : 'text-indigo-600' ?>">
                        <?= $isCompleted ? '✅' : '▶️' ?>
                    </span>
                    <div>
                        <p class="text-sm font-semibold text-gray-600 dark:text-gray-400">Module <?= $module['ordre'] ?> - Type : <?= ucfirst($module['type']) ?></p>
                        <p class="text-lg font-bold">
                            <?= htmlspecialchars($module['titre'] ?? 'Module sans titre') ?>
                        </p>
                    </div>
                </div>
                
                <a href="<?= $moduleLink ?>" 
                   class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg font-medium transition">
                    <?= $linkText ?>
                </a>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
</body>
</html>