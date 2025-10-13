<?php
require_once __DIR__ . '/../config/database.php';
require_once 'send_notification.php';

$conn = getConnection();
$demain = date('Y-m-d', strtotime('+1 day'));

$sql = "SELECT i.user_id, f.titre, f.date_debut 
        FROM inscriptions i
        JOIN formations f ON i.formation_id = f.id
        WHERE DATE(f.date_debut) = ?";
$stmt = $conn->prepare($sql);
$stmt->execute([$demain]);
$inscriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($inscriptions as $row) {
    $msg = "📅 Rappel : votre formation '{$row['titre']}' commence demain ({$row['date_debut']}).";
    sendNotification($row['user_id'], 'rappel', $msg, 'push');
}
echo "✅ Notifications de rappel ajoutées pour les formations de demain.";
?>
