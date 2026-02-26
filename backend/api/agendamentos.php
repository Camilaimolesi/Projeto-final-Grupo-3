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

    // ======== GET: Listar agendamentos do usuário ========
    if ($metodo === 'GET') {
        $stmt = $db->prepare("
            SELECT 
                a.id,
                a.data_agendamento,
                a.horario,
                a.horario_id,
                a.status,
                m.nome as modalidade_nome,
                m.duracao_minutos,
                h.dia_semana as horario_dia_semana,
                h.horario as horario_hora,
                h.instrutor,
                a.data_criacao
            FROM agendamentos a
            INNER JOIN modalidades m ON a.modalidade_id = m.id
            LEFT JOIN horarios_modalidades h ON a.horario_id = h.id
            WHERE a.usuario_id = ?
            ORDER BY a.data_agendamento ASC, COALESCE(h.horario, a.horario) ASC
        ");
        $stmt->execute([$usuario_logado['id']]);
        $agendamentos = $stmt->fetchAll();

        http_response_code(200);
        echo json_encode([
            'success' => true,
            'agendamentos' => $agendamentos
        ]);
        exit();
    }

    // ======== POST: Criar novo agendamento ========
    if ($metodo === 'POST') {
        $horario_id = intval($_POST['horario_id'] ?? 0);
        $data_agendamento = trim($_POST['data_agendamento'] ?? '');

        $erros = [];

        if ($horario_id <= 0) {
            $erros[] = 'Horário inválido';
        }

        if (empty($data_agendamento)) {
            $erros[] = 'Data é obrigatória';
        } else {
            // Valida se a data não é no passado
            $data_obj = DateTime::createFromFormat('Y-m-d', $data_agendamento);
            $hoje = new DateTime();
            $hoje->setTime(0, 0, 0);
            
            if (!$data_obj || $data_obj < $hoje) {
                $erros[] = 'Data deve ser hoje ou futura';
            }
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

        // Verifica se o horário existe e está ativo
        $stmt = $db->prepare("
            SELECT h.id, h.modalidade_id, h.dia_semana, h.horario, h.vagas_disponiveis, h.instrutor, m.nome as modalidade_nome
            FROM horarios_modalidades h
            INNER JOIN modalidades m ON h.modalidade_id = m.id
            WHERE h.id = ? AND h.ativo = TRUE AND m.ativo = TRUE
        ");
        $stmt->execute([$horario_id]);
        $horario = $stmt->fetch();

        if (!$horario) {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'Horário não encontrado ou inativo'
            ]);
            exit();
        }

        // Verifica se o dia da semana da data corresponde ao dia do horário
        $dias_semana = ['Domingo', 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado'];
        $dia_semana_data = $dias_semana[date('w', strtotime($data_agendamento))];
        
        if ($dia_semana_data !== $horario['dia_semana']) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => "A data selecionada ({$data_agendamento}) não é uma {$horario['dia_semana']}-feira. Este horário é válido apenas para {$horario['dia_semana']}-feiras."
            ]);
            exit();
        }

        // Verifica se já existe agendamento duplicado
        $stmt = $db->prepare("
            SELECT id FROM agendamentos 
            WHERE usuario_id = ? 
            AND horario_id = ? 
            AND data_agendamento = ?
            AND status != 'cancelado'
        ");
        $stmt->execute([$usuario_logado['id'], $horario_id, $data_agendamento]);
        
        if ($stmt->fetch()) {
            http_response_code(409);
            echo json_encode([
                'success' => false,
                'message' => 'Você já possui um agendamento para este horário nesta data'
            ]);
            exit();
        }

        // Verifica disponibilidade de vagas
        $stmt = $db->prepare("
            SELECT COUNT(*) as total_agendamentos
            FROM agendamentos
            WHERE horario_id = ? AND data_agendamento = ? AND status != 'cancelado'
        ");
        $stmt->execute([$horario_id, $data_agendamento]);
        $resultado = $stmt->fetch();
        
        if ($resultado['total_agendamentos'] >= $horario['vagas_disponiveis']) {
            http_response_code(409);
            echo json_encode([
                'success' => false,
                'message' => 'Este horário já está lotado. Escolha outro horário ou data.'
            ]);
            exit();
        }

        // Cria o agendamento
        $stmt = $db->prepare("
            INSERT INTO agendamentos (usuario_id, modalidade_id, horario_id, data_agendamento, status)
            VALUES (?, ?, ?, ?, 'confirmado')
        ");
        $stmt->execute([$usuario_logado['id'], $horario['modalidade_id'], $horario_id, $data_agendamento]);

        http_response_code(201);
        echo json_encode([
            'success' => true,
            'message' => 'Agendamento criado com sucesso!',
            'agendamento_id' => $db->lastInsertId()
        ]);
        exit();
    }

    // ======== PUT: Atualizar agendamento ========
    if ($metodo === 'PUT') {
        parse_str(file_get_contents("php://input"), $_PUT);
        
        $agendamento_id = intval($_PUT['agendamento_id'] ?? 0);
        $horario_id = intval($_PUT['horario_id'] ?? 0);
        $data_agendamento = trim($_PUT['data_agendamento'] ?? '');

        if ($agendamento_id <= 0 || $horario_id <= 0 || empty($data_agendamento)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Dados inválidos'
            ]);
            exit();
        }

        // Verifica se o agendamento pertence ao usuário
        $stmt = $db->prepare("SELECT id, horario_id FROM agendamentos WHERE id = ? AND usuario_id = ?");
        $stmt->execute([$agendamento_id, $usuario_logado['id']]);
        $agendamento_atual = $stmt->fetch();
        
        if (!$agendamento_atual) {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'Agendamento não encontrado'
            ]);
            exit();
        }

        // Verifica se o novo horário existe e está ativo
        $stmt = $db->prepare("
            SELECT h.id, h.modalidade_id, h.dia_semana, h.horario, h.vagas_disponiveis
            FROM horarios_modalidades h
            INNER JOIN modalidades m ON h.modalidade_id = m.id
            WHERE h.id = ? AND h.ativo = TRUE AND m.ativo = TRUE
        ");
        $stmt->execute([$horario_id]);
        $horario = $stmt->fetch();

        if (!$horario) {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'Horário não encontrado ou inativo'
            ]);
            exit();
        }

        // Verifica se o dia da semana corresponde
        $dias_semana = ['Domingo', 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado'];
        $dia_semana_data = $dias_semana[date('w', strtotime($data_agendamento))];
        
        if ($dia_semana_data !== $horario['dia_semana']) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => "A data selecionada não é uma {$horario['dia_semana']}-feira."
            ]);
            exit();
        }

        // Se mudou de horário, verifica disponibilidade
        if ($agendamento_atual['horario_id'] != $horario_id) {
            $stmt = $db->prepare("
                SELECT COUNT(*) as total_agendamentos
                FROM agendamentos
                WHERE horario_id = ? AND data_agendamento = ? AND status != 'cancelado' AND id != ?
            ");
            $stmt->execute([$horario_id, $data_agendamento, $agendamento_id]);
            $resultado = $stmt->fetch();
            
            if ($resultado['total_agendamentos'] >= $horario['vagas_disponiveis']) {
                http_response_code(409);
                echo json_encode([
                    'success' => false,
                    'message' => 'Este horário já está lotado.'
                ]);
                exit();
            }
        }

        // Atualiza o agendamento
        $stmt = $db->prepare("
            UPDATE agendamentos 
            SET horario_id = ?, modalidade_id = ?, data_agendamento = ?
            WHERE id = ? AND usuario_id = ?
        ");
        $stmt->execute([$horario_id, $horario['modalidade_id'], $data_agendamento, $agendamento_id, $usuario_logado['id']]);

        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'Agendamento atualizado com sucesso!'
        ]);
        exit();
    }

    // ======== DELETE: Cancelar agendamento ========
    if ($metodo === 'DELETE') {
        parse_str(file_get_contents("php://input"), $_DELETE);
        $agendamento_id = intval($_DELETE['agendamento_id'] ?? $_GET['agendamento_id'] ?? 0);

        if ($agendamento_id <= 0) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'ID do agendamento é obrigatório'
            ]);
            exit();
        }

        // Verifica se o agendamento pertence ao usuário
        $stmt = $db->prepare("SELECT id FROM agendamentos WHERE id = ? AND usuario_id = ?");
        $stmt->execute([$agendamento_id, $usuario_logado['id']]);
        
        if (!$stmt->fetch()) {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'Agendamento não encontrado'
            ]);
            exit();
        }

        // Exclui o agendamento
        $stmt = $db->prepare("DELETE FROM agendamentos WHERE id = ? AND usuario_id = ?");
        $stmt->execute([$agendamento_id, $usuario_logado['id']]);

        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'Agendamento cancelado com sucesso!'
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
