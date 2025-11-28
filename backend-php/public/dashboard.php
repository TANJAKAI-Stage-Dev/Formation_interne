<?php
session_start();
require_once __DIR__ . '/../config/database.php';
$conn = getConnection();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$nom   = $_SESSION['nom'];
$email = $_SESSION['email'];
$role  = $_SESSION['role'];

// --- Stats globales ---
$totalUsers        = $conn->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalFormations   = $conn->query("SELECT COUNT(*) FROM formations")->fetchColumn();
$totalInscriptions = $conn->query("SELECT COUNT(*) FROM inscriptions")->fetchColumn();
$totalActives      = $conn->query("SELECT COUNT(*) FROM formations WHERE statut='active'")->fetchColumn();
$totalInactives    = $conn->query("SELECT COUNT(*) FROM formations WHERE statut='inactive'")->fetchColumn();

// --- Stats mensuelles des inscriptions ---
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body class="bg-gradient-to-br from-slate-50 via-sky-50 to-indigo-50 text-slate-900 min-h-screen">

    <!-- 🔝 Navbar -->
    <nav class="bg-white/80 backdrop-blur-md border-b border-slate-200 shadow-sm sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 py-3 flex justify-between items-center">
            <div class="flex items-center gap-3">
                <div class="h-9 w-9 rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-500 flex items-center justify-center text-white text-xl shadow-md">
                    🎓
                </div>
                <div>
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-wide">Plateforme interne</p>
                    <h1 class="text-xl font-bold text-slate-900 -mt-1">Formation Interne</h1>
                </div>
            </div>

            <div class="flex items-center gap-4">
                <div class="hidden sm:flex flex-col items-end">
                    <span class="text-sm font-semibold"><?= htmlspecialchars($nom) ?></span>
                    <span class="text-xs text-slate-500"><?= htmlspecialchars($email) ?></span>
                </div>

                <?php if (in_array($role, ['admin', 'formateur'])): ?>
                    <a href="reporting.php"
                       class="inline-flex items-center gap-2 bg-slate-900 hover:bg-slate-800 text-white px-4 py-2 rounded-lg text-xs sm:text-sm font-semibold shadow-sm transition">
                        <span class="text-base">📊</span> <span>Reporting</span>
                    </a>
                <?php endif; ?>

                <a href="notifications.php"
                   class="hidden sm:inline-flex items-center gap-2 bg-amber-400 hover:bg-amber-500 text-slate-900 px-3 py-2 rounded-lg text-xs sm:text-sm font-semibold shadow-sm transition">
                    🔔 <span>Notifications</span>
                </a>

                <a href="profile.php"
                   class="hidden sm:inline-flex items-center gap-2 bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 px-3 py-2 rounded-lg text-xs sm:text-sm font-semibold shadow-sm transition">
                    🙍‍♂️ <span>Profil</span>
                </a>

                <form action="logout.php" method="POST">
                    <button
                        class="inline-flex items-center gap-1 bg-rose-500 hover:bg-rose-600 text-white px-3 py-2 rounded-lg text-xs sm:text-sm font-semibold shadow-sm transition">
                        ⏻ <span>Quitter</span>
                    </button>
                </form>
            </div>
        </div>
    </nav>

    <!-- 🧭 Contenu principal -->
    <main class="max-w-7xl mx-auto px-4 py-10">

        <!-- Bandeau de bienvenue -->
        <section class="mb-8">
            <div class="bg-gradient-to-r from-indigo-500 via-sky-500 to-emerald-400 text-white rounded-3xl p-[1px] shadow-lg">
                <div class="bg-white/90 rounded-[22px] px-6 py-5 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold text-indigo-500 tracking-wide uppercase">Tableau de bord</p>
                        <h2 class="text-2xl md:text-3xl font-bold text-slate-900 flex items-center gap-2 mt-1">
                            📊 Vue d’ensemble
                        </h2>
                        <p class="text-sm text-slate-500 mt-1">
                            Bienvenue <strong><?= htmlspecialchars($nom) ?></strong> —
                            rôle : <span class="font-semibold"><?= htmlspecialchars($role) ?></span>.
                        </p>
                    </div>
                    <div class="flex gap-3">
                        <div class="hidden sm:flex flex-col justify-center text-right">
                            <span class="text-xs text-slate-400 uppercase tracking-wide">Aujourd’hui</span>
                            <span class="text-sm font-medium text-slate-700">
                                <?= date('d M Y') ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ✅ Statistiques générales -->
        <?php if (in_array($role, ['admin', 'formateur'])): ?>
        <section class="mb-10">
            <h3 class="text-lg font-semibold text-slate-800 mb-4 flex items-center gap-2">
                Statistiques générales
            </h3>

            <div class="grid lg:grid-cols-4 sm:grid-cols-2 gap-5">
                <!-- Utilisateurs -->
                <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5 relative overflow-hidden">
                    <div class="absolute -right-6 -top-6 h-16 w-16 rounded-full bg-sky-100"></div>
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide">Utilisateurs</p>
                    <p class="mt-3 text-3xl font-bold text-slate-900"><?= $totalUsers ?></p>
                    <p class="mt-1 text-xs text-slate-500">Tous rôles confondus</p>
                </div>

                <!-- Formations -->
                <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5 relative overflow-hidden">
                    <div class="absolute -right-6 -top-6 h-16 w-16 rounded-full bg-indigo-100"></div>
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide">Formations</p>
                    <p class="mt-3 text-3xl font-bold text-slate-900"><?= $totalFormations ?></p>
                    <p class="mt-1 text-xs text-slate-500">Sessions créées</p>
                </div>

                <!-- Inscriptions -->
                <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5 relative overflow-hidden">
                    <div class="absolute -right-6 -top-6 h-16 w-16 rounded-full bg-violet-100"></div>
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide">Inscriptions</p>
                    <p class="mt-3 text-3xl font-bold text-slate-900"><?= $totalInscriptions ?></p>
                    <p class="mt-1 text-xs text-slate-500">Apprenants inscrits</p>
                </div>

                <!-- Actives -->
                <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5 relative overflow-hidden">
                    <div class="absolute -right-6 -top-6 h-16 w-16 rounded-full bg-emerald-100"></div>
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide">Formations actives</p>
                    <p class="mt-3 text-3xl font-bold text-emerald-600"><?= $totalActives ?></p>
                    <p class="mt-1 text-xs text-slate-500">Inactives : <?= $totalInactives ?></p>
                </div>
            </div>
        </section>

        <!-- 📈 Graphiques -->
        <section class="grid lg:grid-cols-2 gap-6 mb-12">
            <!-- Donut -->
            <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6">
                <div class="flex items-center justify-between mb-4">
                    <h4 class="text-sm font-semibold text-slate-800">
                        Répartition des formations
                    </h4>
                </div>
                <canvas id="formationsChart" height="120"></canvas>
            </div>

            <!-- Ligne -->
            <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6">
                <div class="flex items-center justify-between mb-4">
                    <h4 class="text-sm font-semibold text-slate-800">
                        Évolution des inscriptions
                    </h4>
                </div>
                <canvas id="inscriptionsChart" height="120"></canvas>
            </div>
        </section>
        <?php endif; ?>

        <!-- 🔽 Cartes de navigation -->
        <section class="mb-4">
            <h3 class="text-lg font-semibold text-slate-800 mb-4 flex items-center gap-2">
                Actions rapides
            </h3>

            <div class="flex flex-wrap gap-6">

                <?php if ($role === 'admin'): ?>
                    <!-- Utilisateurs -->
                    <div class="w-full sm:w-64 bg-white rounded-2xl border border-slate-100 shadow-sm p-6 flex flex-col justify-between">
                        <div>
                            <h3 class="text-base font-semibold text-slate-900 mb-2">👥 Gestion des utilisateurs</h3>
                            <p class="text-xs text-slate-500 mb-4">
                                Créez, modifiez et désactivez les comptes de vos collaborateurs.
                            </p>
                        </div>
                        <a href="users.php"
                           class="inline-flex justify-center items-center px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold transition">
                            Ouvrir
                        </a>
                    </div>

                    <!-- Formations -->
                    <div class="w-full sm:w-64 bg-white rounded-2xl border border-slate-100 shadow-sm p-6 flex flex-col justify-between">
                        <div>
                            <h3 class="text-base font-semibold text-slate-900 mb-2">📚 Gestion des formations</h3>
                            <p class="text-xs text-slate-500 mb-4">
                                Créez et planifiez les sessions de formation interne.
                            </p>
                        </div>
                        <a href="formations.php"
                           class="inline-flex justify-center items-center px-4 py-2 rounded-lg bg-emerald-500 hover:bg-emerald-600 text-white text-sm font-semibold transition">
                            Gérer les formations
                        </a>
                    </div>

                    <!-- Inscriptions -->
                    <div class="w-full sm:w-64 bg-white rounded-2xl border border-slate-100 shadow-sm p-6 flex flex-col justify-between">
                        <div>
                            <h3 class="text-base font-semibold text-slate-900 mb-2">🧾 Inscriptions</h3>
                            <p class="text-xs text-slate-500 mb-4">
                                Consultez les apprenants inscrits sur chaque session.
                            </p>
                        </div>
                        <a href="mes_inscrits.php"
                           class="inline-flex justify-center items-center px-4 py-2 rounded-lg bg-sky-500 hover:bg-sky-600 text-white text-sm font-semibold transition">
                            Voir les inscrits
                        </a>
                    </div>

                    <!-- Reporting -->
                    <div class="w-full sm:w-64 bg-white rounded-2xl border border-slate-100 shadow-sm p-6 flex flex-col justify-between">
                        <div>
                            <h3 class="text-base font-semibold text-slate-900 mb-2">📊 Reporting avancé</h3>
                            <p class="text-xs text-slate-500 mb-4">
                                Accédez aux indicateurs détaillés et exportez les données.
                            </p>
                        </div>
                        <a href="reporting.php"
                           class="inline-flex justify-center items-center px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold transition">
                            Ouvrir le reporting
                        </a>
                    </div>

                <?php elseif ($role === 'formateur'): ?>
                    <div class="w-full sm:w-72 bg-white rounded-2xl border border-slate-100 shadow-sm p-6 flex flex-col justify-between">
                        <div>
                            <h3 class="text-base font-semibold text-slate-900 mb-2">📚 Mes formations</h3>
                            <p class="text-xs text-slate-500 mb-4">
                                Créez et suivez les formations dont vous êtes responsable.
                            </p>
                        </div>
                        <div class="flex flex-col gap-2">
                            <a href="formations.php"
                               class="inline-flex justify-center items-center px-4 py-2 rounded-lg bg-emerald-500 hover:bg-emerald-600 text-white text-sm font-semibold transition">
                                Gérer mes formations
                            </a>
                            <a href="mes_inscrits.php"
                               class="inline-flex justify-center items-center px-4 py-2 rounded-lg bg-sky-500 hover:bg-sky-600 text-white text-sm font-semibold transition">
                                Voir mes inscrits
                            </a>
                        </div>
                    </div>

                <?php elseif ($role === 'apprenant'): ?>
                    <div class="w-full sm:w-72 bg-white rounded-2xl border border-slate-100 shadow-sm p-6 flex flex-col justify-between">
                        <div>
                            <h3 class="text-base font-semibold text-slate-900 mb-2">📚 Formations disponibles</h3>
                            <p class="text-xs text-slate-500 mb-4">
                                Parcourez le catalogue et inscrivez-vous aux sessions ouvertes.
                            </p>
                        </div>
                        <div class="flex flex-col gap-2">
                            <a href="formations.php"
                               class="inline-flex justify-center items-center px-4 py-2 rounded-lg bg-indigo-500 hover:bg-indigo-600 text-white text-sm font-semibold transition">
                                Voir les formations
                            </a>
                            <a href="mes_formations.php"
                               class="inline-flex justify-center items-center px-4 py-2 rounded-lg bg-sky-500 hover:bg-sky-600 text-white text-sm font-semibold transition">
                                Mes formations
                            </a>
                        </div>
                    </div>
                <?php endif; ?>

            </div>
        </section>
    </main>

    <footer class="text-center text-xs text-slate-500 py-6 mt-4">
        © <?= date('Y') ?> Formation Interne — Développé avec ❤️ en PHP & Tailwind
    </footer>

    <?php if (in_array($role, ['admin', 'formateur'])): ?>
    <script>
        // Donut formations actives / inactives
        new Chart(document.getElementById('formationsChart'), {
            type: 'doughnut',
            data: {
                labels: ['Actives', 'Inactives'],
                datasets: [{
                    data: [<?= $totalActives ?>, <?= $totalInactives ?>],
                    backgroundColor: ['#10b981', '#f97316'],
                    hoverOffset: 8
                }]
            },
            options: {
                plugins: { legend: { position: 'bottom' } }
            }
        });

        // Courbe des inscriptions par mois
        new Chart(document.getElementById('inscriptionsChart'), {
            type: 'line',
            data: {
                labels: <?= json_encode($labels) ?>,
                datasets: [{
                    label: 'Inscriptions par mois',
                    data: <?= json_encode($values) ?>,
                    borderColor: '#4f46e5',
                    backgroundColor: '#4f46e533',
                    fill: true,
                    tension: 0.35,
                    pointRadius: 4
                }]
            },
            options: {
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } }
                }
            }
        });

    </script>
    <?php endif; ?>

</body>
</html>
