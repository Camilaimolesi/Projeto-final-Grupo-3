-- Tabela de Usuários
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(150) NOT NULL,
    cpf VARCHAR(14) UNIQUE NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    senha VARCHAR(255) NOT NULL,
    tipo ENUM('aluno', 'admin', 'instrutor') DEFAULT 'aluno',
    ativo BOOLEAN DEFAULT TRUE,
    data_cadastro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_cpf (cpf)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de Modalidades
CREATE TABLE IF NOT EXISTS modalidades (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    descricao TEXT,
    duracao_minutos INT DEFAULT 60,
    capacidade_maxima INT DEFAULT 20,
    ativo BOOLEAN DEFAULT TRUE,
    imagem_url VARCHAR(255) DEFAULT 'img/musculacao.jpg',
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de Horários das Modalidades
CREATE TABLE IF NOT EXISTS horarios_modalidades (
    id INT AUTO_INCREMENT PRIMARY KEY,
    modalidade_id INT NOT NULL,
    dia_semana ENUM('Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado', 'Domingo') NOT NULL,
    horario TIME NOT NULL,
    vagas_disponiveis INT NOT NULL DEFAULT 15,
    instrutor VARCHAR(150),
    ativo BOOLEAN DEFAULT TRUE,
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (modalidade_id) REFERENCES modalidades(id) ON DELETE CASCADE,
    UNIQUE KEY unique_horario (modalidade_id, dia_semana, horario),
    INDEX idx_modalidade (modalidade_id),
    INDEX idx_dia (dia_semana),
    INDEX idx_ativo (ativo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de Agendamentos
CREATE TABLE IF NOT EXISTS agendamentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    modalidade_id INT NOT NULL,
    horario_id INT,
    data_agendamento DATE NOT NULL,
    horario TIME,
    status ENUM('confirmado', 'cancelado', 'pendente') DEFAULT 'confirmado',
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (modalidade_id) REFERENCES modalidades(id) ON DELETE CASCADE,
    FOREIGN KEY (horario_id) REFERENCES horarios_modalidades(id) ON DELETE SET NULL,
    INDEX idx_usuario (usuario_id),
    INDEX idx_data (data_agendamento),
    INDEX idx_horario (horario_id),
    UNIQUE KEY unique_agendamento (usuario_id, modalidade_id, data_agendamento, horario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de Contatos/Mensagens
CREATE TABLE IF NOT EXISTS contatos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL,
    telefone VARCHAR(20) NOT NULL,
    tipo_contato ENUM('info', 'reclamacao', 'solicitacao') NOT NULL,
    tipo_usuario ENUM('aluno', 'naoaluno') NOT NULL,
    mensagem TEXT NOT NULL,
    lida BOOLEAN DEFAULT FALSE,
    data_envio TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_lida (lida),
    INDEX idx_data (data_envio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de Configurações (História da Academia)
CREATE TABLE IF NOT EXISTS configuracoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    chave VARCHAR(100) NOT NULL UNIQUE,
    valor TEXT,
    data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- INSERÇÃO DE DADOS INICIAIS
-- ============================================

-- Inserir usuário administrador padrão (senha: admin123)
INSERT INTO usuarios (nome, cpf, email, senha, tipo) VALUES
('Administrador', '000.000.000-00', 'admin@gym.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Inserir modalidades padrão
INSERT INTO modalidades (nome, descricao, duracao_minutos, capacidade_maxima, imagem_url) VALUES
('Musculação', 'Equipamentos modernos e área ampla para hipertrofia e fortalecimento muscular', 120, 50, 'img/musculacao.jpg'),
('Pilates', 'Melhore sua postura, flexibilidade e controle corporal', 60, 15, 'img/pilates.jpg'),
('Natação', 'Atividade completa e de baixo impacto para todas as idades', 60, 25, 'img/natacao.jpg'),
('Yoga', 'Práticas que unem respiração, meditação e posturas', 60, 20, 'img/yoga.jpg'),
('Muay Thai', 'Defesa pessoal e alto gasto calórico', 60, 20, 'img/muaythai.jpg'),
('FitDance', 'Diversão e movimento com coreografias', 60, 30, 'img/fitdance.jpg'),
('Cross Training', 'Treinamento de alta intensidade', 60, 25, 'img/crosstraining.jpg'),
('Spinning', 'Aula focada em resistência cardiovascular', 45, 20, 'img/spinning.jpg'),
('Hidroginástica', 'Exercícios na água para todas as idades', 50, 15, 'img/hidroginastica.jpg');

-- Inserir horários das modalidades (exemplos)
INSERT INTO horarios_modalidades (modalidade_id, dia_semana, horario, vagas_disponiveis, instrutor) VALUES
-- Musculação (ID 1)
(1, 'Segunda', '06:00:00', 30, 'Carlos Silva'),
(1, 'Segunda', '18:00:00', 30, 'Carlos Silva'),
(1, 'Terça', '06:00:00', 30, 'Ana Costa'),
(1, 'Quarta', '18:00:00', 30, 'Carlos Silva'),
(1, 'Quinta', '06:00:00', 30, 'Ana Costa'),
(1, 'Sexta', '18:00:00', 30, 'Carlos Silva'),
-- Pilates (ID 2)
(2, 'Segunda', '09:00:00', 12, 'Juliana Santos'),
(2, 'Segunda', '19:00:00', 12, 'Juliana Santos'),
(2, 'Quarta', '09:00:00', 12, 'Juliana Santos'),
(2, 'Quarta', '19:00:00', 12, 'Juliana Santos'),
(2, 'Sexta', '09:00:00', 12, 'Juliana Santos'),
-- Natação (ID 3)
(3, 'Segunda', '07:00:00', 20, 'Pedro Alves'),
(3, 'Terça', '07:00:00', 20, 'Pedro Alves'),
(3, 'Quarta', '07:00:00', 20, 'Pedro Alves'),
(3, 'Quinta', '07:00:00', 20, 'Pedro Alves'),
(3, 'Sexta', '07:00:00', 20, 'Pedro Alves'),
(3, 'Sábado', '08:00:00', 20, 'Mariana Souza'),
-- Yoga (ID 4)
(4, 'Terça', '08:00:00', 15, 'Camila Rocha'),
(4, 'Terça', '18:30:00', 15, 'Camila Rocha'),
(4, 'Quinta', '08:00:00', 15, 'Camila Rocha'),
(4, 'Quinta', '18:30:00', 15, 'Camila Rocha'),
(4, 'Sábado', '09:00:00', 15, 'Camila Rocha'),
-- Muay Thai (ID 5)
(5, 'Segunda', '19:30:00', 18, 'Roberto Lima'),
(5, 'Quarta', '19:30:00', 18, 'Roberto Lima'),
(5, 'Sexta', '19:30:00', 18, 'Roberto Lima'),
-- FitDance (ID 6)
(6, 'Terça', '19:00:00', 25, 'Fernanda Oliveira'),
(6, 'Quinta', '19:00:00', 25, 'Fernanda Oliveira'),
(6, 'Sábado', '10:00:00', 25, 'Fernanda Oliveira'),
-- Cross Training (ID 7)
(7, 'Segunda', '06:30:00', 20, 'Ricardo Pereira'),
(7, 'Quarta', '06:30:00', 20, 'Ricardo Pereira'),
(7, 'Sexta', '06:30:00', 20, 'Ricardo Pereira'),
(7, 'Terça', '18:00:00', 20, 'Ricardo Pereira'),
(7, 'Quinta', '18:00:00', 20, 'Ricardo Pereira'),
-- Spinning (ID 8)
(8, 'Segunda', '07:00:00', 18, 'Luciana Martins'),
(8, 'Segunda', '18:30:00', 18, 'Luciana Martins'),
(8, 'Quarta', '07:00:00', 18, 'Luciana Martins'),
(8, 'Quarta', '18:30:00', 18, 'Luciana Martins'),
(8, 'Sexta', '07:00:00', 18, 'Luciana Martins'),
(8, 'Sábado', '08:30:00', 18, 'Luciana Martins'),
-- Hidroginástica (ID 9)
(9, 'Terça', '09:00:00', 12, 'Beatriz Ferreira'),
(9, 'Terça', '15:00:00', 12, 'Beatriz Ferreira'),
(9, 'Quinta', '09:00:00', 12, 'Beatriz Ferreira'),
(9, 'Quinta', '15:00:00', 12, 'Beatriz Ferreira'),
(9, 'Sábado', '09:30:00', 12, 'Beatriz Ferreira');

-- Inserir história da academia
INSERT INTO configuracoes (chave, valor) VALUES (
    'historia_academia',
    'A GYM nasceu em 2026 com um propósito claro: oferecer um espaço moderno, acolhedor e acessível para quem busca mais saúde e qualidade de vida. Desde o início, a ideia foi criar uma academia diferente, com equipamentos atualizados e ambiente confortável.

Acreditamos que o exercício físico é essencial em todas as fases da vida. Por isso, a GYM foi pensada para atender diferentes públicos, com treinos variados e acompanhamento profissional.'
);
