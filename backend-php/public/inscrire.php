<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../api/create_notification.php';
require_once __DIR__ . '/../api/send_email.php';

$conn = getConnection();

// 🔒 Vérifie que l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$userId      = (int)$_SESSION['user_id'];
$formationId = isset($_POST['formation_id']) ? (int)$_POST['formation_id'] : 0;

// 🧩 Vérification basique
if ($formationId <= 0) {
    header("Location: formations.php?msg=" . urlencode("❌ Formation invalide."));
    exit;
}

// 🔍 Vérifie que la formation existe
$stmt = $conn->prepare("SELECT * FROM formations WHERE id=? AND statut='active'");
$stmt->execute([$formationId]);
$formation = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$formation) {
    header("Location: formations.php?msg=" . urlencode("⚠️ Formation inactive ou inexistante."));
    exit;
}

// 🔍 Vérifie si déjà inscrit
$check = $conn->prepare("SELECT COUNT(*) FROM inscriptions WHERE user_id=? AND formation_id=?");
$check->execute([$userId, $formationId]);

if ($check->fetchColumn() > 0) {
    header("Location: formations.php?msg=" . urlencode("ℹ️ Vous êtes déjà inscrit."));
    exit;
}

// 📝 Inscription
$stmt = $conn->prepare("INSERT INTO inscriptions (user_id, formation_id, date_inscription) VALUES (?, ?, NOW())");
$stmt->execute([$userId, $formationId]);

// 🔍 Récup email utilisateur
$stUser = $conn->prepare("SELECT email FROM users WHERE id=?");
$stUser->execute([$userId]);
$emailUser = $stUser->fetchColumn();

// 🔔 Création du message
$titre     = $formation['titre'];
$formateur = $formation['formateur'] ?? "un formateur";

$msg = "Vous êtes inscrit(e) à la formation « $titre » animée par $formateur.";

// 🔔 Notification interne
sendNotification($conn, $userId, "inscription", $msg, "plateforme");

// 📧 Email
if (!empty($emailUser)) {
    sendMailNotification($emailUser, "Inscription confirmée", $msg);
}

// 🔔 Notification pour formateur (si formateur_id existe)
if (!empty($formation['formateur_id'])) {
    $msg2 = "📥 Un nouvel apprenant s'est inscrit à votre formation « $titre ».";
    sendNotification($conn, (int)$formation['formateur_id'], "nouvelle_inscription", $msg2, "plateforme");
}

// 🔔 Notification Admin
sendNotification($conn, 1, "suivi", "👀 Nouvel inscrit à la formation « $titre ».", "plateforme");

// Redirect
header("Location: formations.php?msg=" . urlencode("✅ Inscription réussie !"));
exit;
?>
