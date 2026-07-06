<?php
require_once 'includes/config.php';
require_once 'includes/sessao.php';

$id = intval($_GET['id'] ?? 0);
if (!$id) { header("Location: noticias.php"); exit(); }

$conn = conectar();

$stmt = $conn->prepare("
    SELECT n.*, u.nome AS autor
    FROM noticias n
    LEFT JOIN utilizadores u ON n.utilizador_id = u.id
    WHERE n.id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$noticia = $stmt->get_result()->fetch_assoc();

if (!$noticia) { $conn->close(); header("Location: noticias.php"); exit(); }

$tituloPagina = $noticia['titulo'];
$erro = '';
$sucesso = '';

// Processar novo comentário
if ($_SERVER['REQUEST_METHOD'] === 'POST' && estaLogado()) {
    $comentario = trim($_POST['comentario'] ?? '');
    if (empty($comentario)) {
        $erro = 'Escreve um comentário antes de enviar.';
    } else {
        $uid = $_SESSION['utilizador_id'];
        $ins = $conn->prepare("INSERT INTO comentarios_noticias (noticia_id, utilizador_id, comentario) VALUES (?, ?, ?)");
        $ins->bind_param("iis", $id, $uid, $comentario);
        if ($ins->execute()) {
            $sucesso = true;
        } else {
            $erro = 'Erro ao publicar o comentário.';
        }
    }
}

// Buscar comentários
$comentarios = $conn->prepare("
    SELECT c.*, u.nome AS autor
    FROM comentarios_noticias c
    JOIN utilizadores u ON c.utilizador_id = u.id
    WHERE c.noticia_id = ?
    ORDER BY c.criado_em DESC
");
$comentarios->bind_param("i", $id);
$comentarios->execute();
$comentarios = $comentarios->get_result();

$conn->close();
?>
<?php include 'includes/header.php'; ?>

<div class="container" style="max-width:860px;">
    <div class="noticia-content">
        <?php if ($noticia['imagem']): ?>
            <img src="uploads/news/<?= htmlspecialchars($noticia['imagem']) ?>" alt="">
        <?php endif; ?>

        <h1><?= htmlspecialchars($noticia['titulo']) ?></h1>

        <div class="noticia-meta">
            &#128197; <?= date('d \d\e F \d\e Y', strtotime($noticia['criado_em'])) ?>
            &nbsp;&bull;&nbsp; Publicado por <strong><?= htmlspecialchars($noticia['autor'] ?? 'Redação') ?></strong>
        </div>

        <div class="noticia-text"><?= nl2br(htmlspecialchars($noticia['conteudo'])) ?></div>
    </div>

    <!-- COMENTÁRIOS -->
    <div class="section-header">
        <h2>Comentários</h2>
    </div>

    <?php if (estaLogado()): ?>
        <div style="background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius-lg);padding:24px;margin-bottom:28px;">
            <?php if ($erro): ?><div class="alerta alerta-erro"><?= htmlspecialchars($erro) ?></div><?php endif; ?>
            <?php if ($sucesso): ?><div class="alerta alerta-sucesso">Comentário publicado!</div><?php endif; ?>
            <form method="POST" action="">
                <div class="form-group" style="margin-bottom:14px;">
                    <textarea name="comentario" placeholder="Escreve o teu comentário..." style="min-height:90px;"></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Comentar</button>
            </form>
        </div>
    <?php else: ?>
        <div style="background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);padding:20px;margin-bottom:28px;text-align:center;">
            <p style="color:var(--text-secondary)"><a href="login.php">Entra na tua conta</a> para comentares esta notícia.</p>
        </div>
    <?php endif; ?>

    <?php if ($comentarios->num_rows > 0): ?>
        <?php while ($c = $comentarios->fetch_assoc()): ?>
        <div class="avaliacao-card">
            <div class="topo">
                <span class="autor"><?= htmlspecialchars($c['autor']) ?></span>
                <span class="data"><?= date('d/m/Y H:i', strtotime($c['criado_em'])) ?></span>
            </div>
            <p><?= nl2br(htmlspecialchars($c['comentario'])) ?></p>
        </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="empty-state">
            <div class="icon">&#128172;</div>
            <p>Ainda não há comentários. Sê o primeiro!</p>
        </div>
    <?php endif; ?>

    <br>
    <a href="noticias.php" class="btn btn-outline">&larr; Voltar às Notícias</a>
    <br><br>
</div>

<?php include 'includes/footer.php'; ?>
