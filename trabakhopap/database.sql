-- ============================================
-- GameReviews - Base de Dados
-- Importar no phpMyAdmin
-- ============================================

CREATE DATABASE IF NOT EXISTS gamereviews CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE gamereviews;

-- Tabela de utilizadores
CREATE TABLE utilizadores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    tipo ENUM('admin', 'empresa', 'utilizador') DEFAULT 'utilizador',
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de jogos
CREATE TABLE jogos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(200) NOT NULL,
    descricao TEXT NOT NULL,
    genero VARCHAR(100),
    plataforma VARCHAR(100),
    desenvolvedor VARCHAR(150),
    imagem VARCHAR(255),
    utilizador_id INT,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilizador_id) REFERENCES utilizadores(id) ON DELETE SET NULL
);

-- Tabela de avaliações
CREATE TABLE avaliacoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    jogo_id INT NOT NULL,
    utilizador_id INT NOT NULL,
    nota INT CHECK (nota >= 1 AND nota <= 10),
    comentario TEXT,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (jogo_id) REFERENCES jogos(id) ON DELETE CASCADE,
    FOREIGN KEY (utilizador_id) REFERENCES utilizadores(id) ON DELETE CASCADE,
    UNIQUE KEY unico_voto (jogo_id, utilizador_id)
);

-- Tabela de notícias
CREATE TABLE noticias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(250) NOT NULL,
    conteudo TEXT NOT NULL,
    imagem VARCHAR(255),
    utilizador_id INT,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilizador_id) REFERENCES utilizadores(id) ON DELETE SET NULL
);

-- Utilizador admin de exemplo (password: admin123)
INSERT INTO utilizadores (nome, email, password, tipo) VALUES
('Administrador', 'admin@gamereviews.pt', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');
-- Nota: A password acima é o hash de "password" gerado pelo PHP password_hash()
-- Para usar "admin123" execute no PHP: echo password_hash('admin123', PASSWORD_DEFAULT);
