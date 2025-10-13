<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';
$conn = getConnection();
$user = $_SESSION['user'];
$message = "";

// ✅ Mise à jour du profil
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom']);
    $email = trim($_POST['email']);
    $motdepasse = trim($_POST['motdepasse']);

    if ($motdepasse === '') {
        $stmt = $conn->prepare("UPDATE users SET nom=?, email=? WHERE id=?");
        $stmt->execute([$nom, $email, $user['id']]);
    } else {
        $stmt = $conn->prepare("UPDATE users SET nom=?, email=?, motdepasse=? WHERE id=?");
        $stmt->execute([$nom, $email, $motdepasse, $user['id']]);
    }

    $_SESSION['user']['nom'] = $nom;
    $_SESSION['user']['email'] = $email;
    $message = "✅ Profil mis à jour avec succès !";
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mon profil - Formation Interne</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-gradient-to-br from-indigo-600 via-blue-500 to-purple-600 flex items-center justify-center text-gray-800">

    <div class="bg-white/90 backdrop-blur-md shadow-2xl rounded-3xl p-10 w-full max-w-md text-center animate-fadeIn">
        <h1 class="text-3xl font-bold text-indigo-600 mb-6">👤 Mon profil</h1>

        <?php if ($message): ?>
            <div class="bg-green-100 text-green-700 px-4 py-2 rounded mb-4"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <form method="POST" class="text-left space-y-5">
            <div>
                <label class="block font-semibold text-gray-700">Nom complet</label>
                <input type="text" name="nom" value="<?= htmlspecialchars($user['nom']) ?>" required
                    class="w-full border border-gray-300 rounded-lg p-3 mt-1 focus:ring-2 focus:ring-indigo-500">
            </div>

            <div>
                <label class="block font-semibold text-gray-700">Adresse email</label>
                <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required
                    class="w-full border border-gray-300 rounded-lg p-3 mt-1 focus:ring-2 focus:ring-indigo-500">
            </div>

            <div>
                <label class="block font-semibold text-gray-700">Mot de passe</label>
                <input type="password" name="motdepasse"
                    placeholder="Laissez vide pour ne pas changer"
                    class="w-full border border-gray-300 rounded-lg p-3 mt-1 focus:ring-2 focus:ring-indigo-500">
            </div>

            <button type="submit"
                class="w-full bg-indigo-600 hover:bg-indigo-700 text-white py-3 rounded-lg font-semibold transition">
                💾 Enregistrer les modifications
            </button>
        </form>

        <div class="mt-8 space-x-3">
            <a href="dashboard.php" class="text-indigo-600 hover:underline">⬅ Retour au tableau de bord</a>
            <a href="logout.php" class="text-red-500 hover:underline">Déconnexion</a>
        </div>

        <p class="mt-8 text-sm text-gray-500">© <?= date('Y') ?> Formation Interne</p>
    </div>
</body>
</html>
