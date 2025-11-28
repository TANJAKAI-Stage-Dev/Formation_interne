<?php
$data = [
    "nom" => "Charlie",
    "email" => "charlie@test.com",
    "motdepasse" => "123456",
    "statut" => "actif"
];

$options = [
    'http' => [
        'header'  => "Content-type: application/json\r\n",
        'method'  => 'POST',
        'content' => json_encode($data)
    ]
];

$context  = stream_context_create($options);
$result = file_get_contents("http://localhost/FORMATION_INTERNE/backend-php/api/users", false, $context);
echo $result;
?>
