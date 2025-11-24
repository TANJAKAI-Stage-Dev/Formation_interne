<?php
session_start();
require_once __DIR__ . '/../config/database.php';
$conn = getConnection();

// Vérifier la connexion utilisateur
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Récupérer les données envoyées par le formulaire
$quiz_id = $_POST['quiz_id'];
$responses = $_POST['reponse']; // Les réponses de l'utilisateur
var_dump($responses); // Debug: afficher les réponses envoyées

// Récupérer les questions du quiz avec les réponses correctes
$stmt = $conn->prepare("SELECT q.id AS question_id, q.reponse_correcte FROM questions q WHERE q.quiz_id = ?");
$stmt->execute([$quiz_id]);
$questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Debug: vérifier la structure des questions récupérées
var_dump($questions);

// Calculer le score
$score = 0;
foreach ($questions as $question) {
    // Vérifie si l'utilisateur a sélectionné une réponse pour la question
    if (isset($responses[$question['question_id']])) {
        // Compare l'ID de la réponse de l'utilisateur avec la réponse correcte
        // Convertir les deux en entiers pour une comparaison correcte
        if (intval($responses[$question['question_id']]) === intval($question['reponse_correcte'])) {
            $score++;  // Si la réponse est correcte, incrémenter le score
        }
    }
}

// Affiche le score calculé
echo "Score: $score";
echo "<pre>";
print_r($questions);  // Affiche toutes les questions récupérées
print_r($responses);  // Affiche les réponses soumises par l'utilisateur
echo "</pre>";

// Définir le seuil pour obtenir un badge (par exemple, 70% pour 2 points max)
$seuil = 1.4;   // Par exemple, seuil à 70% pour 2 points max

// L'ID de l'utilisateur et du badge
$user_id = $_SESSION['user_id'];
$badge_id = 1;  // L'ID du badge "JavaScript Master"

// Vérifier si l'utilisateur a atteint le seuil
if ($score >= $seuil) {
    // Vérifier si l'utilisateur a déjà ce badge
    $checkBadge = $conn->prepare("SELECT * FROM user_badges WHERE user_id = :user_id AND badge_id = :badge_id");
    $checkBadge->execute(['user_id' => $user_id, 'badge_id' => $badge_id]);
    
    if ($checkBadge->rowCount() == 0) {
        // Si l'utilisateur n'a pas encore ce badge, on l'attribue
        $badgeQuery = $conn->prepare("INSERT INTO user_badges (user_id, badge_id) VALUES (:user_id, :badge_id)");
        $badgeQuery->execute(['user_id' => $user_id, 'badge_id' => $badge_id]);

        // Enregistrer une notification pour l'utilisateur
        $notificationQuery = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (:user_id, 'Félicitations, vous avez obtenu le badge JavaScript Master !')");
        $notificationQuery->execute(['user_id' => $user_id]);

        // Message de succès
        echo "Félicitations, vous avez obtenu le badge JavaScript Master !";
    } else {
        echo "Vous avez déjà obtenu ce badge.";
    }
} else {
    echo "Désolé, vous n'avez pas obtenu assez de points pour obtenir le badge.";
}
?>
