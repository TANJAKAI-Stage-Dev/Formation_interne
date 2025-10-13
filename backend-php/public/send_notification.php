<?php
require_once __DIR__ . '/../config/database.php';
$conn = getConnection();

/**
 * Envoie une notification à un utilisateur
 *
 * @param int $user_id  ID de l'utilisateur
 * @param string $type  Type de notification (ex: "formation", "rappel", "évaluation")
 * @param string $contenu  Contenu du message
 * @param string $canal  'mail' ou 'push' (par défaut 'mail')
 */
function sendNotification($user_id, $type, $contenu, $canal = 'mail') {
    global $conn;

    $stmt = $conn->prepare("
        INSERT INTO notifications (user_id, type, canal, contenu, statut)
        VALUES (?, ?, ?, ?, 'non_lu')
    ");
    $stmt->execute([$user_id, $type, $canal, $contenu]);
}
?>
