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

// Seuls admin et formateur peuvent voir le reporting
if (!in_array($role, ['admin', 'formateur'])) {
    header("Location: dashboard.php");
    exit;
}

/* =========================
   1. STATISTIQUES GLOBALES
   ========================= */

$totalUsers        = $conn->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalFormations   = $conn->query("SELECT COUNT(*) FROM formations")->fetchColumn();
$totalInscriptions = $conn->query("SELECT COUNT(*) FROM inscriptions")->fetchColumn();
$totalActives      = $conn->query("SELECT COUNT(*) FROM formations WHERE statut = 'active'")->fetchColumn();
$totalInactives    = $conn->query("SELECT COUNT(*) FROM formations WHERE statut = 'inactive'")->fetchColumn();

/* ===== Taux de complétion (inscriptions sur formations dont la date_fin est passée) ===== */
$sqlCompletion = "
    SELECT 
        SUM(CASE WHEN f.date_fin < NOW() THEN 1 ELSE 0 END) AS completed,
        COUNT(*) AS total
    FROM inscriptions i
    JOIN formations f ON f.id = i.formation_id
";
$completionRow  = $conn->query($sqlCompletion)->fetch(PDO::FETCH_ASSOC);
$completed      = (int)($completionRow['completed'] ?? 0);
$totalForRate   = (int)($completionRow['total'] ?? 0);
$completionRate = $totalForRate > 0 ? round(($completed / $totalForRate) * 100, 1) : 0.0;

/* =========================
   2. INSCRIPTIONS PAR MOIS
   ========================= */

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

/* =========================
   3. TOP 5 FORMATIONS
   ========================= */

