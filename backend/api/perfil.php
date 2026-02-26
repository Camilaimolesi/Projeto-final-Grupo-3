<?php

header('Content-Type: application/json; charset=utf-8');

// CORS Headers
$origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
if ($origin) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Credentials: true');
}
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config/database.php';
require_once '../middleware/auth.php';

// Verifica se está autenticado
verificarAutenticacao();

$metodo = $_SERVER['REQUEST_METHOD'];
$usuario_logado = getUsuarioLogado();

try {
    $db = Database::getInstance()->getConnection();

    // ======== GET: Buscar dados do perfil ========
    if ($metodo === 'GET') {
        $stmt = $db->prepare("
            SELECT id, nome, cpf, email, tipo, data_cadastro 
            FROM usuarios 
            WHERE id = ?
        ");
        $stmt->execute([$usuario_logado['id']]);
        $perfil = $stmt->fetch();

        if (!$perfil) {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'Perfil não encontrado'
            ]);
            exit();
        }

        http_response_code(200);
        echo json_encode([
            'success' => true,
            'perfil' => $perfil
        ]);
        exit();
    }

    // ======== POST/PUT: Atualizar perfil ========
    if ($metodo === 'POST' || $metodo === 'PUT') {
        $nome = trim($_POST['nome_perfil'] ?? '');
        $email = trim($_POST['email_perfil'] ?? '');
        $senha_nova = trim($_POST['senha_perfil'] ?? '');

        $erros = [];

        if (empty($nome)) {
            $erros[] = 'Nome é obrigatório';
        }

        if (empty($email)) {
            $erros[] = 'E-mail é obrigatório';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erros[] = 'E-mail inválido';
        }

        // Verifica se o e-mail já está em uso por outro usuário
        $stmt = $db->prepare("SELECT id FROM usuarios WHERE email = ? AND id != ?");
        $stmt->execute([$email, $usuario_logado['id']]);
        if ($stmt->fetch()) {
            $erros[] = 'E-mail já está em uso por outro usuário';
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

        // Atualiza os dados
        if (!empty($senha_nova)) {
            // Se informou nova senha, atualiza também
            if (strlen($senha_nova) < 6) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'Senha deve ter no mínimo 6 caracteres'
                ]);
                exit();
            }

            $senha_hash = password_hash($senha_nova, PASSWORD_DEFAULT);
            $stmt = $db->prepare("
                UPDATE usuarios 
                SET nome = ?, email = ?, senha = ? 
                WHERE id = ?
            ");
            $stmt->execute([$nome, $email, $senha_hash, $usuario_logado['id']]);
        } else {
            // Atualiza apenas nome e e-mail
            $stmt = $db->prepare("
                UPDATE usuarios 
                SET nome = ?, email = ? 
                WHERE id = ?
            ");
            $stmt->execute([$nome, $email, $usuario_logado['id']]);
        }

        // Atualiza a sessão
        $_SESSION['usuario_nome'] = $nome;
        $_SESSION['usuario_email'] = $email;

        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'Perfil atualizado com sucesso!'
        ]);
        exit();
    }

    // ======== DELETE: Excluir conta ========
    if ($metodo === 'DELETE') {
        // Exclui o usuário (CASCADE vai excluir agendamentos também)
        $stmt = $db->prepare("DELETE FROM usuarios WHERE id = ?");
        $stmt->execute([$usuario_logado['id']]);

        // Destrói a sessão
        session_unset();
        session_destroy();

        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'Conta excluída com sucesso',
            'redirect' => '../index.html'
        ]);
        exit();
    }

    // Método não suportado
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Método não permitido'
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao processar requisição',
        'error' => $e->getMessage()
    ]);
}
