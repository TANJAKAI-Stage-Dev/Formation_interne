<?php
session_start();
require_once __DIR__ . '/../config/database.php';
$conn = getConnection();

// 1. 🔒 Vérification de session et rôle (Admin/Formateur requis)
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'formateur'])) {
    header('Location: login.php');
    exit;
}

// 2. 🆔 Récupérer l'ID de la formation
$formationId = (int)($_GET['formation_id'] ?? 0);
if ($formationId === 0) {
    // Rediriger si l'ID n'est pas fourni
    header('Location: formations.php'); 
    exit;
}

// 3. 📚 Récupérer les informations de la formation (pour l'affichage)
$stmtFormation = $conn->prepare("SELECT titre, formateur FROM formations WHERE id = ?");
$stmtFormation->execute([$formationId]);
$formation = $stmtFormation->fetch(PDO::FETCH_ASSOC);

if (!$formation) {
    echo "Formation non trouvée.";
    exit;
}

$message = "";
$uploadDirFS = __DIR__ . '/../../uploads/modules/'; // ⚠️ Créez ce dossier !
if (!is_dir($uploadDirFS)) {
    mkdir($uploadDirFS, 0777, true);
}

// 4. 🚀 Gestion des actions POST (AJOUT/SUPPRESSION/MODIFICATION)

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // --- AJOUTER UN MODULE ---
    if (isset($_POST['add_module'])) {
        $titre = $_POST['titre'];
        $type = $_POST['type'];
        $ordre = (int)$_POST['ordre'];
        $url = $_POST['url'] ?? null;
        $errorMsg = '';
        
        // Logique d'upload pour les types 'fichier' (si vous ajoutez cette fonctionnalité)
        // Pour l'instant, on se concentre sur 'url' ou 'quiz'
        
        // On insère dans la table modules
        $stmt = $conn->prepare("
            INSERT INTO modules (formation_id, titre, type, url, ordre)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$formationId, $titre, $type, $url, $ordre]);
        
        $message = "✅ Module '$titre' ajouté avec succès.";
    }

    // --- SUPPRIMER UN MODULE ---
    elseif (isset($_POST['delete_module'])) {
        $moduleId = (int)$_POST['module_id'];
        $stmt = $conn->prepare("DELETE FROM modules WHERE id = ?");
        $stmt->execute([$moduleId]);
        $message = "🗑️ Module supprimé.";
    }
    
    // NOTE : Vous ajouterez la logique de MODIFICATION plus tard
}

