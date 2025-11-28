<?php
session_start();
require_once __DIR__ . '/../config/database.php';
$conn = getConnection();

$message = "";

// 🔒 Si l'utilisateur est déjà connecté
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

// 🧾 Traitement du formulaire
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nom = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $motdepasse = trim($_POST['motdepasse'] ?? '');
    $role = trim($_POST['role'] ?? '');

    // ✅ Validation des champs
    if (empty($nom) || empty($email) || empty($motdepasse) || empty($role)) {
        $message = "⚠️ Tous les champs sont obligatoires.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "❌ Adresse email invalide.";
    } elseif (!in_array($role, ['admin', 'formateur', 'apprenant'])) {
        $message = "⚠️ Rôle non valide.";
    } else {
        // 🔍 Vérifie si l'email existe déjà
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $message = "❌ Cette adresse email est déjà utilisée.";
        } else {
            // 🔐 Hachage du mot de passe
            $hash = password_hash($motdepasse, PASSWORD_BCRYPT);

            // 🧩 Insertion du nouvel utilisateur
            $stmt = $conn->prepare("INSERT INTO users (nom, email, motdepasse, role, statut) VALUES (?, ?, ?, ?, 'actif')");
            $stmt->execute([$nom, $email, $hash, $role]);

            $message = "✅ Inscription réussie ! Vous pouvez maintenant vous connecter.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Inscription - Formation Interne</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gradient-to-b from-indigo-500 to-purple-600 min-h-screen flex items-center justify-center">

  <div class="bg-white/90 rounded-2xl shadow-2xl p-8 w-[400px]">
    <h1 class="text-2xl font-bold text-center text-indigo-600 mb-6">📝 Créer un compte</h1>

    <?php if ($message): ?>
      <div class="mb-4 p-3 text-sm text-center rounded-lg 
        <?= str_contains($message, '✅') ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
        <?= htmlspecialchars($message) ?>
      </div>
    <?php endif; ?>

    <form method="POST" class="space-y-4">
      <div>
        <label class="block text-gray-700 font-medium mb-1">Nom complet</label>
        <input type="text" name="nom" class="w-full p-2 border border-gray-300 rounded-lg focus:ring focus:ring-indigo-200" required>
      </div>

      <div>
        <label class="block text-gray-700 font-medium mb-1">Adresse email</label>
        <input type="email" name="email" class="w-full p-2 border border-gray-300 rounded-lg focus:ring focus:ring-indigo-200" required>
      </div>

      <div>
        <label class="block text-gray-700 font-medium mb-1">Mot de passe</label>
        <input type="password" name="motdepasse" class="w-full p-2 border border-gray-300 rounded-lg focus:ring focus:ring-indigo-200" required>
      </div>

      <div>
        <label class="block text-gray-700 font-medium mb-1">Rôle</label>
        <select name="role" class="w-full p-2 border border-gray-300 rounded-lg focus:ring focus:ring-indigo-200" required>
          <option value="">-- Sélectionnez un rôle --</option>
          <option value="admin">👑 Administrateur</option>
          <option value="formateur">👨‍🏫 Formateur</option>
          <option value="apprenant">👨‍🎓 Apprenant</option>
        </select>
      </div>

      <button type="submit" class="w-full bg-indigo-500 hover:bg-indigo-600 text-white py-2 rounded-lg font-semibold transition">
        S'inscrire
      </button>
    </form>

    <p class="text-center text-gray-600 text-sm mt-4">
      Déjà un compte ?
      <a href="login.php" class="text-indigo-500 hover:underline font-medium">Se connecter</a>
    </p>
  </div>

</body>
</html>
