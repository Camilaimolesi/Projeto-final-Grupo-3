<?php

header('Content-Type: application/json; charset=utf-8');

// CORS Headers
$origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
if ($origin) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Credentials: true');
}
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método não permitido']);
    exit();
}

try {
    // Recebe os dados do formulário
    $nome = trim($_POST['nome_contato'] ?? '');
    $email = trim($_POST['email_contato'] ?? '');
    $telefone = trim($_POST['telefone_contato'] ?? '');
    $tipo_contato = trim($_POST['tipo_assunto'] ?? '');
    $tipo_usuario = trim($_POST['tipoUsuario'] ?? '');
    $mensagem = trim($_POST['mensagem_texto'] ?? '');

    // Validações básicas
    $erros = [];

    if (empty($nome)) {
        $erros[] = 'Nome é obrigatório';
    }

    if (empty($email)) {
        $erros[] = 'E-mail é obrigatório';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erros[] = 'E-mail inválido';
    }

    if (empty($telefone)) {
        $erros[] = 'Telefone é obrigatório';
    }

    if (empty($tipo_contato) || !in_array($tipo_contato, ['info', 'reclamacao', 'solicitacao'])) {
        $erros[] = 'Tipo de contato inválido';
    }

    if (empty($tipo_usuario) || !in_array($tipo_usuario, ['aluno', 'naoaluno'])) {
        $erros[] = 'Tipo de usuário inválido';
    }

    if (empty($mensagem)) {
        $erros[] = 'Mensagem é obrigatória';
    }

    if (!empty($erros)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Dados inválidos',
            'erros' => $erros
        ]);
        exit();
    }

    // Conecta ao banco
    $db = Database::getInstance()->getConnection();

    // Insere a mensagem
    $stmt = $db->prepare("
        INSERT INTO contatos (nome, email, telefone, tipo_contato, tipo_usuario, mensagem)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    
    $stmt->execute([$nome, $email, $telefone, $tipo_contato, $tipo_usuario, $mensagem]);

    http_response_code(201);
    echo json_encode([
        'success' => true,
        'message' => 'Mensagem enviada com sucesso! Entraremos em contato em breve.',
        'contato_id' => $db->lastInsertId()
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao enviar mensagem',
        'error' => $e->getMessage()
    ]);
}
