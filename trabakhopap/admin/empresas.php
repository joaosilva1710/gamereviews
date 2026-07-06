<?php
$tituloPagina = 'Gerir Empresas';
$base = '../';
require_once '../includes/config.php';
require_once '../includes/sessao.php';

requerAdmin();

$conn = conectar();

// Ação: verificar / desverificar
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $empresaId = intval($_POST['empresa_id'] ?? 0);
    $acao = $_POST['acao'] ?? '';

    if ($empresaId && in_array($acao, ['verificar', 'desverificar'])) {
        $novoValor = $acao === 'verificar' ? 1 : 0;
        $stmt = $conn->prepare("UPDATE utilizadores SET verificado = ? WHERE id = ? AND tipo = 'empresa'");
        $stmt->bind_param("ii", $novoValor, $empresaId);
        $stmt->execute();
    }
}

$empresas = $conn->query("
    SELECT u.*,
        (SELECT COUNT(*) FROM jogos WHERE utilizador_id = u.id) AS total_jogos,
        (SELECT COUNT(*) FROM noticias WHERE utilizador_id = u.id) AS total_noticias
    FROM utilizadores u
    WHERE u.tipo = 'empresa'
    ORDER BY u.verificado ASC, u.criado_em DESC
");

$conn->close();
?>
<?php include '../includes/header.php'; ?>

<div class="container">
    <div class="page-title">
        <h1>&#127970; Gerir Empresas</h1>
        <p>Verifica contas de empresas para que possam publicar notícias e ter jogos em destaque.</p>
    </div>

    <a href="index.php" class="btn btn-outline btn-sm" style="margin-bottom:24px;display:inline-block;">&larr; Voltar ao Painel</a>

    <?php if ($empresas->num_rows > 0): ?>
        <?php while ($e = $empresas->fetch_assoc()): ?>
        <div class="avaliacao-card" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px;">
            <div>
                <div class="autor" style="font-size:1rem;">
                    <?= htmlspecialchars($e['nome']) ?>
                    <?php if ($e['verificado']): ?>
                        <span class="nota-badge">&#10003; Verificada</span>
                    <?php else: ?>
                        <span class="genero-tag" style="color:var(--text-muted);">Não verificada</span>
                    <?php endif; ?>
                </div>
                <p style="margin-top:6px;color:var(--text-secondary);font-size:0.85rem;">
                    <?= htmlspecialchars($e['email']) ?> &bull;
                    <?= $e['total_jogos'] ?> jogo(s) &bull; <?= $e['total_noticias'] ?> notícia(s) &bull;
                    Registada em <?= date('d/m/Y', strtotime($e['criado_em'])) ?>
                </p>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="empresa_id" value="<?= $e['id'] ?>">
                <?php if ($e['verificado']): ?>
                    <input type="hidden" name="acao" value="desverificar">
                    <button type="submit" class="btn btn-outline btn-sm">Remover Verificação</button>
                <?php else: ?>
                    <input type="hidden" name="acao" value="verificar">
                    <button type="submit" class="btn btn-primary btn-sm">Verificar Empresa</button>
                <?php endif; ?>
            </form>
        </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="empty-state">
            <div class="icon">&#127970;</div>
            <p>Ainda não há contas de empresa registadas.</p>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
