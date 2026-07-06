<?php
$tituloPagina = 'Gerir Utilizadores';
$base = '../';
require_once '../includes/config.php';
require_once '../includes/sessao.php';

requerAdmin();

$conn = conectar();

$erro = '';

// Ação: eliminar utilizador
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar_id'])) {
    $idEliminar = intval($_POST['eliminar_id']);
    if ($idEliminar === intval($_SESSION['utilizador_id'])) {
        $erro = 'Não podes eliminar a tua própria conta de admin.';
    } else {
        $stmt = $conn->prepare("DELETE FROM utilizadores WHERE id = ?");
        $stmt->bind_param("i", $idEliminar);
        $stmt->execute();
    }
}

$utilizadores = $conn->query("SELECT * FROM utilizadores ORDER BY criado_em DESC");

$conn->close();
?>
<?php include '../includes/header.php'; ?>

<div class="container">
    <div class="page-title">
        <h1>&#128100; Gerir Utilizadores</h1>
        <p>Lista de todas as contas registadas na plataforma.</p>
    </div>

    <a href="index.php" class="btn btn-outline btn-sm" style="margin-bottom:24px;display:inline-block;">&larr; Voltar ao Painel</a>

    <?php if ($erro): ?><div class="alerta alerta-erro"><?= htmlspecialchars($erro) ?></div><?php endif; ?>

    <?php while ($u = $utilizadores->fetch_assoc()): ?>
    <div class="avaliacao-card" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px;">
        <div>
            <div class="autor" style="font-size:1rem;">
                <?= htmlspecialchars($u['nome']) ?>
                <?php
                $corTipo = $u['tipo'] === 'admin' ? 'var(--accent)' : 'var(--text-secondary)';
                ?>
                <span class="genero-tag" style="color:<?= $corTipo ?>;"><?= ucfirst($u['tipo']) ?></span>
                <?php if ($u['tipo'] === 'empresa' && $u['verificado']): ?>
                    <span class="nota-badge">&#10003; Verificada</span>
                <?php endif; ?>
            </div>
            <p style="margin-top:6px;color:var(--text-secondary);font-size:0.85rem;">
                <?= htmlspecialchars($u['email']) ?> &bull; Registado em <?= date('d/m/Y', strtotime($u['criado_em'])) ?>
            </p>
        </div>
        <?php if ($u['id'] !== intval($_SESSION['utilizador_id'])): ?>
        <form method="POST" action="" onsubmit="return confirm('Tens a certeza que queres eliminar esta conta? Esta ação é irreversível.');">
            <input type="hidden" name="eliminar_id" value="<?= $u['id'] ?>">
            <button type="submit" class="btn btn-danger btn-sm">Eliminar</button>
        </form>
        <?php else: ?>
        <span style="color:var(--text-muted);font-size:0.8rem;">A tua conta</span>
        <?php endif; ?>
    </div>
    <?php endwhile; ?>
</div>

<?php include '../includes/footer.php'; ?>
