<?php
session_start();
require_once __DIR__ . '/../config/database.php';
$conn = getConnection();

// 🔒 Accès : il faut être connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$role = $_SESSION['role'] ?? 'apprenant';
$userId = (int)($_SESSION['user_id'] ?? 0);
$message = "";

// 🧯 Seuls admin/formateur peuvent gérer les formations
$isManager = in_array($role, ['admin', 'formateur'], true);

// ⚙️ Fonction d’envoi de notifications
function sendNotification($conn, $user_id, $type, $contenu, $canal = 'mail') {
    $stmt = $conn->prepare("
        INSERT INTO notifications (user_id, type, canal, contenu, statut)
        VALUES (?, ?, ?, ?, 'non_lu')
    ");
    $stmt->execute([$user_id, $type, $canal, $contenu]);
}

// 📥 Gestion des actions CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isManager) {
    if (isset($_POST['add'])) {
    $stmt = $conn->prepare("INSERT INTO formations (titre, formateur, date_debut, date_fin, statut, description)
                            VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $_POST['titre'],
        $_POST['formateur'],
        $_POST['date_debut'],
        $_POST['date_fin'],
        $_POST['statut'],
        $_POST['description'] ?? ''
    ]);

    $message = "✅ Formation ajoutée avec succès";

    // 🔔 Notifier tous les apprenants qu'une nouvelle formation est disponible
    $apprenants = $conn->query("SELECT id FROM users WHERE role = 'apprenant'")->fetchAll(PDO::FETCH_COLUMN);

    foreach ($apprenants as $a_id) {
        $contenu = "📢 Nouvelle formation disponible : « " . htmlspecialchars($_POST['titre']) . " » animée par " . htmlspecialchars($_POST['formateur']) . ".";
        $notif = $conn->prepare("
            INSERT INTO notifications (user_id, type, canal, contenu, statut)
            VALUES (?, 'nouvelle_formation', 'mail', ?, 'non_lu')
        ");
        $notif->execute([$a_id, $contenu]);
    }


    } elseif (isset($_POST['update'])) {
        $stmt = $conn->prepare("UPDATE formations SET titre=?, formateur=?, date_debut=?, date_fin=?, statut=?, description=? WHERE id=?");
        $stmt->execute([
            $_POST['titre'],
            $_POST['formateur'],
            $_POST['date_debut'],
            $_POST['date_fin'],
            $_POST['statut'],
            $_POST['description'] ?? '',
            $_POST['id']
        ]);
        $message = "✅ Modifications enregistrées";
    } elseif (isset($_POST['delete'])) {
        $stmt = $conn->prepare("DELETE FROM formations WHERE id=?");
        $stmt->execute([$_POST['id']]);
        $message = "🗑️ Formation supprimée";
    }
}

