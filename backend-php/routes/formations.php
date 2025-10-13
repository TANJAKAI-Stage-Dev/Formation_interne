<?php
require_once __DIR__ . '/../config/database.php';
$conn = getConnection();

header("Content-Type: application/json; charset=UTF-8");

// ✅ Déterminer la méthode HTTP
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    // -------------------- GET --------------------
    case 'GET':
        // Récupérer toutes les formations
        $stmt = $conn->query("SELECT * FROM formations ORDER BY id DESC");
        $formations = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            "status" => "success",
            "data" => $formations
        ]);
        break;

    // -------------------- POST --------------------
    case 'POST':
        $input = json_decode(file_get_contents("php://input"), true);

        if (!$input || !isset($input['titre'])) {
            echo json_encode(["status" => "error", "message" => "Champs requis manquants"]);
            break;
        }

        try {
            $sql = "INSERT INTO formations (titre, description, formateur, date_debut, date_fin, statut)
                    VALUES (:titre, :description, :formateur, :date_debut, :date_fin, :statut)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ':titre' => $input['titre'],
                ':description' => $input['description'] ?? '',
                ':formateur' => $input['formateur'] ?? '',
                ':date_debut' => $input['date_debut'] ?? null,
                ':date_fin' => $input['date_fin'] ?? null,
                ':statut' => $input['statut'] ?? 'active'
            ]);

            echo json_encode(["status" => "success", "message" => "Formation ajoutée avec succès"]);
        } catch (PDOException $e) {
            echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        }
        break;

    // -------------------- PUT --------------------
    case 'PUT':
        $input = json_decode(file_get_contents("php://input"), true);
        if (!isset($input['id'])) {
            echo json_encode(["status" => "error", "message" => "ID requis"]);
            break;
        }

        $sql = "UPDATE formations SET titre=:titre, description=:description, formateur=:formateur, 
                date_debut=:date_debut, date_fin=:date_fin, statut=:statut WHERE id=:id";
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':titre' => $input['titre'],
            ':description' => $input['description'],
            ':formateur' => $input['formateur'],
            ':date_debut' => $input['date_debut'],
            ':date_fin' => $input['date_fin'],
            ':statut' => $input['statut'],
            ':id' => $input['id']
        ]);

        echo json_encode(["status" => "success", "message" => "Formation mise à jour"]);
        break;

    // -------------------- DELETE --------------------
    case 'DELETE':
        parse_str(file_get_contents("php://input"), $input);
        if (!isset($input['id'])) {
            echo json_encode(["status" => "error", "message" => "ID manquant"]);
            break;
        }

        $stmt = $conn->prepare("DELETE FROM formations WHERE id = ?");
        $stmt->execute([$input['id']]);

        echo json_encode(["status" => "success", "message" => "Formation supprimée"]);
        break;

    // -------------------- AUTRES --------------------
    default:
        echo json_encode(["status" => "error", "message" => "Méthode non autorisée"]);
        break;
}
