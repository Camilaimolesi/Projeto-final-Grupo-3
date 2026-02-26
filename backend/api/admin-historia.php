<?php

header('Content-Type: application/json; charset=utf-8');

// CORS Headers
$origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
if ($origin) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Credentials: true');
}
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config/database.php';
require_once '../middleware/auth.php';

$metodo = $_SERVER['REQUEST_METHOD'];

try {
    $db = Database::getInstance()->getConnection();

    // ======== GET: Buscar história (público ou admin) ========
    if ($metodo === 'GET') {
        // Verifica se a tabela existe, senão cria
        $stmt = $db->query("SHOW TABLES LIKE 'configuracoes'");
        if ($stmt->rowCount() == 0) {
            // Cria a tabela se não existir
            $db->exec("
                CREATE TABLE configuracoes (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    chave VARCHAR(100) UNIQUE NOT NULL,
                    valor TEXT,
                    data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                )
            ");
        }

        $stmt = $db->prepare("SELECT valor, data_atualizacao FROM configuracoes WHERE chave = 'historia_academia'");
        $stmt->execute();
        $resultado = $stmt->fetch();

        if ($resultado) {
            http_response_code(200);
            echo json_encode([
                'success' => true,
                'historia' => $resultado['valor'],
                'data_atualizacao' => $resultado['data_atualizacao']
            ]);
        } else {
            // Retorna história padrão se não houver no banco
            http_response_code(200);
            echo json_encode([
                'success' => true,
                'historia' => 'A história da academia ainda não foi configurada.',
                'data_atualizacao' => null
            ]);
        }
        exit();
    }

    // ======== POST: Atualizar história (apenas admin) ========
    if ($metodo === 'POST') {
        // Verifica se é administrador
        verificarAdmin();

        $historia = trim($_POST['historia'] ?? '');

        if (empty($historia)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'O texto da história não pode estar vazio'
            ]);
            exit();
        }

        if (strlen($historia) < 50) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'O texto da história deve ter pelo menos 50 caracteres'
            ]);
            exit();
        }

        // Verifica se a tabela existe
        $stmt = $db->query("SHOW TABLES LIKE 'configuracoes'");
        if ($stmt->rowCount() == 0) {
            $db->exec("
                CREATE TABLE configuracoes (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    chave VARCHAR(100) UNIQUE NOT NULL,
                    valor TEXT,
                    data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                )
            ");
        }

        // Verifica se já existe história cadastrada
        $stmt = $db->prepare("SELECT id FROM configuracoes WHERE chave = 'historia_academia'");
        $stmt->execute();
        $existe = $stmt->fetch();

        if ($existe) {
            // Atualiza
            $stmt = $db->prepare("UPDATE configuracoes SET valor = ? WHERE chave = 'historia_academia'");
            $stmt->execute([$historia]);
            $mensagem = 'História da academia atualizada com sucesso!';
        } else {
            // Insere
            $stmt = $db->prepare("INSERT INTO configuracoes (chave, valor) VALUES ('historia_academia', ?)");
            $stmt->execute([$historia]);
            $mensagem = 'História da academia cadastrada com sucesso!';
        }

        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => $mensagem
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
