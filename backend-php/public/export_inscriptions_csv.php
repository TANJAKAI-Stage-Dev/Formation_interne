<?php
require_once __DIR__ . '/../config/database.php';

$conn = getConnection();

// Récupérer inscriptions + utilisateur + formation
$sql = "
    SELECT 
        i.id,
        u.nom AS user_nom,
        u.email AS user_email,
        f.titre AS formation,
        i.date_inscription
    FROM inscriptions i
    JOIN users u ON u.id = i.user_id
    JOIN formations f ON f.id = i.formation_id
    ORDER BY i.date_inscription DESC
";

$stmt = $conn->query($sql);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Définir le nom du fichier
$filename = "inscriptions_export_" . date('Y-m-d_H-i-s') . ".csv";

// En-têtes HTTP pour forcer le téléchargement
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $filename);

// Ouvrir un flux de sortie
$output = fopen('php://output', 'w');

// Ligne d'en-tête CSV
fputcsv($output, ['ID', 'Nom utilisateur', 'Email', 'Formation', 'Date inscription']);

// Remplir le CSV
foreach ($rows as $row) {
    fputcsv($output, [
        $row['id'],
        $row['user_nom'],
        $row['user_email'],
        $row['formation'],
        $row['date_inscription'],
    ]);
}

fclose($output);
exit;
