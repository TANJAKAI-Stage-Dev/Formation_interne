<?php
session_start();
require_once __DIR__ . '/../config/database.php';
$conn = getConnection();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$nom = $_SESSION['nom'];
$email = $_SESSION['email'];
$role = $_SESSION['role'];

// --- 📊 Statistiques globales ---
$totalUsers = $conn->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalFormations = $conn->query("SELECT COUNT(*) FROM formations")->fetchColumn();
$totalInscriptions = $conn->query("SELECT COUNT(*) FROM inscriptions")->fetchColumn();
$totalActives = $conn->query("SELECT COUNT(*) FROM formations WHERE statut='active'")->fetchColumn();
$totalInactives = $conn->query("SELECT COUNT(*) FROM formations WHERE statut='inactive'")->fetchColumn();

// --- 📅 Statistiques mensuelles des inscriptions ---
$inscriptionsMensuelles = $conn->query("
    SELECT DATE_FORMAT(date_inscription, '%Y-%m') AS mois, COUNT(*) AS total
    FROM inscriptions
    GROUP BY mois
    ORDER BY mois ASC
")->fetchAll(PDO::FETCH_ASSOC);

$labels = [];
$values = [];
foreach ($inscriptionsMensuelles as $row) {
    $labels[] = date('M Y', strtotime($row['mois'] . '-01'));
    $values[] = (int)$row['total'];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Tableau de bord - Formation Interne</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body class="bg-gradient-to-b from-gray-50 to-gray-100 dark:from-gray-900 dark:to-gray-950 
             text-gray-800 dark:text-gray-100 min-h-screen transition-colors duration-500">

    <!-- 🔝 Navbar -->
    <nav class="bg-white/80 dark:bg-gray-800/80 backdrop-blur-md shadow-md sticky top-0 z-50 transition-all duration-500">
        <div class="max-w-7xl mx-auto px-4 py-3 flex justify-between items-center">
            <h1 class="text-2xl font-bold text-indigo-600 dark:text-indigo-400">🎓 Formation Interne</h1>

            <div class="flex items-center gap-6">
                <button id="theme-toggle"
                    class="p-2 text-xl rounded-lg hover:bg-gray-200 dark:hover:bg-gray-700 transition"
                    title="Changer de thème">🌙</button>

                <div class="flex items-center gap-3">
                    <div class="text-right">
                        <p class="text-sm font-semibold"><?= htmlspecialchars($nom) ?></p>
                        <p class="text-xs text-gray-500"><?= htmlspecialchars($email) ?></p>
                    </div>
                    <a href="notifications.php"
                        class="relative bg-yellow-400 hover:bg-yellow-500 text-white px-3 py-1 rounded-lg text-sm transition">
                        🔔 Notifications
                    </a>
                    <a href="profile.php"
                       class="bg-indigo-500 hover:bg-indigo-600 text-white px-3 py-1 rounded-lg text-sm transition">
                        Profil
                    </a>
                    <form action="logout.php" method="POST">
                        <button class="bg-red-500 hover:bg-red-600 text-white px-3 py-1 rounded-lg text-sm transition">
                            Déconnexion
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </nav>

    <!-- 🧭 Contenu principal -->
    <main class="container mx-auto px-6 py-12 text-center bg-white/70 dark:bg-gray-800/40 
                 rounded-2xl shadow-xl backdrop-blur-md transition-all duration-500 mt-12">

        <h2 class="text-3xl font-bold mb-8 text-indigo-600 dark:text-indigo-400 flex justify-center items-center gap-2">
            📊 Tableau de bord
        </h2>
        <p class="mb-12 text-gray-600 dark:text-gray-300">
            Bienvenue <strong><?= htmlspecialchars($nom) ?></strong> ! (Rôle : <strong><?= htmlspecialchars($role) ?></strong>)
        </p>

        <!-- ✅ Section Analytique -->
        <?php if (in_array($role, ['admin', 'formateur'])): ?>
        <section class="mb-16">
            <h3 class="text-2xl font-semibold text-indigo-500 mb-6">📈 Statistiques générales</h3>

            <div class="grid md:grid-cols-4 sm:grid-cols-2 gap-6 mb-10">
                <div class="bg-indigo-100 dark:bg-indigo-900/40 p-6 rounded-xl shadow-lg">
                    <h3 class="text-lg font-semibold text-indigo-700 dark:text-indigo-300">👥 Utilisateurs</h3>
                    <p class="text-3xl font-bold mt-2"><?= $totalUsers ?></p>
                </div>
                <div class="bg-green-100 dark:bg-green-900/40 p-6 rounded-xl shadow-lg">
                    <h3 class="text-lg font-semibold text-green-700 dark:text-green-300">🎓 Formations</h3>
                    <p class="text-3xl font-bold mt-2"><?= $totalFormations ?></p>
                </div>
                <div class="bg-blue-100 dark:bg-blue-900/40 p-6 rounded-xl shadow-lg">
                    <h3 class="text-lg font-semibold text-blue-700 dark:text-blue-300">🧾 Inscriptions</h3>
                    <p class="text-3xl font-bold mt-2"><?= $totalInscriptions ?></p>
                </div>
                <div class="bg-yellow-100 dark:bg-yellow-900/40 p-6 rounded-xl shadow-lg">
                    <h3 class="text-lg font-semibold text-yellow-700 dark:text-yellow-300">⚙️ Actives / Inactives</h3>
                    <p class="text-3xl font-bold mt-2"><?= $totalActives ?></p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Inactives : <?= $totalInactives ?></p>
                </div>
            </div>

            <div class="grid md:grid-cols-2 gap-8">
                <!-- 🟢 Donut -->
                <div class="bg-white/80 dark:bg-gray-800/60 p-8 rounded-2xl shadow-lg">
                    <h4 class="text-xl font-semibold mb-4 text-indigo-600 dark:text-indigo-300">Répartition des formations</h4>
                    <canvas id="formationsChart" height="100"></canvas>
                </div>

                <!-- 🔵 Ligne d’évolution -->
                <div class="bg-white/80 dark:bg-gray-800/60 p-8 rounded-2xl shadow-lg">
                    <h4 class="text-xl font-semibold mb-4 text-indigo-600 dark:text-indigo-300">Évolution des inscriptions</h4>
                    <canvas id="inscriptionsChart" height="100"></canvas>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <!-- 🔽 Section d’origine (inchangée) -->
        <div class="flex flex-wrap justify-center gap-8">
            <?php if ($role === 'admin'): ?>
                <div class="bg-white/80 dark:bg-gray-800/70 backdrop-blur-md rounded-2xl shadow-xl p-8 w-72 
                            hover:-translate-y-2 transition-all duration-300 hover:shadow-indigo-500/20">
                    <h3 class="text-xl font-semibold text-indigo-600 dark:text-indigo-400 mb-3">👥 Utilisateurs</h3>
                    <p class="text-sm text-gray-600 dark:text-gray-300 mb-6">
                        Ajoutez, modifiez et supprimez les comptes utilisateurs.
                    </p>
                    <a href="users.php" class="inline-block bg-indigo-600 hover:bg-indigo-700 text-white px-5 py-2 rounded-lg font-medium transition">Gérer</a>
                </div>

                <div class="bg-white/80 dark:bg-gray-800/70 backdrop-blur-md rounded-2xl shadow-xl p-8 w-72 
                            hover:-translate-y-2 transition-all duration-300 hover:shadow-green-500/20">
                    <h3 class="text-xl font-semibold text-indigo-600 dark:text-indigo-400 mb-3">📚 Formations</h3>
                    <p class="text-sm text-gray-600 dark:text-gray-300 mb-6">
                        Créez, planifiez et suivez vos sessions de formation.
                    </p>
                    <a href="formations.php" class="inline-block bg-green-500 hover:bg-green-600 text-white px-5 py-2 rounded-lg font-medium transition">Gérer</a>
                </div>

                <div class="bg-white/80 dark:bg-gray-800/70 backdrop-blur-md rounded-2xl shadow-xl p-8 w-72 
                            hover:-translate-y-2 transition-all duration-300 hover:shadow-blue-500/20">
                    <h3 class="text-xl font-semibold text-indigo-600 dark:text-indigo-400 mb-3">👥 Inscriptions</h3>
                    <p class="text-sm text-gray-600 dark:text-gray-300 mb-6">
                        Consultez les apprenants inscrits à chaque formation.
                    </p>
                    <a href="mes_inscrits.php" class="inline-block bg-blue-600 hover:bg-blue-700 text-white px-5 py-2 rounded-lg font-medium transition">Voir les inscrits</a>
                </div>

            <?php elseif ($role === 'formateur'): ?>
                <div class="bg-white/80 dark:bg-gray-800/70 backdrop-blur-md rounded-2xl shadow-xl p-8 w-72 
                            hover:-translate-y-2 transition-all duration-300 hover:shadow-green-500/20">
                    <h3 class="text-xl font-semibold text-indigo-600 dark:text-indigo-400 mb-3">📚 Formations</h3>
                    <p class="text-sm text-gray-600 dark:text-gray-300 mb-6">Créez et suivez vos formations.</p>
                    <a href="formations.php" class="inline-block bg-green-500 hover:bg-green-600 text-white px-5 py-2 rounded-lg font-medium transition">📚 Gérer mes formations</a>
                    <a href="mes_inscrits.php" class="inline-block bg-blue-500 hover:bg-blue-600 text-white px-5 py-2 rounded-lg font-medium transition mt-3">👥 Voir mes inscrits</a>
                </div>

            <?php elseif ($role === 'apprenant'): ?>
                <div class="bg-white/80 dark:bg-gray-800/70 backdrop-blur-md rounded-2xl shadow-xl p-8 w-72 
                            hover:-translate-y-2 transition-all duration-300 hover:shadow-purple-500/20">
                    <h3 class="text-xl font-semibold text-indigo-600 dark:text-indigo-400 mb-3">📚 Formations disponibles</h3>
                    <p class="text-sm text-gray-600 dark:text-gray-300 mb-6">Consultez les formations et inscrivez-vous.</p>
                    <a href="formations.php" class="inline-block bg-purple-600 hover:bg-purple-700 text-white px-5 py-2 rounded-lg font-medium transition">Voir les formations</a>
                    <a href="mes_formations.php" class="inline-block bg-blue-500 hover:bg-blue-600 text-white px-5 py-2 rounded-lg font-medium transition mt-3">Mes formations</a>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- ⚙️ Footer -->
    <footer class="text-center text-sm text-gray-500 dark:text-gray-400 py-6 border-t border-gray-200 dark:border-gray-700 mt-10">
        © <?= date('Y') ?> Formation Interne — Développé avec ❤️ en PHP & Tailwind
    </footer>

    <!-- 🌗 Script JS -->
    <script>
        const toggleBtn = document.getElementById('theme-toggle');
        toggleBtn.addEventListener('click', () => {
            const html = document.documentElement;
            html.classList.toggle('dark');
            if (html.classList.contains('dark')) {
                localStorage.setItem('theme', 'dark');
                toggleBtn.textContent = '☀️';
            } else {
                localStorage.setItem('theme', 'light');
                toggleBtn.textContent = '🌙';
            }
        });
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.classList.add('dark');
            toggleBtn.textContent = '☀️';
        }

        <?php if (in_array($role, ['admin', 'formateur'])): ?>
        // 🟢 Donut
        new Chart(document.getElementById('formationsChart'), {
            type: 'doughnut',
            data: {
                labels: ['Actives', 'Inactives'],
                datasets: [{
                    data: [<?= $totalActives ?>, <?= $totalInactives ?>],
                    backgroundColor: ['#34d399', '#f87171'],
                    hoverOffset: 10
                }]
            },
            options: { plugins: { legend: { position: 'bottom' } } }
        });

        // 🔵 Ligne
        new Chart(document.getElementById('inscriptionsChart'), {
            type: 'line',
            data: {
                labels: <?= json_encode($labels) ?>,
                datasets: [{
                    label: 'Inscriptions par mois',
                    data: <?= json_encode($values) ?>,
                    borderColor: '#6366f1',
                    backgroundColor: '#6366f133',
                    fill: true,
                    tension: 0.3,
                    pointRadius: 5
                }]
            },
            options: {
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } }
                }
            }
        });
        <?php endif; ?>
    </script>

</body>
</html>
