<?php
session_start();
require_once __DIR__ . '/../config/database.php';
$conn = getConnection();

// 🔒 Vérifie la connexion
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

// 🔍 Vérifie si l'utilisateur était inscrit
$check = $conn->prepare("SELECT COUNT(*) FROM inscriptions WHERE user_id = ? AND formation_id = ?");
$check->execute([$userId, $formationId]);
if ($check->fetchColumn() === 0) {
    header("Location: formations.php?msg=⚠️ Vous n'êtes pas inscrit à cette formation.");
    exit;
}

// 🔍 Récupère les infos de la formation
$stmt = $conn->prepare("SELECT * FROM formations WHERE id = ?");
$stmt->execute([$formationId]);
$formation = $stmt->fetch(PDO::FETCH_ASSOC);

// 🗑️ Supprime l’inscription
$stmt = $conn->prepare("DELETE FROM inscriptions WHERE user_id = ? AND formation_id = ?");
$stmt->execute([$userId, $formationId]);

// 🔔 Notifications
if (!empty($formation)) {
    $titre = htmlspecialchars($formation['titre']);
    $formateur = htmlspecialchars($formation['formateur'] ?? 'un formateur');

    // 🧑‍🎓 Notification pour l'apprenant
    $notifApprenant = $conn->prepare("
        INSERT INTO notifications (user_id, type, canal, contenu, statut)
        VALUES (?, 'desinscription', 'mail', ?, 'non_lu')
    ");
    $notifApprenant->execute([$userId, "❌ Vous vous êtes désinscrit de la formation « $titre » animée par $formateur."]);

    // 👨‍🏫 Notification pour le formateur
    if (!empty($formation['formateur_id'])) {
        $notifFormateur = $conn->prepare("
            INSERT INTO notifications (user_id, type, canal, contenu, statut)
            VALUES (?, 'desinscription_apprenant', 'plateforme', ?, 'non_lu')
        ");
        $messageFormateur = "⚠️ Un apprenant s'est désinscrit de votre formation « $titre ».";
        $notifFormateur->execute([$formation['formateur_id'], $messageFormateur]);
    }

    // 🧑‍💼 Notification pour l’administrateur
    $adminId = 1; // à adapter selon ton système
    $notifAdmin = $conn->prepare("
        INSERT INTO notifications (user_id, type, canal, contenu, statut)
        VALUES (?, 'suivi', 'plateforme', ?, 'non_lu')
    ");
    $messageAdmin = "ℹ️ Un utilisateur s'est désinscrit de la formation « $titre » animée par $formateur.";
    $notifAdmin->execute([$adminId, $messageAdmin]);
}

// ✅ Redirection finale
header("Location: formations.php?msg=❌ Désinscription réussie de la formation « " . urlencode($formation['titre']) . " » !");
exit;
?>
