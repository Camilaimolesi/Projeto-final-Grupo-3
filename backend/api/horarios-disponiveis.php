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

$metodo = $_SERVER['REQUEST_METHOD'];

try {
    $db = Database::getInstance()->getConnection();

    // ======== GET: Listar horários disponíveis ========
    if ($metodo === 'GET') {
        $modalidade_id = isset($_GET['modalidade_id']) ? intval($_GET['modalidade_id']) : null;
        $data = isset($_GET['data']) ? trim($_GET['data']) : null;

        $query = "
            SELECT 
                h.id,
                h.modalidade_id,
                h.dia_semana,
                h.horario,
                h.vagas_disponiveis,
                h.instrutor,
                m.nome as modalidade_nome,
                m.duracao_minutos,
                m.imagem_url,
                (
                    SELECT COUNT(*) 
                    FROM agendamentos a 
                    WHERE a.horario_id = h.id 
                    AND a.status != 'cancelado'
                    " . ($data ? "AND a.data_agendamento = ?" : "") . "
                ) as total_agendados
            FROM horarios_modalidades h
            INNER JOIN modalidades m ON h.modalidade_id = m.id
            WHERE h.ativo = TRUE 
            AND m.ativo = TRUE
        ";

        $params = [];

        if ($modalidade_id) {
            $query .= " AND h.modalidade_id = ?";
            $params[] = $modalidade_id;
        }

        if ($data) {
            // Adiciona filtro por dia da semana baseado na data
            $dias_semana = ['Domingo', 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado'];
            $dia_semana = $dias_semana[date('w', strtotime($data))];
            $query .= " AND h.dia_semana = ?";
            $params[] = $dia_semana;
            
            // Adiciona o parâmetro data para a subquery
            array_unshift($params, $data);
        }

        $query .= " ORDER BY h.modalidade_id, 
                    FIELD(h.dia_semana, 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado', 'Domingo'),
                    h.horario ASC";

        $stmt = $db->prepare($query);
        $stmt->execute($params);
        $horarios = $stmt->fetchAll();

        // Adiciona informação de vagas restantes
        foreach ($horarios as &$horario) {
            $horario['vagas_restantes'] = $horario['vagas_disponiveis'] - $horario['total_agendados'];
            $horario['lotado'] = $horario['vagas_restantes'] <= 0;
        }

        http_response_code(200);
        echo json_encode([
            'success' => true,
            'horarios' => $horarios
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
