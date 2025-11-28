<?php
function sendNotification($conn, $userId, $type, $contenu, $canal = "plateforme")
{
    if (!$conn || !$userId || empty($contenu)) {
        return false;
    }

    $stmt = $conn->prepare("
        INSERT INTO notifications (user_id, type, canal, contenu, statut, date_creation)
        VALUES (?, ?, ?, ?, 'non_lu', NOW())
    ");

    return $stmt->execute([$userId, $type, $canal, $contenu]);
}
?>
