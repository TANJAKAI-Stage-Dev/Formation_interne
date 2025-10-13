<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

// Réponse rapide aux pré-vols CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/../config/database.php';

// 1) Segments d'URL (sans query string)
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$segments = explode('/', trim($path, '/'));

// 2) Trouver la base : on privilégie "index.php", sinon "api"
$idxApi      = array_search('api', $segments, true);
$idxIndexPhp = array_search('index.php', $segments, true);

if ($idxIndexPhp !== false) {
    $baseIdx = $idxIndexPhp;
} elseif ($idxApi !== false) {
    $baseIdx = $idxApi;
} else {
    echo json_encode(["status" => "error", "message" => "Invalid API route"]);
    exit;
}

// 3) Ressource = le segment APRES la base détectée
$resource = $segments[$baseIdx + 1] ?? null;
$method   = $_SERVER['REQUEST_METHOD'];

// 4) Dispatch
switch ($resource) {

    case 'users':
        require_once __DIR__ . '/../routes/users.php';
        break;

    case 'formations':
        require_once __DIR__ . '/../routes/formations.php';
        break;

    // Petit endpoint de test si besoin : /api/index.php/ping
    case 'ping':
        echo json_encode(["status" => "ok", "message" => "api up"]);
        break;

    default:
        echo json_encode(["status" => "error", "message" => "Route not found"]);
        break;
}
