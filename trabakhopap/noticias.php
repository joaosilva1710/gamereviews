<?php
$tituloPagina = 'Notícias';
require_once 'includes/config.php';
require_once 'includes/sessao.php';

$conn = conectar();

$noticias = $conn->query("
    SELECT n.*, u.nome AS autor
    FROM noticias n
    LEFT JOIN utilizadores u ON n.utilizador_id = u.id
    ORDER BY n.criado_em DESC
");

$conn->close();
?>
<?php include 'includes/header.php'; ?>

<div class="container">
    <div class="page-title" style="display:flex;align-items:center;justify-content:space-between;">
        <div>
            <h1>Notícias</h1>
            <p>As últimas novidades do mundo dos videojogos.</p>
        </div>
        <?php if (podePublicarNoticias()): ?>
            <a href="publicar_noticia.php" class="btn btn-primary">+ Nova Notícia</a>
        <?php endif; ?>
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
                <p><?= htmlspecialchars(substr($n['conteudo'], 0, 150)) ?>...</p>
                <span class="card-data">
                    &#128197; <?= date('d/m/Y', strtotime($n['criado_em'])) ?>
                    &nbsp;&bull;&nbsp; <?= htmlspecialchars($n['autor'] ?? 'Redação') ?>
                </span>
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
</div>

<?php include 'includes/footer.php'; ?>
