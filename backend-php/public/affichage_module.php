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
$moduleId = (int)($_GET['module_id'] ?? 0);

if ($moduleId === 0) {
    header('Location: mes_formations.php');
    exit;
}

// 1. Récupérer les informations du module et de la formation associée
$stmtModule = $conn->prepare("
    SELECT m.id, m.titre, m.type, m.url, m.formation_id, 
           f.titre AS formation_titre, f.id AS formation_id
    FROM modules m
    JOIN formations f ON m.formation_id = f.id
    WHERE m.id = ?
");
$stmtModule->execute([$moduleId]);
$module = $stmtModule->fetch(PDO::FETCH_ASSOC);

if (!$module) {
    header('Location: mes_formations.php?msg=' . urlencode('⚠️ Module non trouvé.'));
    exit;
}

$formationId = (int)$module['formation_id'];

// 2. Vérifier que l'utilisateur est inscrit à la formation du module
$stmtInscription = $conn->prepare("SELECT COUNT(*) FROM inscriptions WHERE user_id = ? AND formation_id = ?");
$stmtInscription->execute([$userId, $formationId]);
if ($stmtInscription->fetchColumn() == 0) {
    header('Location: mes_formations.php?msg=' . urlencode('⚠️ Vous n\'avez pas accès à ce module.'));
    exit;
}

// 3. Récupérer le statut actuel de progression
$stmtProgression = $conn->prepare("
    SELECT statut, date_progression
    FROM progressions 
    WHERE user_id = ? AND module_id = ?
");
$stmtProgression->execute([$userId, $moduleId]);
$progression = $stmtProgression->fetch(PDO::FETCH_ASSOC);
$status = $progression['statut'] ?? 'non_commence';
$isCompleted = ($status === 'complet');
$message = "";

// 4. Gestion de l'action POST : Marquer comme terminé
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_complete'])) {
    if (!$isCompleted) {
        // Utiliser INSERT OR REPLACE INTO ou UPSERT (selon la base de données/PDO)
        // Ici, on utilise un REPLACE pour gérer l'insertion ou la mise à jour
        $stmtUpdate = $conn->prepare("
            REPLACE INTO progressions (user_id, module_id, statut, date_progression)
            VALUES (?, ?, 'complet', NOW())
        ");
        $stmtUpdate->execute([$userId, $moduleId]);
        $message = "✅ Module marqué comme terminé ! Félicitations.";
        $isCompleted = true; // Mettre à jour l'état après succès
        
        // Redirection pour éviter la resoumission du formulaire
        header("Location: affichage_module.php?module_id=$moduleId&msg=" . urlencode($message));
        exit;
    }
}

// Récupérer le message après redirection
if (isset($_GET['msg'])) {
    $message = htmlspecialchars($_GET['msg']);
}

// 5. Fonctions d'aide pour l'affichage du contenu (contenu de m.url)
function renderContent($type, $url) {
    $html = '';
    
    // Simplification : Traiter 'url' comme un lien ou un chemin de fichier
    if (empty($url)) {
        return "<p class='text-xl text-red-500'>❌ Contenu non défini pour ce module.</p>";
    }

    switch ($type) {
        case 'video':
            // Exemple basique pour intégrer une vidéo à partir d'une URL
            // (Note: Nécessiterait une analyse d'URL plus sophistiquée pour YouTube/Vimeo)
            $html = "<iframe class='w-full aspect-video rounded-xl shadow-2xl' src='$url' frameborder='0' allowfullscreen></iframe>";
            break;
        case 'pdf':
            // Affichage PDF (via embed ou Google Docs Viewer)
            $html = "<iframe class='w-full h-[600px] border-4 rounded-xl' src='$url'></iframe>";
            break;
        case 'texte':
            // Affichage de contenu HTML / Texte formaté.
            // Si l'URL pointe vers un fichier HTML ou un contenu stocké dans la colonne 'url', on l'affiche
            $html = "<div class='prose dark:prose-invert max-w-none p-4 border rounded-xl bg-gray-50 dark:bg-gray-700'>" . $url . "</div>";
            break;
        default:
            $html = "<a href='$url' target='_blank' class='text-indigo-500 hover:underline'>Télécharger ou voir le contenu ({$type})</a>";
            break;
    }
    return $html;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Module : <?= htmlspecialchars($module['titre']) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/tailwindcss/2.2.19/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 dark:bg-gray-900 text-gray-800 dark:text-gray-100 min-h-screen">
<div class="max-w-6xl mx-auto py-10 px-6">

    <a href="mes_formations_detail.php?id=<?= $formationId ?>" class="text-indigo-500 hover:text-indigo-700 font-semibold mb-8 block">
        ← Retour à <?= htmlspecialchars($module['formation_titre']) ?>
    </a>

    <div class="flex justify-between items-center bg-white dark:bg-gray-800 p-6 rounded-xl shadow-lg mb-8">
        <div>
            <p class="text-sm text-gray-500 dark:text-gray-400">Formation : <?= htmlspecialchars($module['formation_titre']) ?></p>
            <h1 class="text-3xl font-bold text-indigo-600 dark:text-indigo-400">
                <?= htmlspecialchars($module['titre']) ?>
            </h1>
        </div>
        
        <div class="text-right">
            <?php if ($isCompleted): ?>
                <span class="inline-flex items-center px-4 py-2 text-sm font-semibold text-green-700 bg-green-100 rounded-full dark:bg-green-900 dark:text-green-300">
                    ✅ Terminé
                </span>
            <?php else: ?>
                <span class="inline-flex items-center px-4 py-2 text-sm font-semibold text-gray-700 bg-gray-100 rounded-full dark:bg-gray-700 dark:text-gray-300">
                    ⏳ En cours
                </span>
            <?php endif; ?>
        </div>
    </div>
    
    <?php if (!empty($message)): ?>
    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4">
        <?= htmlspecialchars($message) ?>
    </div>
    <?php endif; ?>

    <div class="bg-white dark:bg-gray-800 p-6 rounded-xl shadow-lg mb-8">
        <h2 class="text-2xl font-semibold mb-4 text-indigo-500">Contenu du Module (Type: <?= ucfirst($module['type']) ?>)</h2>
        
        <div class="content-display">
            <?= renderContent($module['type'], $module['url']) ?>
        </div>
    </div>

    <div class="text-center">
        <?php if ($isCompleted): ?>
            <button class="bg-gray-400 text-white px-8 py-3 rounded-lg font-bold cursor-not-allowed" disabled>
                Module Complété
            </button>
        <?php else: ?>
            <form method="POST" onsubmit="return confirm('Confirmez-vous que vous avez terminé ce module ?')">
                <button type="submit" name="mark_complete" class="bg-indigo-600 hover:bg-indigo-700 text-white px-8 py-3 rounded-lg font-bold transition duration-300 transform hover:scale-105">
                    Marquer comme terminé et continuer
                </button>
            </form>
        <?php endif; ?>
    </div>
    
</div>
</body>
</html>