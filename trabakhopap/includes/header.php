<?php
require_once __DIR__ . '/sessao.php';
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($tituloPagina) ? $tituloPagina . ' | ' : '' ?>GameReviews</title>
    <link rel="stylesheet" href="<?= $base ?? '' ?>assets/css/estilo.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>

<header class="header">
    <div class="container">
        <a href="<?= $base ?? '' ?>index.php" class="logo">
            <span class="logo-icon">&#9679;</span> GameReviews
        </a>
        <nav class="nav">
            <a href="<?= $base ?? '' ?>index.php">Início</a>
            <a href="<?= $base ?? '' ?>jogos.php">Jogos</a>
            <a href="<?= $base ?? '' ?>noticias.php">Notícias</a>
            <?php if (estaLogado()): ?>
                <?php if (podePublicarJogos()): ?>
                    <a href="<?= $base ?? '' ?>publicar_jogo.php">Publicar Jogo</a>
                <?php endif; ?>
                <?php if (podePublicarNoticias()): ?>
                    <a href="<?= $base ?? '' ?>publicar_noticia.php">Publicar Notícia</a>
                <?php endif; ?>
                <?php if (eAdmin()): ?>
                    <a href="<?= $base ?? '' ?>admin/index.php">Admin</a>
                <?php endif; ?>
                <a href="<?= $base ?? '' ?>logout.php" class="btn-nav">Sair</a>
            <?php else: ?>
                <a href="<?= $base ?? '' ?>login.php">Entrar</a>
                <a href="<?= $base ?? '' ?>registo.php" class="btn-nav">Registar</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="main-content">
