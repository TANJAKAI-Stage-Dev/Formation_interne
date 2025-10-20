<?php session_start(); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Bienvenue sur la plateforme de formation</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gradient-to-b from-indigo-500 to-purple-600 min-h-screen flex items-center justify-center text-white">

  <div class="bg-white/10 backdrop-blur-md p-10 rounded-2xl shadow-2xl text-center w-[400px]">
    <h1 class="text-3xl font-bold mb-6">🎓 Formation Interne</h1>
    <p class="text-gray-200 mb-8">
      Bienvenue sur la plateforme de formation interne.<br>
      Connectez-vous ou créez un compte pour continuer.
    </p>

    <div class="flex flex-col gap-4">
      <a href="login.php" class="bg-blue-500 hover:bg-blue-600 px-6 py-3 rounded-lg font-semibold text-white transition">
        🔐 Se connecter
      </a>
      <a href="register.php" class="bg-green-500 hover:bg-green-600 px-6 py-3 rounded-lg font-semibold text-white transition">
        📝 S'inscrire
      </a>
    </div>
  </div>

</body>
</html>