// 🔎 Récupération des formations
$formations = $conn->query("SELECT * FROM formations ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);

// 📋 Récupère les formations auxquelles l'utilisateur est inscrit
$inscriptionsUser = [];
if ($role === 'apprenant') {
    $q = $conn->prepare("SELECT formation_id FROM inscriptions WHERE user_id = ?");
    $q->execute([$userId]);
    $inscriptionsUser = $q->fetchAll(PDO::FETCH_COLUMN);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Formations - Formation Interne</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gradient-to-b from-gray-50 to-gray-100 dark:from-gray-900 dark:to-gray-950 
             text-gray-800 dark:text-gray-100 min-h-screen transition-colors duration-500">

    <div class="max-w-6xl mx-auto py-10 px-6 relative">

        <?php
        $flash = $message ?: ($_GET['msg'] ?? '');
        if (!empty($flash)): ?>
        <div id="success-msg"
            class="fixed top-6 right-6 bg-green-500 text-white px-5 py-3 rounded-xl shadow-lg animate-fadeIn z-50">
            <?= htmlspecialchars($flash) ?>
        </div>
        <?php endif; ?>

        <a href="dashboard.php" class="text-indigo-500 hover:text-indigo-700 font-semibold flex items-center gap-1 mb-8">
            ← Retour au tableau de bord
        </a>

        <h1 class="text-3xl font-bold text-indigo-600 dark:text-indigo-400 mb-6 flex items-center gap-2">
            📚 Liste des formations
        </h1>

        <div class="overflow-x-auto bg-white/70 dark:bg-gray-800/40 backdrop-blur-md rounded-2xl shadow-xl p-6">
            <table class="w-full border-collapse">
                <thead>
                    <tr class="text-left border-b border-gray-300 dark:border-gray-700 text-sm uppercase text-gray-500">
                        <th>ID</th>
                        <th>Titre</th>
                        <th>Formateur</th>
                        <th>Date début</th>
                        <th>Date fin</th>
                        <th>Statut</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($formations as $f): ?>
                    <tr class="border-b border-gray-200 dark:border-gray-700 hover:bg-gray-50/50 dark:hover:bg-gray-800/50 transition">

                        <?php if ($isManager): ?>
                            <!-- ✅ Formateurs/Admins -->
                            <form method="POST" class="contents">
                                <td><?= htmlspecialchars($f['id']) ?></td>
                                <td><input name="titre" value="<?= htmlspecialchars($f['titre']) ?>" class="w-full bg-transparent border-b dark:border-gray-600 focus:outline-none"></td>
                                <td><input name="formateur" value="<?= htmlspecialchars($f['formateur']) ?>" class="w-full bg-transparent border-b dark:border-gray-600 focus:outline-none"></td>
                                <td><input type="date" name="date_debut" value="<?= htmlspecialchars($f['date_debut']) ?>" class="rounded-lg border dark:border-gray-600 dark:bg-gray-700 px-2"></td>
                                <td><input type="date" name="date_fin" value="<?= htmlspecialchars($f['date_fin']) ?>" class="rounded-lg border dark:border-gray-600 dark:bg-gray-700 px-2"></td>
                                <td>
                                    <select name="statut" class="rounded-lg border dark:border-gray-600 bg-white dark:bg-gray-700">
                                        <option value="active" <?= $f['statut'] === 'active' ? 'selected' : '' ?>>Active</option>
                                        <option value="inactive" <?= $f['statut'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                    </select>
                                </td>
                                <td class="flex gap-2 justify-end py-2">
                                    <input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
                                    <input type="hidden" name="description" value="<?= htmlspecialchars($f['description'] ?? '') ?>">
                                    <button name="update" class="bg-blue-500 hover:bg-blue-600 text-white px-3 py-1 rounded-md text-sm transition">Modifier</button>
                                    <button name="delete" class="bg-red-500 hover:bg-red-600 text-white px-3 py-1 rounded-md text-sm transition">Supprimer</button>
                                </td>
                            </form>

                        <?php else: ?>
                            <!-- 👨‍🎓 Apprenant -->
                            <td><?= htmlspecialchars($f['id']) ?></td>
                            <td><?= htmlspecialchars($f['titre']) ?></td>
                            <td><?= htmlspecialchars($f['formateur']) ?></td>
                            <td><?= htmlspecialchars($f['date_debut']) ?></td>
                            <td><?= htmlspecialchars($f['date_fin']) ?></td>
                            <td>
                                <?php if ($f['statut'] === 'active'): ?>
                                    <span class="px-2 py-1 rounded bg-green-100 text-green-700 text-xs">Active</span>
                                <?php else: ?>
                                    <span class="px-2 py-1 rounded bg-gray-200 text-gray-700 text-xs">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-right py-2">
                                <?php
                                    $already = in_array($f['id'], $inscriptionsUser, true);
                                    $inactive = ($f['statut'] !== 'active');
                                ?>
                                <?php if ($already): ?>
                                    <!-- 🔁 Désinscription -->
                                    <form method="POST" action="desinscrire.php" class="inline-block">
                                        <input type="hidden" name="formation_id" value="<?= (int)$f['id'] ?>">
                                        <button type="submit"
                                            onclick="return confirm('⚠️ Êtes-vous sûr de vouloir vous désinscrire de cette formation ?');"
                                            class="bg-red-500 hover:bg-red-600 text-white px-3 py-1 rounded-md text-sm transition">
                                            Se désinscrire
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <form method="POST" action="inscrire.php" class="inline-block">
                                        <input type="hidden" name="formation_id" value="<?= (int)$f['id'] ?>">
                                        <button type="submit"
                                            class="bg-indigo-600 hover:bg-indigo-700 disabled:bg-gray-400 text-white px-3 py-1 rounded-md text-sm transition"
                                            <?= $inactive ? 'disabled' : '' ?>>
                                            S’inscrire
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>

                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($isManager): ?>
        <h2 class="text-2xl font-semibold mt-10 mb-4 flex items-center gap-2 text-indigo-500">➕ Ajouter une formation</h2>
        <form method="POST" class="flex flex-wrap gap-3 bg-white/60 dark:bg-gray-800/40 p-5 rounded-xl shadow-lg">
            <input type="text" name="titre" placeholder="Titre" required class="flex-1 rounded-lg px-3 py-2 border dark:border-gray-600 dark:bg-gray-700">
            <input type="text" name="formateur" placeholder="Formateur" required class="flex-1 rounded-lg px-3 py-2 border dark:border-gray-600 dark:bg-gray-700">
            <input type="date" name="date_debut" required class="rounded-lg px-3 py-2 border dark:border-gray-600 dark:bg-gray-700">
            <input type="date" name="date_fin" required class="rounded-lg px-3 py-2 border dark:border-gray-600 dark:bg-gray-700">
            <select name="statut" class="rounded-lg px-3 py-2 border dark:border-gray-600 dark:bg-gray-700">
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
            </select>
            <textarea name="description" placeholder="Description..." rows="2" class="flex-1 rounded-lg px-3 py-2 border dark:border-gray-600 dark:bg-gray-700"></textarea>
            <button name="add" class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg font-semibold">Ajouter</button>
        </form>
        <?php endif; ?>
    </div>

    <style>
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-fadeIn { animation: fadeIn 0.4s ease-out; }
    </style>

    <script>
        const msg = document.getElementById('success-msg');
        if (msg) {
            setTimeout(() => {
                msg.style.transition = "opacity 0.5s ease";
                msg.style.opacity = "0";
                setTimeout(() => msg.remove(), 500);
            }, 3000);
        }
    </script>
</body>
</html>
