<?php
$tituloPagina = 'Início';
require_once 'includes/config.php';
require_once 'includes/sessao.php';

$conn = conectar();

// Últimos 6 jogos — jogos de empresas verificadas aparecem primeiro
$jogos = $conn->query("
    SELECT j.*, u.nome AS autor, u.tipo AS autor_tipo, u.verificado AS autor_verificado,
           COALESCE(AVG(a.nota), 0) AS media_nota,
           COUNT(a.id) AS total_avaliacoes
    FROM jogos j
    LEFT JOIN utilizadores u ON j.utilizador_id = u.id
    LEFT JOIN avaliacoes a ON a.jogo_id = j.id
    GROUP BY j.id
    ORDER BY (u.verificado = 1) DESC, j.criado_em DESC
    LIMIT 6
");

// Últimas 3 notícias
$noticias = $conn->query("
    SELECT n.*, u.nome AS autor
    FROM noticias n
    LEFT JOIN utilizadores u ON n.utilizador_id = u.id
    ORDER BY n.criado_em DESC
    LIMIT 3
");

// Stats
$totalJogos = $conn->query("SELECT COUNT(*) AS t FROM jogos")->fetch_assoc()['t'];
$totalNoticias = $conn->query("SELECT COUNT(*) AS t FROM noticias")->fetch_assoc()['t'];
$totalUtilizadores = $conn->query("SELECT COUNT(*) AS t FROM utilizadores")->fetch_assoc()['t'];
$totalAvaliacoes = $conn->query("SELECT COUNT(*) AS t FROM avaliacoes")->fetch_assoc()['t'];

$conn->close();
?>
<?php include 'includes/header.php'; ?>

<!-- HERO -->
<section class="hero">
    <div class="container">
        <div class="hero-badge">Plataforma de Avaliações</div>
        <h1>Descobre e avalia<br><span>os melhores jogos</span></h1>
        <p>Publica jogos, partilha opiniões e acompanha as últimas notícias da indústria.</p>
        <div class="hero-btns">
            <a href="jogos.php" class="btn btn-primary">Ver Jogos</a>
            <a href="noticias.php" class="btn btn-outline">Notícias</a>
        </div>
    </div>
</section>

<div class="container">

    <!-- STATS -->
    <div class="stats-bar">
        <div class="stat">
            <div class="numero"><?= $totalJogos ?></div>
            <div class="label">Jogos</div>
        </div>
        <div class="stat">
            <div class="numero"><?= $totalAvaliacoes ?></div>
            <div class="label">Avaliações</div>
        </div>
        <div class="stat">
            <div class="numero"><?= $totalNoticias ?></div>
            <div class="label">Notícias</div>
        </div>
        <div class="stat">
            <div class="numero"><?= $totalUtilizadores ?></div>
            <div class="label">Utilizadores</div>
        </div>
    </div>

    <!-- JOGOS EM DESTAQUE -->
    <section>
        <div class="section-header">
            <h2>Jogos em Destaque</h2>
            <a href="jogos.php" class="btn btn-outline btn-sm">Ver Todos</a>
        </div>

        <?php if ($jogos->num_rows > 0): ?>
        <div class="grid-jogos">
            <?php while ($j = $jogos->fetch_assoc()): ?>
            <a href="jogo.php?id=<?= $j['id'] ?>" class="card-jogo" style="text-decoration:none;">
                <?php if ($j['imagem']): ?>
                    <img src="uploads/games/<?= htmlspecialchars($j['imagem']) ?>" alt="<?= htmlspecialchars($j['titulo']) ?>">
                <?php else: ?>
                    <div class="card-jogo-img-placeholder">&#127918;</div>
                <?php endif; ?>
                <div class="card-jogo-body">
                    <h3><?= htmlspecialchars($j['titulo']) ?> <?php if ($j['autor_verificado']): ?><span title="Empresa Verificada" style="color:var(--accent);">&#10003;</span><?php endif; ?></h3>
                    <p><?= htmlspecialchars($j['descricao']) ?></p>
                    <div class="card-meta">
                        <span class="genero-tag"><?= htmlspecialchars($j['genero'] ?? 'Geral') ?></span>
                        <?php if ($j['total_avaliacoes'] > 0): ?>
                            <span class="nota-badge">&#9733; <?= number_format($j['media_nota'], 1) ?>/10</span>
                        <?php else: ?>
                            <span style="color:var(--text-muted);font-size:0.78rem;">Sem avaliações</span>
                        <?php endif; ?>
                    </div>
                </div>
            </a>
            <?php endwhile; ?>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <div class="icon">&#127918;</div>
            <p>Ainda não há jogos publicados.<br>
            <?php if (podePublicarJogos()): ?>
                <a href="publicar_jogo.php">Publica o primeiro!</a>
            <?php else: ?>
                <a href="registo.php">Regista-te</a> para publicares.
            <?php endif; ?>
            </p>
        </div>
        <?php endif; ?>
    </section>

    <br><br>

    <!-- ÚLTIMAS NOTÍCIAS -->
    <section>
        <div class="section-header">
            <h2>Últimas Notícias</h2>
            <a href="noticias.php" class="btn btn-outline btn-sm">Ver Todas</a>
        </div>

        <?php if ($noticias->num_rows > 0): ?>
        <div class="grid-noticias">
            <?php while ($n = $noticias->fetch_assoc()): ?>
            <a href="noticia.php?id=<?= $n['id'] ?>" class="card-noticia" style="text-decoration:none;">
                <?php if ($n['imagem']): ?>
                    <img src="uploads/news/<?= htmlspecialchars($n['imagem']) ?>" alt="">
                <?php else: ?>
                    <div class="card-noticia-img-placeholder">&#128240;</div>
                <?php endif; ?>
                <div class="card-noticia-body">
                    <h3><?= htmlspecialchars($n['titulo']) ?></h3>
                    <p><?= htmlspecialchars(substr($n['conteudo'], 0, 120)) ?>...</p>
                    <span class="card-data"><?= date('d/m/Y', strtotime($n['criado_em'])) ?> &bull; <?= htmlspecialchars($n['autor'] ?? 'Redação') ?></span>
                </div>
            </a>
            <?php endwhile; ?>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <div class="icon">&#128240;</div>
            <p>Ainda não há notícias publicadas.</p>
        </div>
        <?php endif; ?>
    </section>

</div>

<?php include 'includes/footer.php'; ?>
