<?php
// ============================================
// Configuração da Base de Dados
// ============================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');        // Alterar se necessário
define('DB_PASS', '');            // Alterar se necessário
define('DB_NAME', 'gamereviews');

// Cria a base de dados e tabelas automaticamente se não existirem
function iniciarBaseDados() {
    // Liga SEM especificar base de dados
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS);
    if ($conn->connect_error) {
        die("Erro na ligação ao MySQL: " . $conn->connect_error);
    }
    $conn->set_charset("utf8mb4");

    // Criar base de dados
    $conn->query("CREATE DATABASE IF NOT EXISTS " . DB_NAME . " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $conn->select_db(DB_NAME);

    // Tabela utilizadores
    $conn->query("CREATE TABLE IF NOT EXISTS utilizadores (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nome VARCHAR(100) NOT NULL,
        email VARCHAR(150) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        tipo ENUM('admin','empresa','utilizador') DEFAULT 'utilizador',
        verificado TINYINT(1) NOT NULL DEFAULT 0,
        criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Migração: garantir que a coluna 'verificado' existe em bases já criadas antes
    $colExiste = $conn->query("SHOW COLUMNS FROM utilizadores LIKE 'verificado'");
    if ($colExiste && $colExiste->num_rows === 0) {
        $conn->query("ALTER TABLE utilizadores ADD COLUMN verificado TINYINT(1) NOT NULL DEFAULT 0 AFTER tipo");
    }
    // Admins ficam sempre verificados automaticamente
    $conn->query("UPDATE utilizadores SET verificado = 1 WHERE tipo = 'admin'");

    // Tabela jogos
    $conn->query("CREATE TABLE IF NOT EXISTS jogos (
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
    )");

    // Tabela avaliacoes (avaliação + comentário dos jogos)
    $conn->query("CREATE TABLE IF NOT EXISTS avaliacoes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        jogo_id INT NOT NULL,
        utilizador_id INT NOT NULL,
        nota INT CHECK (nota >= 1 AND nota <= 10),
        comentario TEXT,
        criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (jogo_id) REFERENCES jogos(id) ON DELETE CASCADE,
        FOREIGN KEY (utilizador_id) REFERENCES utilizadores(id) ON DELETE CASCADE,
        UNIQUE KEY unico_voto (jogo_id, utilizador_id)
    )");

    // Tabela noticias
    $conn->query("CREATE TABLE IF NOT EXISTS noticias (
        id INT AUTO_INCREMENT PRIMARY KEY,
        titulo VARCHAR(250) NOT NULL,
        conteudo TEXT NOT NULL,
        imagem VARCHAR(255),
        utilizador_id INT,
        criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (utilizador_id) REFERENCES utilizadores(id) ON DELETE SET NULL
    )");

    // Tabela comentarios_noticias (comentários nas notícias)
    $conn->query("CREATE TABLE IF NOT EXISTS comentarios_noticias (
        id INT AUTO_INCREMENT PRIMARY KEY,
        noticia_id INT NOT NULL,
        utilizador_id INT NOT NULL,
        comentario TEXT NOT NULL,
        criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (noticia_id) REFERENCES noticias(id) ON DELETE CASCADE,
        FOREIGN KEY (utilizador_id) REFERENCES utilizadores(id) ON DELETE CASCADE
    )");

    // Tabela denuncias
    $conn->query("CREATE TABLE IF NOT EXISTS denuncias (
        id INT AUTO_INCREMENT PRIMARY KEY,
        jogo_id INT NOT NULL,
        utilizador_id INT NOT NULL,
        motivo ENUM('copia','linguagem','spam','outro') NOT NULL,
        descricao TEXT,
        estado ENUM('pendente','resolvida') DEFAULT 'pendente',
        criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (jogo_id) REFERENCES jogos(id) ON DELETE CASCADE,
        FOREIGN KEY (utilizador_id) REFERENCES utilizadores(id) ON DELETE CASCADE
    )");

    $conn->close();
}

// Executar instalação automática
iniciarBaseDados();

function conectar() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        die("Erro na ligação: " . $conn->connect_error);
    }
    $conn->set_charset("utf8mb4");
    return $conn;
}
?>
