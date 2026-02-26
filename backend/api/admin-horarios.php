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

// Apenas administradores
verificarAdmin();

$metodo = $_SERVER['REQUEST_METHOD'];

try {
    $db = Database::getInstance()->getConnection();

    // ======== GET: Listar horários ========
    if ($metodo === 'GET') {
        $modalidade_id = isset($_GET['modalidade_id']) ? intval($_GET['modalidade_id']) : 0;

        if ($modalidade_id > 0) {
            // Buscar horários de uma modalidade específica
            $stmt = $db->prepare("
                SELECT 
                    h.*,
                    m.nome as modalidade_nome,
                    (SELECT COUNT(*) FROM agendamentos WHERE horario_id = h.id AND status != 'cancelado') as total_agendamentos
                FROM horarios_modalidades h
                JOIN modalidades m ON h.modalidade_id = m.id
                WHERE h.modalidade_id = ?
                ORDER BY 
                    FIELD(h.dia_semana, 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado', 'Domingo'),
                    h.horario
            ");
            $stmt->execute([$modalidade_id]);
        } else {
            // Buscar todos os horários
            $stmt = $db->prepare("
                SELECT 
                    h.*,
                    m.nome as modalidade_nome,
                    (SELECT COUNT(*) FROM agendamentos WHERE horario_id = h.id AND status != 'cancelado') as total_agendamentos
                FROM horarios_modalidades h
                JOIN modalidades m ON h.modalidade_id = m.id
                ORDER BY 
                    m.nome,
                    FIELD(h.dia_semana, 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado', 'Domingo'),
                    h.horario
            ");
            $stmt->execute();
        }

        $horarios = $stmt->fetchAll();

        http_response_code(200);
        echo json_encode([
            'success' => true,
            'horarios' => $horarios
        ]);
        exit();
    }

    // ======== POST: Criar novo horário ========
    if ($metodo === 'POST') {
        $modalidade_id = intval($_POST['modalidade_id'] ?? 0);
        $dia_semana = trim($_POST['dia_semana'] ?? '');
        $horario = trim($_POST['horario'] ?? '');
        $vagas_disponiveis = intval($_POST['vagas_disponiveis'] ?? 0);
        $instrutor = trim($_POST['instrutor'] ?? '');
        $ativo = isset($_POST['ativo']) && ($_POST['ativo'] === '1' || $_POST['ativo'] === 'on') ? 1 : 0;

        $erros = [];

        if ($modalidade_id <= 0) {
            $erros[] = 'Modalidade é obrigatória';
        }

        $dias_validos = ['Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado', 'Domingo'];
        if (!in_array($dia_semana, $dias_validos)) {
            $erros[] = 'Dia da semana inválido';
        }

        if (empty($horario)) {
            $erros[] = 'Horário é obrigatório';
        }

        if ($vagas_disponiveis <= 0) {
            $erros[] = 'Número de vagas deve ser maior que zero';
        }

        // Verifica se já existe horário igual
        $stmt = $db->prepare("
            SELECT id FROM horarios_modalidades 
            WHERE modalidade_id = ? AND dia_semana = ? AND horario = ?
        ");
        $stmt->execute([$modalidade_id, $dia_semana, $horario]);
        if ($stmt->fetch()) {
            $erros[] = 'Já existe um horário neste dia e horário para esta modalidade';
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

        // Cria o horário
        $stmt = $db->prepare("
            INSERT INTO horarios_modalidades (modalidade_id, dia_semana, horario, vagas_disponiveis, instrutor, ativo)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$modalidade_id, $dia_semana, $horario, $vagas_disponiveis, $instrutor, $ativo]);

        http_response_code(201);
        echo json_encode([
            'success' => true,
            'message' => 'Horário criado com sucesso!',
            'horario_id' => $db->lastInsertId()
        ]);
        exit();
    }

    // ======== PUT: Atualizar horário ========
    if ($metodo === 'PUT') {
        parse_str(file_get_contents("php://input"), $_PUT);

        $horario_id = intval($_PUT['horario_id'] ?? 0);
        $modalidade_id = intval($_PUT['modalidade_id'] ?? 0);
        $dia_semana = trim($_PUT['dia_semana'] ?? '');
        $horario = trim($_PUT['horario'] ?? '');
        $vagas_disponiveis = intval($_PUT['vagas_disponiveis'] ?? 0);
        $instrutor = trim($_PUT['instrutor'] ?? '');
        $ativo = isset($_PUT['ativo']) && ($_PUT['ativo'] === '1' || $_PUT['ativo'] === 'on') ? 1 : 0;

        $erros = [];

        if ($horario_id <= 0) {
            $erros[] = 'ID do horário é obrigatório';
        }

        if ($modalidade_id <= 0) {
            $erros[] = 'Modalidade é obrigatória';
        }

        $dias_validos = ['Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado', 'Domingo'];
        if (!in_array($dia_semana, $dias_validos)) {
            $erros[] = 'Dia da semana inválido';
        }

        if (empty($horario)) {
            $erros[] = 'Horário é obrigatório';
        }

        if ($vagas_disponiveis <= 0) {
            $erros[] = 'Número de vagas deve ser maior que zero';
        }

        // Verifica se o horário existe
        $stmt = $db->prepare("SELECT id FROM horarios_modalidades WHERE id = ?");
        $stmt->execute([$horario_id]);
        if (!$stmt->fetch()) {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'Horário não encontrado'
            ]);
            exit();
        }

        // Verifica agendamentos existentes
        $stmt = $db->prepare("
            SELECT COUNT(*) as total 
            FROM agendamentos 
            WHERE horario_id = ? AND status != 'cancelado'
        ");
        $stmt->execute([$horario_id]);
        $result = $stmt->fetch();
        $total_agendamentos = $result['total'];

        if ($vagas_disponiveis < $total_agendamentos) {
            $erros[] = "Não é possível reduzir as vagas para menos de {$total_agendamentos} (total de agendamentos confirmados)";
        }

        // Verifica conflito de horário
        $stmt = $db->prepare("
            SELECT id FROM horarios_modalidades 
            WHERE modalidade_id = ? AND dia_semana = ? AND horario = ? AND id != ?
        ");
        $stmt->execute([$modalidade_id, $dia_semana, $horario, $horario_id]);
        if ($stmt->fetch()) {
            $erros[] = 'Já existe outro horário neste dia e horário para esta modalidade';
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

        // Atualiza o horário
        $stmt = $db->prepare("
            UPDATE horarios_modalidades 
            SET modalidade_id = ?, dia_semana = ?, horario = ?, vagas_disponiveis = ?, instrutor = ?, ativo = ?
            WHERE id = ?
        ");
        $stmt->execute([$modalidade_id, $dia_semana, $horario, $vagas_disponiveis, $instrutor, $ativo, $horario_id]);

        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'Horário atualizado com sucesso!'
        ]);
        exit();
    }

    // ======== DELETE: Remover horário ========
    if ($metodo === 'DELETE') {
        parse_str(file_get_contents("php://input"), $_DELETE);
        $horario_id = intval($_DELETE['horario_id'] ?? 0);

        if ($horario_id <= 0) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'ID do horário é obrigatório'
            ]);
            exit();
        }

        // Verifica se existem agendamentos
        $stmt = $db->prepare("
            SELECT COUNT(*) as total 
            FROM agendamentos 
            WHERE horario_id = ? AND status != 'cancelado'
        ");
        $stmt->execute([$horario_id]);
        $result = $stmt->fetch();

        if ($result['total'] > 0) {
            http_response_code(409);
            echo json_encode([
                'success' => false,
                'message' => 'Não é possível excluir este horário pois existem ' . $result['total'] . ' agendamento(s) confirmado(s). Desative o horário ao invés de excluí-lo.'
            ]);
            exit();
        }

        // Remove o horário
        $stmt = $db->prepare("DELETE FROM horarios_modalidades WHERE id = ?");
        $stmt->execute([$horario_id]);

        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'Horário excluído com sucesso!'
        ]);
        exit();
    }

} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erro no servidor',
        'error' => $e->getMessage()
    ]);
}
