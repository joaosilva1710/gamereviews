<?php
$tituloPagina = 'Gerir Notícias';
$base = '../';
require_once '../includes/config.php';
require_once '../includes/sessao.php';

requerAdmin();

$conn = conectar();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar_id'])) {
    $idEliminar = intval($_POST['eliminar_id']);
    $stmt = $conn->prepare("DELETE FROM noticias WHERE id = ?");
    $stmt->bind_param("i", $idEliminar);
    $stmt->execute();
}

$noticias = $conn->query("
    SELECT n.*, u.nome AS autor,
        (SELECT COUNT(*) FROM comentarios_noticias WHERE noticia_id = n.id) AS total_comentarios
    FROM noticias n
    LEFT JOIN utilizadores u ON n.utilizador_id = u.id
    ORDER BY n.criado_em DESC
");

$conn->close();
?>
<?php include '../includes/header.php'; ?>

<div class="container">
    <div class="page-title">
        <h1>&#128240; Gerir Notícias</h1>
        <p>Lista de todas as notícias publicadas na plataforma.</p>
    </div>

    <a href="index.php" class="btn btn-outline btn-sm" style="margin-bottom:24px;display:inline-block;">&larr; Voltar ao Painel</a>

    <?php if ($noticias->num_rows > 0): ?>
        <?php while ($n = $noticias->fetch_assoc()): ?>
        <div class="avaliacao-card" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px;">
            <div>
                <div class="autor" style="font-size:1rem;">
                    <a href="../noticia.php?id=<?= $n['id'] ?>" style="color:var(--text-primary);"><?= htmlspecialchars($n['titulo']) ?></a>
                </div>
                <p style="margin-top:6px;color:var(--text-secondary);font-size:0.85rem;">
                    Por <?= htmlspecialchars($n['autor'] ?? 'Redação') ?> &bull;
                    <?= $n['total_comentarios'] ?> comentário(s) &bull;
                    <?= date('d/m/Y', strtotime($n['criado_em'])) ?>
                </p>
            </div>
            <form method="POST" action="" onsubmit="return confirm('Eliminar esta notícia e todos os comentários?');">
                <input type="hidden" name="eliminar_id" value="<?= $n['id'] ?>">
                <button type="submit" class="btn btn-danger btn-sm">Eliminar</button>
            </form>
        </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="empty-state"><div class="icon">&#128240;</div><p>Ainda não há notícias publicadas.</p></div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
