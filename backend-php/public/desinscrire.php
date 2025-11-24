<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../api/create_notification.php';
require_once __DIR__ . '/../api/send_email.php';

$conn = getConnection();

// 🔒 Vérifie connexion
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$userId = (int)$_SESSION['user_id'];
$formationId = isset($_POST['formation_id']) ? (int)$_POST['formation_id'] : 0;

if ($formationId <= 0) {
    header("Location: formations.php?msg=" . urlencode("❌ Formation invalide."));
    exit;
}

// 🔍 Vérifie si inscrit
$check = $conn->prepare("SELECT COUNT(*) FROM inscriptions WHERE user_id=? AND formation_id=?");
$check->execute([$userId, $formationId]);

if ($check->fetchColumn() == 0) {
    header("Location: formations.php?msg=" . urlencode("⚠️ Vous n'êtes pas inscrit."));
    exit;
}

// 🔍 Infos formation
$st = $conn->prepare("SELECT * FROM formations WHERE id=?");
$st->execute([$formationId]);
$formation = $st->fetch(PDO::FETCH_ASSOC);

$titre = $formation['titre'];
$formateur = $formation['formateur'] ?? "un formateur";

// 🔍 Email utilisateur
$u = $conn->prepare("SELECT email FROM users WHERE id=?");
$u->execute([$userId]);
$emailUser = $u->fetchColumn();

// 🗑️ Désinscription
$stmt = $conn->prepare("DELETE FROM inscriptions WHERE user_id=? AND formation_id=?");
$stmt->execute([$userId, $formationId]);

// 🔔 Message
$msg = "Vous vous êtes désinscrit(e) de la formation « $titre » animée par $formateur.";

// 🔔 Notification apprenant
sendNotification($conn, $userId, "desinscription", $msg, "plateforme");

// 📧 Mail
if (!empty($emailUser)) {
    sendMailNotification($emailUser, "Désinscription confirmée", $msg);
}

// 🔔 Notification formateur
if (!empty($formation['formateur_id'])) {
    $msg2 = "⚠️ Un apprenant s'est désinscrit de votre formation « $titre ».";
    sendNotification($conn, $formation['formateur_id'], "desinscription_apprenant", $msg2);
}

// 🔔 Notification admin
sendNotification($conn, 1, "suivi", "ℹ️ Désinscription sur la formation « $titre ».", "plateforme");

// Redirect finale
header("Location: formations.php?msg=" . urlencode("❌ Désinscription réussie !"));
exit;
?>
