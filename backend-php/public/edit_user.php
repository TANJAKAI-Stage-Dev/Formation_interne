<?php
require_once __DIR__ . '/../config/database.php';
$conn = getConnection();

$id = $_GET['id'] ?? null;
if (!$id) die("Utilisateur introuvable.");

// ✅ Charger l’utilisateur
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) die("Utilisateur non trouvé.");

// ✅ Mettre à jour
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = $_POST['nom'];
    $email = $_POST['email'];
    $statut = $_POST['statut'];

    $stmt = $conn->prepare("UPDATE users SET nom=?, email=?, statut=? WHERE id=?");
    $stmt->execute([$nom, $email, $statut, $id]);

    header("Location: users.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Modifier utilisateur</title>
</head>
<body>
    <h2>Modifier l’utilisateur</h2>
    <form method="POST">
        <input type="text" name="nom" value="<?= htmlspecialchars($user['nom']) ?>" required><br>
        <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required><br>
        <select name="statut">
            <option value="actif" <?= $user['statut'] === 'actif' ? 'selected' : '' ?>>Actif</option>
            <option value="inactif" <?= $user['statut'] === 'inactif' ? 'selected' : '' ?>>Inactif</option>
        </select><br><br>
        <button type="submit">Enregistrer</button>
    </form>
</body>
</html>