$topFormations = $conn->query("
    SELECT 
        f.id,
        f.titre,
        COUNT(i.id) AS nb_inscrits
    FROM formations f
    LEFT JOIN inscriptions i ON i.formation_id = f.id
    GROUP BY f.id, f.titre
    ORDER BY nb_inscrits DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

$topLabels = [];
$topValues = [];
foreach ($topFormations as $row) {
    $topLabels[] = $row['titre'];
    $topValues[] = (int)$row['nb_inscrits'];
}

/* =========================
   4. RÉPARTITION DES RÔLES
   ========================= */

$rolesData = $conn->query("
    SELECT role, COUNT(*) AS total
    FROM users
    GROUP BY role
")->fetchAll(PDO::FETCH_ASSOC);

$rolesLabels = [];
$rolesValues = [];
foreach ($rolesData as $row) {
    $rolesLabels[] = ucfirst($row['role']);
    $rolesValues[] = (int)$row['total'];
}

/* =========================
   5. PARTICIPATION PAR FORMATION
   ========================= */

// nombre d’inscriptions par formation
$participationFormations = $conn->query("
    SELECT 
        f.id,
        f.titre,
        f.formateur,
        f.date_debut,
        f.date_fin,
        f.statut,
        COUNT(i.id) AS nb_inscrits
    FROM formations f
    LEFT JOIN inscriptions i ON i.formation_id = f.id
    GROUP BY f.id, f.titre, f.formateur, f.date_debut, f.date_fin, f.statut
    ORDER BY f.date_debut DESC
")->fetchAll(PDO::FETCH_ASSOC);

$totalInscriptionsGlobal = max($totalInscriptions, 1); // éviter division par 0

/* =========================
   6. TOP FORMATEURS
   ========================= */

$topFormateurs = $conn->query("
    SELECT 
        f.formateur,
        COUNT(DISTINCT f.id) AS nb_formations,
        COUNT(i.id) AS nb_inscrits
    FROM formations f
    LEFT JOIN inscriptions i ON i.formation_id = f.id
    WHERE f.formateur IS NOT NULL AND f.formateur <> ''
    GROUP BY f.formateur
    ORDER BY nb_inscrits DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

$topFormateursLabels = [];
$topFormateursValues = [];
foreach ($topFormateurs as $row) {
    $topFormateursLabels[] = $row['formateur'];
    $topFormateursValues[] = (int)$row['nb_inscrits'];
}

/* =========================
   7. BADGES & CERTIFICATIONS
   ========================= */

$totalBadges        = $conn->query("SELECT COUNT(*) FROM badges")->fetchColumn();
$totalBadgesAttrib  = $conn->query("SELECT COUNT(*) FROM user_badges")->fetchColumn();
$totalCertifications = $conn->query("SELECT COUNT(*) FROM certifications")->fetchColumn();
$avgBadgesParUser   = $totalUsers > 0 ? round($totalBadgesAttrib / $totalUsers, 2) : 0.0;

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Reporting & Analytics - Formation Interne</title>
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
                    <p class="text-xs font-medium text-slate-500 uppercase tracking-wide">Plateforme interne</p>
                    <h1 class="text-xl font-bold text-slate-900 -mt-1">Formation Interne</h1>
                </div>
            </div>

            <div class="flex items-center gap-4">
                <div class="hidden sm:flex flex-col items-end">
                    <span class="text-sm font-semibold"><?= htmlspecialchars($nom) ?></span>
                    <span class="text-xs text-slate-500"><?= htmlspecialchars($email) ?></span>
                </div>

                <a href="dashboard.php"
                   class="inline-flex items-center gap-2 bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 px-3 py-2 rounded-lg text-xs sm:text-sm font-semibold shadow-sm transition">
                    🏠 <span>Tableau de bord</span>
                </a>

                <span
                   class="hidden sm:inline-flex items-center gap-2 bg-slate-900 text-white px-4 py-2 rounded-lg text-xs sm:text-sm font-semibold shadow-sm">
                    📊 <span>Reporting</span>
                </span>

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

        <!-- Bandeau titre -->
        <section class="mb-8">
            <div class="bg-gradient-to-r from-indigo-500 via-sky-500 to-emerald-400 text-white rounded-3xl p-[1px] shadow-lg">
                <div class="bg-white/90 rounded-[22px] px-6 py-5 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold text-indigo-500 tracking-wide uppercase">Analyses</p>
                        <h2 class="text-2xl md:text-3xl font-bold text-slate-900 flex items-center gap-2 mt-1">
                            📊 Reporting & Analytics
                        </h2>
                        <p class="text-sm text-slate-500 mt-1">
                            Suivez l’activité de votre plateforme : participation, progression globale et compétences.
                        </p>
                    </div>
                    <div class="flex flex-col items-end text-right">
                        <span class="text-xs text-slate-400 uppercase tracking-wide">Vue générée le</span>
                        <span class="text-sm font-medium text-slate-700">
                            <?= date('d M Y') ?>
                        </span>
                    </div>
                </div>
            </div>
        </section>

        <!-- 1. KPIs -->
        <section class="mb-10">
            <h3 class="text-lg font-semibold text-slate-800 mb-4 flex items-center gap-2">
                Statistiques générales
            </h3>

            <div class="grid lg:grid-cols-4 sm:grid-cols-2 gap-5">
                <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5 relative overflow-hidden">
                    <div class="absolute -right-6 -top-6 h-16 w-16 rounded-full bg-sky-100"></div>
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide">Utilisateurs</p>
                    <p class="mt-3 text-3xl font-bold text-slate-900"><?= $totalUsers ?></p>
                    <p class="mt-1 text-xs text-slate-500">Tous rôles confondus</p>
                </div>

                <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5 relative overflow-hidden">
                    <div class="absolute -right-6 -top-6 h-16 w-16 rounded-full bg-indigo-100"></div>
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide">Formations</p>
                    <p class="mt-3 text-3xl font-bold text-slate-900"><?= $totalFormations ?></p>
                    <p class="mt-1 text-xs text-slate-500">Sessions créées</p>
                </div>

                <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5 relative overflow-hidden">
                    <div class="absolute -right-6 -top-6 h-16 w-16 rounded-full bg-violet-100"></div>
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide">Inscriptions</p>
                    <p class="mt-3 text-3xl font-bold text-slate-900"><?= $totalInscriptions ?></p>
                    <p class="mt-1 text-xs text-slate-500">Apprenants inscrits</p>
                </div>

                <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5 relative overflow-hidden">
                    <div class="absolute -right-6 -top-6 h-16 w-16 rounded-full bg-emerald-100"></div>
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide">Taux de complétion</p>
                    <p class="mt-3 text-3xl font-bold text-emerald-600"><?= $completionRate ?>%</p>
                    <p class="mt-1 text-xs text-slate-500">
                        <?= $completed ?> formations terminées sur <?= $totalForRate ?> inscriptions.
                    </p>
                </div>
            </div>
        </section>

        <!-- 2. Graphiques principaux -->
        <section class="grid lg:grid-cols-2 gap-6 mb-10">
            <!-- Donut formations -->
            <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6">
                <div class="flex items-center justify-between mb-4">
                    <h4 class="text-sm font-semibold text-slate-800">
                        Répartition des formations (actives / inactives)
                    </h4>
                </div>
                <canvas id="formationsChart" height="120"></canvas>
            </div>

            <!-- Courbe inscriptions -->
            <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6">
                <div class="flex items-center justify-between mb-4">
                    <h4 class="text-sm font-semibold text-slate-800">
                        Évolution des inscriptions par mois
                    </h4>
                </div>
                <canvas id="inscriptionsChart" height="120"></canvas>
            </div>
        </section>

        <!-- 3. Répartition des rôles + Top formateurs -->
        <section class="grid lg:grid-cols-2 gap-6 mb-10">
            <!-- Rôles utilisateur -->
            <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6">
                <h4 class="text-sm font-semibold text-slate-800 mb-4">
                    Répartition des rôles utilisateurs
                </h4>
                <canvas id="rolesChart" height="120"></canvas>
            </div>

            <!-- Top formateurs -->
            <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6">
                <h4 class="text-sm font-semibold text-slate-800 mb-4">
                    Top formateurs (par nombre d’inscrits)
                </h4>
                <canvas id="topFormateursChart" height="120"></canvas>
            </div>
        </section>

        <!-- 4. Top formations -->
        <section class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6 mb-10">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-sm font-semibold text-slate-800">
                    Top formations par nombre d'inscrits
                </h3>
            </div>

            <div class="grid md:grid-cols-2 gap-6">
                <div>
                    <canvas id="topFormationsChart" height="120"></canvas>
                </div>

                <div>
                    <table class="w-full text-left text-sm">
                        <thead>
                        <tr class="border-b border-slate-200 text-slate-500 text-xs uppercase tracking-wide">
                            <th class="py-2">Formation</th>
                            <th class="py-2 text-right">Inscriptions</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($topFormations as $f): ?>
                            <tr class="border-b border-slate-100 last:border-0">
                                <td class="py-2 pr-4">
                                    <?= htmlspecialchars($f['titre']) ?>
                                </td>
                                <td class="py-2 text-right font-semibold">
                                    <?= (int)$f['nb_inscrits'] ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- 5. Participation par formation -->
        <section class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6 mb-10">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-sm font-semibold text-slate-800">
                    Taux de participation par formation
                </h3>
                <!-- boutons d’export (à implémenter dans d’autres fichiers PHP si tu veux) -->
                <div class="flex gap-3">
                    <a href="export_inscriptions_csv.php"
                       class="px-3 py-1 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition">
                        Export CSV
                    </a>
                    <a href="#"
                       class="px-3 py-1 rounded-lg bg-white border border-slate-200 text-slate-700 text-xs font-semibold transition">
                        Export Excel
                    </a>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                    <tr class="border-b border-slate-200 text-slate-500 text-xs uppercase tracking-wide">
                        <th class="py-2 text-left">Formation</th>
                        <th class="py-2 text-left">Formateur</th>
                        <th class="py-2 text-left">Période</th>
                        <th class="py-2 text-center">Statut</th>
                        <th class="py-2 text-right">Inscriptions</th>
                        <th class="py-2 text-right">Part. globale</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($participationFormations as $f): 
                        $partGlobale = $totalInscriptionsGlobal > 0
                            ? round(($f['nb_inscrits'] / $totalInscriptionsGlobal) * 100, 1)
                            : 0;
                    ?>
                        <tr class="border-b border-slate-100 last:border-0">
                            <td class="py-2 pr-4">
                                <span class="font-medium text-slate-900">
                                    <?= htmlspecialchars($f['titre']) ?>
                                </span>
                            </td>
                            <td class="py-2 pr-4 text-slate-700">
                                <?= htmlspecialchars($f['formateur'] ?? '—') ?>
                            </td>
                            <td class="py-2 pr-4 text-xs text-slate-500">
                                <?= htmlspecialchars($f['date_debut']) ?> → <?= htmlspecialchars($f['date_fin']) ?>
                            </td>
                            <td class="py-2 text-center">
                                <?php if ($f['statut'] === 'active'): ?>
                                    <span class="inline-flex items-center px-2 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-medium">
                                        Active
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center px-2 py-1 rounded-full bg-slate-100 text-slate-600 text-xs font-medium">
                                        Inactive
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="py-2 text-right font-semibold text-slate-800">
                                <?= (int)$f['nb_inscrits'] ?>
                            </td>
                            <td class="py-2 text-right text-xs text-slate-600">
                                <?= $partGlobale ?> %
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- 6. Badges & compétences -->
        <section class="mb-4">
            <h3 class="text-lg font-semibold text-slate-800 mb-4 flex items-center gap-2">
                Suivi des compétences & reconnaissances
            </h3>

            <div class="grid md:grid-cols-4 sm:grid-cols-2 gap-5">
                <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5">
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide">Badges disponibles</p>
                    <p class="mt-3 text-3xl font-bold text-slate-900"><?= $totalBadges ?></p>
                    <p class="mt-1 text-xs text-slate-500">Types de badges dans le système</p>
                </div>
                <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5">
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide">Badges attribués</p>
                    <p class="mt-3 text-3xl font-bold text-slate-900"><?= $totalBadgesAttrib ?></p>
                    <p class="mt-1 text-xs text-slate-500">Badges déjà délivrés aux apprenants</p>
                </div>
                <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5">
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide">Badges / utilisateur</p>
                    <p class="mt-3 text-3xl font-bold text-slate-900"><?= $avgBadgesParUser ?></p>
                    <p class="mt-1 text-xs text-slate-500">Moyenne par utilisateur</p>
                </div>
                <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5">
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide">Certifications</p>
                    <p class="mt-3 text-3xl font-bold text-slate-900"><?= $totalCertifications ?></p>
                    <p class="mt-1 text-xs text-slate-500">Certifications internes délivrées</p>
                </div>
            </div>
        </section>
    </main>

    <footer class="text-center text-xs text-slate-500 py-6 mt-4">
        © <?= date('Y') ?> Formation Interne — Développé avec ❤️ en PHP & Tailwind
    </footer>

    <!-- 📈 Scripts Chart.js -->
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

        // Rôles utilisateurs
        new Chart(document.getElementById('rolesChart'), {
            type: 'doughnut',
            data: {
                labels: <?= json_encode($rolesLabels) ?>,
                datasets: [{
                    data: <?= json_encode($rolesValues) ?>,
                    backgroundColor: ['#4f46e5', '#0ea5e9', '#10b981', '#f97316'],
                    hoverOffset: 8
                }]
            },
            options: {
                plugins: { legend: { position: 'bottom' } }
            }
        });

        // Top formateurs
        new Chart(document.getElementById('topFormateursChart'), {
            type: 'bar',
            data: {
                labels: <?= json_encode($topFormateursLabels) ?>,
                datasets: [{
                    data: <?= json_encode($topFormateursValues) ?>,
                    borderColor: '#0f172a',
                    backgroundColor: '#0f172a99'
                }]
            },
            options: {
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } }
                }
            }
        });

        // Top formations
        new Chart(document.getElementById('topFormationsChart'), {
            type: 'bar',
            data: {
                labels: <?= json_encode($topLabels) ?>,
                datasets: [{
                    data: <?= json_encode($topValues) ?>,
                    borderColor: '#6366f1',
                    backgroundColor: '#6366f199'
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

</body>
</html>
