<?php
session_start();
require_once __DIR__ . '/../config/database.php';
$conn = getConnection();

// 🔐 Vérifier la connexion utilisateur
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Récupérer l'id du quiz
$quiz_id = isset($_GET['quiz_id']) ? (int)$_GET['quiz_id'] : 0;
if ($quiz_id <= 0) {
    die("Quiz non valide !");
}

// Charger le quiz et ses questions
$stmt = $conn->prepare("
    SELECT q.id AS question_id, q.enonce, rp.id AS reponse_id, rp.libelle, q.reponse_correcte
    FROM questions q
    JOIN reponses_possibles rp ON rp.question_id = q.id
    WHERE q.quiz_id = ?
    ORDER BY q.id
");
$stmt->execute([$quiz_id]);
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Regrouper les réponses par question
$quiz = [];
foreach ($data as $row) {
    $quiz[$row['question_id']]['enonce'] = $row['enonce'];
    $quiz[$row['question_id']]['reponses'][] = [
        'id' => $row['reponse_id'],
        'libelle' => $row['libelle']
    ];
    $quiz[$row['question_id']]['reponse_correcte'] = $row['reponse_correcte']; // Ajout de la bonne réponse
}

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Quiz</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-gray-900 text-white">
    <div class="max-w-2xl mx-auto mt-10 p-6 bg-gray-800 rounded-lg shadow-lg">
        <h2 class="text-2xl font-bold mb-6 text-center">🧠 Quiz : testez vos connaissances</h2>

        <form method="POST" action="soumettre_quiz.php">
            <input type="hidden" name="quiz_id" value="<?= htmlspecialchars($quiz_id) ?>">

            <?php foreach ($quiz as $qid => $question): ?>
                <div class="mb-6">
                    <p class="font-semibold mb-2"><?= htmlspecialchars($question['enonce']) ?></p>
                    <?php foreach ($question['reponses'] as $rep): ?>
                        <label class="block mb-1">
                            <input type="radio" name="reponse[<?= $qid ?>]" value="<?= $rep['id'] ?>" required>
                            <?= htmlspecialchars($rep['libelle']) ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>

            <button type="submit" class="bg-blue-600 px-4 py-2 rounded hover:bg-blue-700">
                Envoyer mes réponses ✅
            </button>
        </form>
    </div>
</body>
</html>
