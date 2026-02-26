<?php

header('Content-Type: application/json; charset=utf-8');

// CORS Headers
$origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
if ($origin) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Credentials: true');
}
header('Access-Control-Allow-Methods: GET, DELETE');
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

$metodo = $_SERVER['REQUEST_METHOD'];

try {
    $db = Database::getInstance()->getConnection();

    // ======== GET: Listar todos os usuários ========
    if ($metodo === 'GET') {
        $stmt = $db->prepare("
            SELECT 
                id,
                nome,
                cpf,
                email,
                tipo,
                ativo,
                data_cadastro,
                (SELECT COUNT(*) FROM agendamentos WHERE usuario_id = usuarios.id) as total_agendamentos
            FROM usuarios
            ORDER BY data_cadastro DESC
        ");
        $stmt->execute();
        $usuarios = $stmt->fetchAll();

        http_response_code(200);
        echo json_encode([
            'success' => true,
            'usuarios' => $usuarios
        ]);
        exit();
    }

    // ======== DELETE: Excluir usuário ========
    if ($metodo === 'DELETE') {
        parse_str(file_get_contents("php://input"), $_DELETE);
        $usuario_id = intval($_DELETE['usuario_id'] ?? $_GET['usuario_id'] ?? 0);

        if ($usuario_id <= 0) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'ID do usuário é obrigatório'
            ]);
            exit();
        }

        // Não pode excluir a si mesmo
        $usuario_logado = getUsuarioLogado();
        if ($usuario_id == $usuario_logado['id']) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => 'Você não pode excluir sua própria conta por aqui'
            ]);
            exit();
        }

        // Verifica se o usuário existe
        $stmt = $db->prepare("SELECT id, nome FROM usuarios WHERE id = ?");
        $stmt->execute([$usuario_id]);
        $usuario = $stmt->fetch();

        if (!$usuario) {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'Usuário não encontrado'
            ]);
            exit();
        }

        // Exclui o usuário (CASCADE vai excluir agendamentos)
        $stmt = $db->prepare("DELETE FROM usuarios WHERE id = ?");
        $stmt->execute([$usuario_id]);

        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => "Usuário '{$usuario['nome']}' foi excluído com sucesso"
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
