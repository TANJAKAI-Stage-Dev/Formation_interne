<?php
require_once __DIR__ . '/../config/database.php';
$conn = getConnection();

$message = "";

// 🧩 Traitement des formulaires
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add'])) {
        $stmt = $conn->prepare("INSERT INTO users (nom, email, motdepasse, role, statut) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$_POST['nom'], $_POST['email'], $_POST['motdepasse'], $_POST['role'], $_POST['statut']]);
        $message = "✅ Utilisateur ajouté avec succès";
    } elseif (isset($_POST['update'])) {
        $stmt = $conn->prepare("UPDATE users SET nom=?, email=?, motdepasse=?, role=?, statut=? WHERE id=?");
        $stmt->execute([$_POST['nom'], $_POST['email'], $_POST['motdepasse'], $_POST['role'], $_POST['statut'], $_POST['id']]);
        $message = "✅ Modifications enregistrées";
    } elseif (isset($_POST['delete'])) {
        $stmt = $conn->prepare("DELETE FROM users WHERE id=?");
        $stmt->execute([$_POST['id']]);
        $message = "🗑️ Utilisateur supprimé";
    }
}

$users = $conn->query("SELECT * FROM users ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des utilisateurs</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gradient-to-b from-gray-50 to-gray-100 dark:from-gray-900 dark:to-gray-950 
             text-gray-800 dark:text-gray-100 min-h-screen transition-colors duration-500">

    <div class="max-w-5xl mx-auto py-10 px-6 relative">

        <!-- 🟢 Message de succès -->
        <?php if (!empty($message)): ?>
        <div id="success-msg"
            class="fixed top-6 right-6 bg-green-500 text-white px-5 py-3 rounded-xl shadow-lg animate-fadeIn z-50">
            <?= htmlspecialchars($message) ?>
        </div>
        <?php endif; ?>

        <a href="dashboard.php" class="text-indigo-500 hover:text-indigo-700 font-semibold flex items-center gap-1 mb-8">
            ← Retour au tableau de bord
        </a>

        <h1 class="text-3xl font-bold text-indigo-600 dark:text-indigo-400 mb-6 flex items-center gap-2">
            👥 Liste des utilisateurs
        </h1>

        <div class="overflow-x-auto bg-white/70 dark:bg-gray-800/40 backdrop-blur-md rounded-2xl shadow-xl p-6">
            <table class="w-full border-collapse">
                <thead>
                    <tr class="text-left border-b border-gray-300 dark:border-gray-700 text-sm uppercase text-gray-500">
                        <th>ID</th>
                        <th>Nom</th>
                        <th>Email</th>
                        <th>Mot de passe</th>
                        <th>Rôle</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                    <tr class="border-b border-gray-200 dark:border-gray-700 hover:bg-gray-50/50 dark:hover:bg-gray-800/50 transition">
                        <form method="POST">
                            <td class="py-2"><?= htmlspecialchars($u['id']) ?></td>
                            <td><input name="nom" value="<?= htmlspecialchars($u['nom']) ?>" class="w-full bg-transparent border-b dark:border-gray-600 focus:outline-none"></td>
                            <td><input name="email" value="<?= htmlspecialchars($u['email']) ?>" class="w-full bg-transparent border-b dark:border-gray-600 focus:outline-none"></td>
                            <td><input name="motdepasse" value="<?= htmlspecialchars($u['motdepasse']) ?>" class="w-full bg-transparent border-b dark:border-gray-600 focus:outline-none"></td>

                            <!-- 🟣 Sélecteur de rôle -->
                            <td>
                                <select name="role" class="rounded-lg border dark:border-gray-600 bg-white dark:bg-gray-700">
                                    <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                                    <option value="formateur" <?= $u['role'] === 'formateur' ? 'selected' : '' ?>>Formateur</option>
                                    <option value="apprenant" <?= $u['role'] === 'apprenant' ? 'selected' : '' ?>>Apprenant</option>
                                </select>
                            </td>

                            <!-- 🟢 Sélecteur de statut -->
                            <td>
                                <select name="statut" class="rounded-lg border dark:border-gray-600 bg-white dark:bg-gray-700">
                                    <option value="actif" <?= $u['statut'] === 'actif' ? 'selected' : '' ?>>Actif</option>
                                    <option value="inactif" <?= $u['statut'] === 'inactif' ? 'selected' : '' ?>>Inactif</option>
                                </select>
                            </td>

                            <td class="flex gap-2 mt-1">
                                <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                <button name="update" class="bg-blue-500 hover:bg-blue-600 text-white px-3 py-1 rounded-md text-sm transition">Modifier</button>
                                <button name="delete" class="bg-red-500 hover:bg-red-600 text-white px-3 py-1 rounded-md text-sm transition">Supprimer</button>
                            </td>
                        </form>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <h2 class="text-2xl font-semibold mt-10 mb-4 flex items-center gap-2 text-indigo-500">➕ Ajouter un utilisateur</h2>

        <form method="POST" class="flex flex-wrap gap-3 bg-white/60 dark:bg-gray-800/40 p-5 rounded-xl shadow-lg">
            <input type="text" name="nom" placeholder="Nom" required class="flex-1 rounded-lg px-3 py-2 border dark:border-gray-600 dark:bg-gray-700">
            <input type="email" name="email" placeholder="Email" required class="flex-1 rounded-lg px-3 py-2 border dark:border-gray-600 dark:bg-gray-700">
            <input type="text" name="motdepasse" placeholder="Mot de passe" required class="flex-1 rounded-lg px-3 py-2 border dark:border-gray-600 dark:bg-gray-700">

            <!-- 🟣 Sélecteur de rôle -->
            <select name="role" class="rounded-lg px-3 py-2 border dark:border-gray-600 dark:bg-gray-700">
                <option value="apprenant">Apprenant</option>
                <option value="formateur">Formateur</option>
                <option value="admin">Admin</option>
            </select>

            <!-- 🟢 Sélecteur de statut -->
            <select name="statut" class="rounded-lg px-3 py-2 border dark:border-gray-600 dark:bg-gray-700">
                <option value="actif">Actif</option>
                <option value="inactif">Inactif</option>
            </select>

            <button name="add" class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg font-semibold">Ajouter</button>
        </form>
    </div>

    <!-- 🎬 Animation fade-out -->
    <style>
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-fadeIn { animation: fadeIn 0.4s ease-out; }
    </style>

    <script>
        // Disparaît après 3 secondes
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