// 5. 📑 Récupérer les modules existants pour l'affichage
$stmtModules = $conn->prepare("
    SELECT * FROM modules WHERE formation_id = ? ORDER BY ordre ASC
");
$stmtModules->execute([$formationId]);
$modules = $stmtModules->fetchAll(PDO::FETCH_ASSOC);

// Récupérer la liste des quiz pour l'option de type 'quiz'
$quizList = $conn->query("SELECT id, titre FROM quizzes")->fetchAll(PDO::FETCH_ASSOC);
// Si la table quizzes n'existe pas encore, cette ligne générera une erreur.
// Assurez-vous d'avoir créé au moins la table 'quizzes' : ID | TITRE | ...
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des Modules - <?= htmlspecialchars($formation['titre']) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    </head>
<body class="bg-gray-100 dark:bg-gray-900 text-gray-800 dark:text-gray-100 min-h-screen">

<div class="max-w-4xl mx-auto py-10 px-6">
    <a href="formations.php" class="text-indigo-500 hover:text-indigo-700 font-semibold mb-8 block">
        ← Retour à la liste des formations
    </a>

    <h1 class="text-3xl font-bold text-indigo-600 dark:text-indigo-400 mb-2">
        📂 Modules de formation
    </h1>
    <h2 class="text-xl text-gray-600 dark:text-gray-300 mb-8">
        Formation : **<?= htmlspecialchars($formation['titre']) ?>** (Formateur : <?= htmlspecialchars($formation['formateur']) ?>)
    </h2>

    <?php if (!empty($message)): ?>
    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4">
        <?= htmlspecialchars($message) ?>
    </div>
    <?php endif; ?>

    <div class="bg-white dark:bg-gray-800 p-6 rounded-xl shadow-lg mb-10">
        <h3 class="text-xl font-semibold mb-4 text-indigo-500">➕ Ajouter un nouveau module</h3>
        <form method="POST" class="space-y-4">
            <div>
                <label for="titre" class="block text-sm font-medium">Titre du module</label>
                <input type="text" name="titre" required class="w-full rounded-lg border px-3 py-2 mt-1">
            </div>

            <div class="flex space-x-4">
                <div class="flex-1">
                    <label for="type" class="block text-sm font-medium">Type de contenu</label>
                    <select id="module-type" name="type" required class="w-full rounded-lg border px-3 py-2 mt-1">
                        <option value="texte">Texte/HTML</option>
                        <option value="video">Vidéo (URL YouTube/Vimeo)</option>
                        <option value="pdf">Document PDF (URL)</option>
                        <option value="quiz">Quiz</option>
                        </select>
                </div>
                <div class="flex-1">
                    <label for="ordre" class="block text-sm font-medium">Ordre</label>
                    <input type="number" name="ordre" value="<?= count($modules) + 1 ?>" required class="w-full rounded-lg border px-3 py-2 mt-1">
                </div>
            </div>

            <div id="url-field">
                <label for="url" class="block text-sm font-medium">URL du contenu (ou lien externe)</label>
                <input type="url" name="url" placeholder="Ex: https://youtube.com/..." class="w-full rounded-lg border px-3 py-2 mt-1">
            </div>

            <div id="quiz-field" style="display:none;">
                <label for="quiz_id" class="block text-sm font-medium">Sélectionner un Quiz existant</label>
                <select name="url" class="w-full rounded-lg border px-3 py-2 mt-1">
                    <?php foreach ($quizList as $quiz): ?>
                    <option value="<?= htmlspecialchars($quiz['id']) ?>"><?= htmlspecialchars($quiz['titre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <button type="submit" name="add_module" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg font-medium">
                Ajouter le module
            </button>
        </form>
    </div>

    <div class="bg-white dark:bg-gray-800 p-6 rounded-xl shadow-lg">
        <h3 class="text-xl font-semibold mb-4 text-indigo-500">Liste des modules (<?= count($modules) ?>)</h3>

        <?php if (empty($modules)): ?>
            <p class="text-gray-500">Aucun module n'a encore été ajouté à cette formation.</p>
        <?php else: ?>
        <table class="w-full table-auto">
            <thead>
                <tr class="text-left text-sm uppercase text-gray-500 border-b">
                    <th class="py-2">Ordre</th>
                    <th>Titre</th>
                    <th>Type</th>
                    <th>Lien/ID</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($modules as $module): ?>
                <tr class="border-b dark:border-gray-700 hover:bg-gray-50/50 dark:hover:bg-gray-700/50">
                    <td class="py-3"><?= htmlspecialchars($module['ordre']) ?></td>
                    <td><?= htmlspecialchars($module['titre'] ?? 'N/A') ?></td>
                    <td><?= htmlspecialchars($module['type']) ?></td>
                    <td>
                        <?php 
                        // Affiche le lien ou l'ID selon le type
                        if ($module['type'] === 'quiz') {
                            echo "Quiz ID: " . htmlspecialchars($module['url']);
                        } else {
                            echo "<a href='" . htmlspecialchars($module['url'] ?? '#') . "' target='_blank' class='text-blue-500 truncate block max-w-[200px]'>" . htmlspecialchars($module['url'] ?? '') . "</a>";
                        }
                        ?>
                    </td>
                    <td class="text-right space-x-2">
                        <?php if ($module['type'] === 'quiz'): ?>
                            <a href="gestion_quiz.php?quiz_id=<?= htmlspecialchars($module['url']) ?>" class="bg-yellow-500 text-white px-3 py-1 rounded text-xs">Gérer Quiz</a>
                        <?php endif; ?>
                        
                        <form method="POST" class="inline-block">
                            <input type="hidden" name="module_id" value="<?= (int)$module['id'] ?>">
                            <button name="delete_module" class="bg-red-500 text-white px-3 py-1 rounded text-xs">Supprimer</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<script>
    // 💡 Script pour afficher/masquer le champ URL ou le sélecteur de Quiz
    document.addEventListener('DOMContentLoaded', function() {
        const moduleType = document.getElementById('module-type');
        const urlField = document.getElementById('url-field');
        const quizField = document.getElementById('quiz-field');

        function updateFields() {
            if (moduleType.value === 'quiz') {
                urlField.style.display = 'none';
                quizField.style.display = 'block';
            } else {
                urlField.style.display = 'block';
                quizField.style.display = 'none';
            }
        }

        moduleType.addEventListener('change', updateFields);
        updateFields(); // Appel initial pour définir l'état
    });
</script>

</body>
</html>
?>