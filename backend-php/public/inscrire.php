<?php
session_start();
require_once __DIR__ . '/../config/database.php';
$conn = getConnection();

// 🔒 Vérifie que l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$userId = (int)$_SESSION['user_id'];
$formationId = isset($_POST['formation_id']) ? (int)$_POST['formation_id'] : 0;

// 🧩 Vérification basique
if ($formationId <= 0) {
    header("Location: formations.php?msg=❌ Formation invalide.");
    exit;
}

// 🔍 Vérifie que la formation existe et est active
$stmt = $conn->prepare("SELECT * FROM formations WHERE id = ? AND statut = 'active'");
$stmt->execute([$formationId]);
$formation = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$formation) {
    header("Location: formations.php?msg=⚠️ Cette formation n'est pas disponible ou est inactive.");
    exit;
}

// 🛑 Vérifie si l'utilisateur est déjà inscrit
$check = $conn->prepare("SELECT COUNT(*) FROM inscriptions WHERE user_id = ? AND formation_id = ?");
$check->execute([$userId, $formationId]);
if ($check->fetchColumn() > 0) {
    header("Location: formations.php?msg=ℹ️ Vous êtes déjà inscrit à cette formation !");
    exit;
}

// 📝 Enregistre l’inscription avec la date
$stmt = $conn->prepare("INSERT INTO inscriptions (user_id, formation_id, date_inscription) VALUES (?, ?, NOW())");
$stmt->execute([$userId, $formationId]);

// 🔔 Notifications
if (!empty($formation)) {
    $titre = htmlspecialchars($formation['titre']);
    $formateur = htmlspecialchars($formation['formateur'] ?? 'un formateur');

    // 🧑‍🎓 Notification pour l'apprenant
    $notifApprenant = $conn->prepare("
        INSERT INTO notifications (user_id, type, canal, contenu, statut)
        VALUES (?, 'inscription', 'mail', ?, 'non_lu')
    ");
    $notifApprenant->execute([$userId, "✅ Vous êtes inscrit à la formation « $titre » animée par $formateur."]);

    // 👨‍🏫 Notification pour le formateur (si formateur existe)
    if (!empty($formation['formateur_id'])) {
        $notifFormateur = $conn->prepare("
            INSERT INTO notifications (user_id, type, canal, contenu, statut)
            VALUES (?, 'nouvelle_inscription', 'plateforme', ?, 'non_lu')
        ");
        $messageFormateur = "📥 Un nouvel apprenant s'est inscrit à votre formation « $titre ».";
        $notifFormateur->execute([$formation['formateur_id'], $messageFormateur]);
    }

    // 🧑‍💼 Notification pour l’administrateur (ID fixe ou récupéré)
    $adminId = 1; // à adapter selon ton système d’authentification admin
    $notifAdmin = $conn->prepare("
        INSERT INTO notifications (user_id, type, canal, contenu, statut)
        VALUES (?, 'suivi', 'plateforme', ?, 'non_lu')
    ");
    $messageAdmin = "👀 Nouvel inscrit à la formation « $titre » animée par $formateur.";
    $notifAdmin->execute([$adminId, $messageAdmin]);
}

// ✅ Redirection finale
header("Location: formations.php?msg=✅ Inscription réussie à la formation « " . urlencode($formation['titre']) . " » !");
exit;
?>
