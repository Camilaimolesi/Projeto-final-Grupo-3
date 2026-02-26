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
require_once '../middleware/auth.php';

// Verifica se é administrador
verificarAdmin();

try {
    $db = Database::getInstance()->getConnection();

    // Lista todas as mensagens
    $stmt = $db->prepare("
        SELECT 
            id,
            nome,
            email,
            telefone,
            tipo_contato,
            tipo_usuario,
            mensagem,
            lida,
            data_envio
        FROM contatos
        ORDER BY lida ASC, data_envio DESC
    ");
    $stmt->execute();
    $mensagens = $stmt->fetchAll();

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'mensagens' => $mensagens
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao buscar mensagens',
        'error' => $e->getMessage()
    ]);
}
