<?php

header('Content-Type: application/json; charset=utf-8');

// CORS Headers
$origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
if ($origin) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Credentials: true');
}
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config/database.php';

try {
    $db = Database::getInstance()->getConnection();

    // Lista todas as modalidades ativas
    $stmt = $db->prepare("
        SELECT 
            id,
            nome,
            descricao,
            duracao_minutos,
            capacidade_maxima,
            ativo,
            imagem_url
        FROM modalidades
        WHERE ativo = TRUE
        ORDER BY nome ASC
    ");
    $stmt->execute();
    $modalidades = $stmt->fetchAll();

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'modalidades' => $modalidades
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao buscar modalidades',
        'error' => $e->getMessage()
    ]);
}
