<?php
require_once __DIR__ . '/../config/database.php';
$conn = getConnection();


$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {

    // --- Lister les utilisateurs ---
    case 'GET':
        $sql = "SELECT * FROM users";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            "status" => "success",
            "data" => $result
        ]);
        break;

    // --- Créer un utilisateur ---
    case 'POST':
        $input = json_decode(file_get_contents('php://input'), true);

        if (
            !isset($input['nom']) ||
            !isset($input['email']) ||
            !isset($input['motdepasse'])
        ) {
            echo json_encode(["status" => "error", "message" => "Missing required fields"]);
            break;
        }

        try {
            $sql = "INSERT INTO users (nom, email, motdepasse, statut) VALUES (:nom, :email, :motdepasse, :statut)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ':nom' => $input['nom'],
                ':email' => $input['email'],
                ':motdepasse' => $input['motdepasse'],
                ':statut' => $input['statut'] ?? 'actif'
            ]);

            echo json_encode([
                "status" => "success",
                "message" => "✅ User created successfully!"
            ]);
        } catch (PDOException $e) {
            echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        }
        break;

    default:
        echo json_encode(["status" => "error", "message" => "Method not allowed"]);
        break;
}
?>
