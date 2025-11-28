<?php
session_start();
require_once '../includes/db.php'; // ton fichier db

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = trim($_POST['motdepasse']); // <-- correction ici

    // Vérifie l'utilisateur
    $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && $password === $user['motdepasse']) { 
        // ✅ Identifiants valides
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['nom'] = $user['nom'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];

        header('Location: dashboard.php');
        exit;
    } else {
        $message = "Email ou mot de passe incorrect."; // <-- correction ici
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Connexion | Plateforme interne</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen flex items-center justify-center bg-gradient-to-br from-blue-600 via-indigo-500 to-purple-600">

  <div class="bg-white/90 backdrop-blur-lg p-10 rounded-3xl shadow-2xl w-96 text-center">
    <h1 class="text-3xl font-extrabold text-indigo-700 mb-4">🔐 Connexion</h1>
    <p class="text-gray-600 mb-6">Connectez-vous à votre espace de formation</p>

    <?php if (!empty($message)): ?>
      <div class="bg-red-100 text-red-700 px-4 py-2 rounded mb-4"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <form method="POST" class="space-y-5 text-left">
      <div>
        <label class="block text-sm font-medium text-gray-700">Adresse email</label>
        <input type="email" name="email" required
          class="w-full mt-1 border border-gray-300 rounded-lg p-3 focus:outline-none focus:ring-2 focus:ring-indigo-500"
          placeholder="ex: andrialori47@gmail.com">
      </div>

      <div>
        <label class="block text-sm font-medium text-gray-700">Mot de passe</label>
        <input type="password" name="motdepasse" required
          class="w-full mt-1 border border-gray-300 rounded-lg p-3 focus:outline-none focus:ring-2 focus:ring-indigo-500"
          placeholder="••••••••">
      </div>

      <button type="submit"
        class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-3 rounded-lg shadow-lg transition duration-300">
        Se connecter
      </button>
    </form>

    <p class="mt-6 text-sm text-gray-500">
      © 2025 Formation Interne — Tous droits réservés
    </p>
  </div>
</body>
</html>
