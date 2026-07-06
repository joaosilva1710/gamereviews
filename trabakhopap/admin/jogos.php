<?php
$tituloPagina = 'Gerir Jogos';
$base = '../';
require_once '../includes/config.php';
require_once '../includes/sessao.php';

requerAdmin();

$conn = conectar();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar_id'])) {
    $idEliminar = intval($_POST['eliminar_id']);
    $stmt = $conn->prepare("DELETE FROM jogos WHERE id = ?");
    $stmt->bind_param("i", $idEliminar);
    $stmt->execute();
}

$jogos = $conn->query("
    SELECT j.*, u.nome AS autor, u.verificado AS autor_verificado,
           COALESCE(AVG(a.nota),0) AS media_nota, COUNT(a.id) AS total_avaliacoes
    FROM jogos j
    LEFT JOIN utilizadores u ON j.utilizador_id = u.id
    LEFT JOIN avaliacoes a ON a.jogo_id = j.id
    GROUP BY j.id
    ORDER BY j.criado_em DESC
");

$conn->close();
?>
<?php include '../includes/header.php'; ?>

<div class="container">
    <div class="page-title">
        <h1>&#127918; Gerir Jogos</h1>
        <p>Lista de todos os jogos publicados na plataforma.</p>
    </div>

    <a href="index.php" class="btn btn-outline btn-sm" style="margin-bottom:24px;display:inline-block;">&larr; Voltar ao Painel</a>

    <?php if ($jogos->num_rows > 0): ?>
        <?php while ($j = $jogos->fetch_assoc()): ?>
        <div class="avaliacao-card" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px;">
            <div>
                <div class="autor" style="font-size:1rem;">
                    <a href="../jogo.php?id=<?= $j['id'] ?>" style="color:var(--text-primary);"><?= htmlspecialchars($j['titulo']) ?></a>
                    <?php if ($j['autor_verificado']): ?><span class="nota-badge">&#10003; Verificada</span><?php endif; ?>
                </div>
                <p style="margin-top:6px;color:var(--text-secondary);font-size:0.85rem;">
                    Por <?= htmlspecialchars($j['autor'] ?? 'Desconhecido') ?> &bull;
                    <?= htmlspecialchars($j['genero'] ?? 'Sem género') ?> &bull;
                    <?= $j['total_avaliacoes'] > 0 ? number_format($j['media_nota'],1).'/10' : 'Sem avaliações' ?> &bull;
                    <?= date('d/m/Y', strtotime($j['criado_em'])) ?>
                </p>
            </div>
            <form method="POST" action="" onsubmit="return confirm('Eliminar este jogo e todas as suas avaliações?');">
                <input type="hidden" name="eliminar_id" value="<?= $j['id'] ?>">
                <button type="submit" class="btn btn-danger btn-sm">Eliminar</button>
            </form>
        </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="empty-state"><div class="icon">&#127918;</div><p>Ainda não há jogos publicados.</p></div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
