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

// Verifica se é administrador
verificarAdmin();

$metodo = $_SERVER['REQUEST_METHOD'];

try {
    $db = Database::getInstance()->getConnection();

    // ======== GET: Listar todas as modalidades ========
    if ($metodo === 'GET') {
        $stmt = $db->prepare("
            SELECT 
                id,
                nome,
                descricao,
                duracao_minutos,
                capacidade_maxima,
                ativo,
                imagem_url,
                data_criacao
            FROM modalidades
            ORDER BY nome ASC
        ");
        $stmt->execute();
        $modalidades = $stmt->fetchAll();

        http_response_code(200);
        echo json_encode([
            'success' => true,
            'modalidades' => $modalidades
        ]);
        exit();
    }

    // ======== POST: Criar nova modalidade ========
    if ($metodo === 'POST') {
        $nome = trim($_POST['nome'] ?? '');
        $descricao = trim($_POST['descricao'] ?? '');
        $duracao_minutos = intval($_POST['duracao_minutos'] ?? 0);
        $capacidade_maxima = intval($_POST['capacidade_maxima'] ?? 0);
        $imagem_url = trim($_POST['imagem_url'] ?? 'img/musculacao.jpg');
        
        // Processa corretamente o campo 'ativo' (pode vir como '0', '1', 'on', etc)
        $ativo = isset($_POST['ativo']) && ($_POST['ativo'] === '1' || $_POST['ativo'] === 'on' || $_POST['ativo'] === true) ? 1 : 0;

        $erros = [];

        if (empty($nome)) {
            $erros[] = 'Nome da modalidade é obrigatório';
        }

        if (empty($descricao)) {
            $erros[] = 'Descrição é obrigatória';
        }

        if ($duracao_minutos <= 0) {
            $erros[] = 'Duração deve ser maior que zero';
        }

        if ($capacidade_maxima <= 0) {
            $erros[] = 'Capacidade máxima deve ser maior que zero';
        }

        // Verifica se já existe modalidade com este nome
        $stmt = $db->prepare("SELECT id FROM modalidades WHERE nome = ?");
        $stmt->execute([$nome]);
        if ($stmt->fetch()) {
            $erros[] = 'Já existe uma modalidade com este nome';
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

        // Cria a modalidade
        $stmt = $db->prepare("
            INSERT INTO modalidades (nome, descricao, duracao_minutos, capacidade_maxima, ativo, imagem_url)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$nome, $descricao, $duracao_minutos, $capacidade_maxima, $ativo, $imagem_url]);

        http_response_code(201);
        echo json_encode([
            'success' => true,
            'message' => 'Modalidade criada com sucesso!',
            'modalidade_id' => $db->lastInsertId()
        ]);
        exit();
    }

    // ======== PUT: Atualizar modalidade ========
    if ($metodo === 'PUT') {
        parse_str(file_get_contents("php://input"), $_PUT);
        
        $modalidade_id = intval($_PUT['modalidade_id'] ?? 0);
        $nome = trim($_PUT['nome'] ?? '');
        $descricao = trim($_PUT['descricao'] ?? '');
        $duracao_minutos = intval($_PUT['duracao_minutos'] ?? 0);
        $capacidade_maxima = intval($_PUT['capacidade_maxima'] ?? 0);
        $imagem_url = trim($_PUT['imagem_url'] ?? 'img/musculacao.jpg');
        
        // Processa corretamente o campo 'ativo' (pode vir como '0', '1', 'on', etc)
        $ativo = isset($_PUT['ativo']) && ($_PUT['ativo'] === '1' || $_PUT['ativo'] === 'on' || $_PUT['ativo'] === true) ? 1 : 0;

        $erros = [];

        if ($modalidade_id <= 0) {
            $erros[] = 'ID da modalidade é obrigatório';
        }

        if (empty($nome)) {
            $erros[] = 'Nome da modalidade é obrigatório';
        }

        if (empty($descricao)) {
            $erros[] = 'Descrição é obrigatória';
        }

        if ($duracao_minutos <= 0) {
            $erros[] = 'Duração deve ser maior que zero';
        }

        if ($capacidade_maxima <= 0) {
            $erros[] = 'Capacidade máxima deve ser maior que zero';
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

        // Verifica se a modalidade existe
        $stmt = $db->prepare("SELECT id FROM modalidades WHERE id = ?");
        $stmt->execute([$modalidade_id]);
        if (!$stmt->fetch()) {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'Modalidade não encontrada'
            ]);
            exit();
        }

        // Verifica se já existe outra modalidade com este nome
        $stmt = $db->prepare("SELECT id FROM modalidades WHERE nome = ? AND id != ?");
        $stmt->execute([$nome, $modalidade_id]);
        if ($stmt->fetch()) {
            http_response_code(409);
            echo json_encode([
                'success' => false,
                'message' => 'Já existe outra modalidade com este nome'
            ]);
            exit();
        }

        // Atualiza a modalidade
        $stmt = $db->prepare("
            UPDATE modalidades 
            SET nome = ?, descricao = ?, duracao_minutos = ?, capacidade_maxima = ?, ativo = ?, imagem_url = ?
            WHERE id = ?
        ");
        $stmt->execute([$nome, $descricao, $duracao_minutos, $capacidade_maxima, $ativo, $imagem_url, $modalidade_id]);

        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'Modalidade atualizada com sucesso!'
        ]);
        exit();
    }

    // ======== DELETE: Remover modalidade ========
    if ($metodo === 'DELETE') {
        parse_str(file_get_contents("php://input"), $_DELETE);
        $modalidade_id = intval($_DELETE['modalidade_id'] ?? $_GET['modalidade_id'] ?? 0);

        if ($modalidade_id <= 0) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'ID da modalidade é obrigatório'
            ]);
            exit();
        }

        // Verifica se a modalidade existe
        $stmt = $db->prepare("SELECT id, nome FROM modalidades WHERE id = ?");
        $stmt->execute([$modalidade_id]);
        $modalidade = $stmt->fetch();

        if (!$modalidade) {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'Modalidade não encontrada'
            ]);
            exit();
        }

        // Verifica se existe agendamentos para esta modalidade
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM agendamentos WHERE modalidade_id = ?");
        $stmt->execute([$modalidade_id]);
        $result = $stmt->fetch();

        if ($result['total'] > 0) {
            http_response_code(409);
            echo json_encode([
                'success' => false,
                'message' => "Não é possível excluir esta modalidade pois existem {$result['total']} agendamento(s) vinculado(s). Desative a modalidade ao invés de excluí-la."
            ]);
            exit();
        }

        // Exclui a modalidade
        $stmt = $db->prepare("DELETE FROM modalidades WHERE id = ?");
        $stmt->execute([$modalidade_id]);

        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => "Modalidade '{$modalidade['nome']}' foi excluída com sucesso"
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
