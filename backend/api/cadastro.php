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
    $nome = trim($_POST['nome_usuario'] ?? '');
    $cpf = trim($_POST['cpf_usuario'] ?? '');
    $email = trim($_POST['email_usuario'] ?? '');
    $senha = trim($_POST['senha_usuario'] ?? '');

    // Validações básicas
    $erros = [];

    if (empty($nome)) {
        $erros[] = 'Nome é obrigatório';
    }

    if (empty($cpf)) {
        $erros[] = 'CPF é obrigatório';
    } else {
        // Remove formatação do CPF
        $cpf = preg_replace('/[^0-9]/', '', $cpf);
        if (strlen($cpf) !== 11) {
            $erros[] = 'CPF inválido';
        }
        // Reaplica a formatação
        $cpf = substr($cpf, 0, 3) . '.' . substr($cpf, 3, 3) . '.' . substr($cpf, 6, 3) . '-' . substr($cpf, 9, 2);
    }

    if (empty($email)) {
        $erros[] = 'E-mail é obrigatório';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erros[] = 'E-mail inválido';
    }

    if (empty($senha)) {
        $erros[] = 'Senha é obrigatória';
    } elseif (strlen($senha) < 6) {
        $erros[] = 'Senha deve ter no mínimo 6 caracteres';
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

    // Verifica se CPF já existe
    $stmt = $db->prepare("SELECT id FROM usuarios WHERE cpf = ?");
    $stmt->execute([$cpf]);
    if ($stmt->fetch()) {
        http_response_code(409);
        echo json_encode([
            'success' => false,
            'message' => 'CPF já cadastrado no sistema'
        ]);
        exit();
    }

    // Verifica se e-mail já existe
    $stmt = $db->prepare("SELECT id FROM usuarios WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        http_response_code(409);
        echo json_encode([
            'success' => false,
            'message' => 'E-mail já cadastrado no sistema'
        ]);
        exit();
    }

    // Hash da senha
    $senha_hash = password_hash($senha, PASSWORD_DEFAULT);

    // Insere o novo usuário
    $stmt = $db->prepare("
        INSERT INTO usuarios (nome, cpf, email, senha, tipo) 
        VALUES (?, ?, ?, ?, 'aluno')
    ");
    
    $stmt->execute([$nome, $cpf, $email, $senha_hash]);

    http_response_code(201);
    echo json_encode([
        'success' => true,
        'message' => 'Cadastro realizado com sucesso!',
        'usuario_id' => $db->lastInsertId()
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao processar cadastro',
        'error' => $e->getMessage()
    ]);
}
