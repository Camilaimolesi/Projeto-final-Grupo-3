<?php

// Inicia a sessão
session_start();

header('Content-Type: application/json; charset=utf-8');

// CORS Headers
$origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
if ($origin) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Credentials: true');
}
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

// Se for OPTIONS request (preflight), retorna OK
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método não permitido']);
    exit();
}

try {
    // Recebe os dados do formulário
    $email = trim($_POST['email_login'] ?? $_GET['email_login'] ?? '');
    $senha = trim($_POST['senha_login'] ?? $_GET['senha_login'] ?? '');

    // Validações básicas
    if (empty($email) || empty($senha)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'E-mail e senha são obrigatórios'
        ]);
        exit();
    }

    // Conecta ao banco
    $db = Database::getInstance()->getConnection();

    // Busca o usuário pelo e-mail
    $stmt = $db->prepare("
        SELECT id, nome, email, senha, tipo, ativo 
        FROM usuarios 
        WHERE email = ?
    ");
    $stmt->execute([$email]);
    $usuario = $stmt->fetch();

    // Verifica se o usuário existe
    if (!$usuario) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'E-mail ou senha incorretos'
        ]);
        exit();
    }

    // Verifica se a conta está ativa
    if (!$usuario['ativo']) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'Conta desativada. Entre em contato com o administrador.'
        ]);
        exit();
    }

    // Verifica a senha
    if (!password_verify($senha, $usuario['senha'])) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'E-mail ou senha incorretos'
        ]);
        exit();
    }

    // Login bem-sucedido - cria a sessão
    $_SESSION['usuario_id'] = $usuario['id'];
    $_SESSION['usuario_nome'] = $usuario['nome'];
    $_SESSION['usuario_email'] = $usuario['email'];
    $_SESSION['usuario_tipo'] = $usuario['tipo'];
    $_SESSION['logado'] = true;

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'Login realizado com sucesso!',
        'usuario' => [
            'id' => $usuario['id'],
            'nome' => $usuario['nome'],
            'email' => $usuario['email'],
            'tipo' => $usuario['tipo']
        ],
        'redirect' => 'painel.html'
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao processar login',
        'error' => $e->getMessage()
    ]);
}
