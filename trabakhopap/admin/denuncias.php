<?php
$tituloPagina = 'Denúncias';
$base = '../';
require_once '../includes/config.php';
require_once '../includes/sessao.php';

requerAdmin();

$conn = conectar();

$erro = '';
$sucesso = '';

// Ações
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $denunciaId = intval($_POST['denuncia_id'] ?? 0);
    $acao = $_POST['acao'] ?? '';

    if ($denunciaId && $acao === 'resolver') {
        $stmt = $conn->prepare("UPDATE denuncias SET estado = 'resolvida' WHERE id = ?");
        $stmt->bind_param("i", $denunciaId);
        $stmt->execute();
        $sucesso = 'Denúncia marcada como resolvida.';
    }

    if ($denunciaId && $acao === 'eliminar_jogo') {
        // Buscar jogo_id primeiro
        $s = $conn->prepare("SELECT jogo_id FROM denuncias WHERE id = ?");
        $s->bind_param("i", $denunciaId);
        $s->execute();
        $row = $s->get_result()->fetch_assoc();
        if ($row) {
            $conn->prepare("DELETE FROM jogos WHERE id = ?")->execute() || null;
            $del = $conn->prepare("DELETE FROM jogos WHERE id = ?");
            $del->bind_param("i", $row['jogo_id']);
            $del->execute();
        }
        $sucesso = 'Jogo eliminado e denúncia resolvida automaticamente.';
    }
}

// Filtro por estado
$filtro = $_GET['estado'] ?? 'pendente';
if (!in_array($filtro, ['pendente', 'resolvida', 'todas'])) $filtro = 'pendente';

$whereEstado = $filtro === 'todas' ? '' : "WHERE d.estado = '$filtro'";

$denuncias = $conn->query("
    SELECT d.*,
           j.titulo AS jogo_titulo, j.id AS jogo_id_real,
           u.nome AS denunciante
    FROM denuncias d
    LEFT JOIN jogos j ON d.jogo_id = j.id
    LEFT JOIN utilizadores u ON d.utilizador_id = u.id
    $whereEstado
    ORDER BY d.estado ASC, d.criado_em DESC
");

$totalPendentes = $conn->query("SELECT COUNT(*) AS t FROM denuncias WHERE estado='pendente'")->fetch_assoc()['t'];
$totalResolvidas = $conn->query("SELECT COUNT(*) AS t FROM denuncias WHERE estado='resolvida'")->fetch_assoc()['t'];

$conn->close();

$motivoLabel = [
    'copia'     => '📋 Cópia / Plágio',
    'linguagem' => '🤬 Linguagem Inadequada',
    'spam'      => '📢 Spam / Pub. Enganosa',
    'outro'     => '❓ Outro',
];
?>
<?php include '../includes/header.php'; ?>

<div class="container">
    <div class="page-title">
        <h1>&#128681; Denúncias</h1>
        <p>Analisa as denúncias enviadas pelos utilizadores sobre jogos publicados.</p>
    </div>

    <a href="index.php" class="btn btn-outline btn-sm" style="margin-bottom:24px;display:inline-block;">&larr; Voltar ao Painel</a>

    <?php if ($sucesso): ?>
        <div class="alerta alerta-sucesso" style="margin-bottom:20px;"><?= htmlspecialchars($sucesso) ?></div>
    <?php endif; ?>

    <!-- STATS + FILTROS -->
    <div style="display:flex;align-items:center;gap:12px;margin-bottom:28px;flex-wrap:wrap;">
        <a href="?estado=pendente" class="btn btn-sm <?= $filtro === 'pendente' ? 'btn-primary' : 'btn-outline' ?>">
            &#128681; Pendentes
            <?php if ($totalPendentes > 0): ?>
                <span style="background:rgba(231,76,60,0.25);color:#e74c3c;padding:1px 7px;border-radius:10px;margin-left:6px;font-size:0.78rem;"><?= $totalPendentes ?></span>
            <?php endif; ?>
        </a>
        <a href="?estado=resolvida" class="btn btn-sm <?= $filtro === 'resolvida' ? 'btn-primary' : 'btn-outline' ?>">
            &#10003; Resolvidas <span style="color:var(--text-muted);margin-left:4px;"><?= $totalResolvidas ?></span>
        </a>
        <a href="?estado=todas" class="btn btn-sm <?= $filtro === 'todas' ? 'btn-primary' : 'btn-outline' ?>">Todas</a>
    </div>

    <!-- LISTA DE DENÚNCIAS -->
    <?php if ($denuncias->num_rows > 0): ?>
        <?php while ($d = $denuncias->fetch_assoc()): ?>
        <div class="avaliacao-card" style="margin-bottom:16px;<?= $d['estado'] === 'resolvida' ? 'opacity:0.6;' : '' ?>">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;">

                <!-- INFO DA DENÚNCIA -->
                <div style="flex:1;min-width:240px;">
                    <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px;flex-wrap:wrap;">
                        <!-- Badge estado -->
                        <?php if ($d['estado'] === 'pendente'): ?>
                            <span style="background:rgba(231,76,60,0.15);color:#e74c3c;padding:3px 12px;border-radius:20px;font-size:0.78rem;font-weight:700;">&#128681; Pendente</span>
                        <?php else: ?>
                            <span style="background:rgba(46,204,113,0.12);color:#2ecc71;padding:3px 12px;border-radius:20px;font-size:0.78rem;font-weight:700;">&#10003; Resolvida</span>
                        <?php endif; ?>
                        <!-- Badge motivo -->
                        <span class="genero-tag"><?= $motivoLabel[$d['motivo']] ?? $d['motivo'] ?></span>
                    </div>

                    <div style="font-size:0.9rem;margin-bottom:6px;">
                        Jogo:
                        <?php if ($d['jogo_titulo']): ?>
                            <a href="../jogo.php?id=<?= $d['jogo_id'] ?>" style="color:var(--text-primary);font-weight:600;">
                                <?= htmlspecialchars($d['jogo_titulo']) ?>
                            </a>
                        <?php else: ?>
                            <em style="color:var(--text-muted);">Jogo eliminado</em>
                        <?php endif; ?>
                    </div>

                    <div style="font-size:0.82rem;color:var(--text-muted);margin-bottom:8px;">
                        Denunciado por <strong><?= htmlspecialchars($d['denunciante'] ?? 'Utilizador eliminado') ?></strong>
                        &bull; <?= date('d/m/Y \à\s H:i', strtotime($d['criado_em'])) ?>
                    </div>

                    <?php if ($d['descricao']): ?>
                        <div style="background:var(--bg-secondary);border-radius:var(--radius);padding:10px 14px;font-size:0.85rem;color:var(--text-secondary);">
                            "<?= htmlspecialchars($d['descricao']) ?>"
                        </div>
                    <?php endif; ?>
                </div>

                <!-- AÇÕES -->
                <?php if ($d['estado'] === 'pendente'): ?>
                <div style="display:flex;flex-direction:column;gap:8px;min-width:160px;">
                    <!-- Marcar como resolvida -->
                    <form method="POST" action="">
                        <input type="hidden" name="denuncia_id" value="<?= $d['id'] ?>">
                        <input type="hidden" name="acao" value="resolver">
                        <button type="submit" class="btn btn-outline btn-sm" style="width:100%;">
                            &#10003; Marcar Resolvida
                        </button>
                    </form>
                    <!-- Eliminar jogo -->
                    <?php if ($d['jogo_titulo']): ?>
                    <form method="POST" action="" onsubmit="return confirm('Tens a certeza que queres eliminar o jogo \'<?= htmlspecialchars(addslashes($d['jogo_titulo'])) ?>\'? Esta ação é irreversível.');">
                        <input type="hidden" name="denuncia_id" value="<?= $d['id'] ?>">
                        <input type="hidden" name="acao" value="eliminar_jogo">
                        <button type="submit" class="btn btn-danger btn-sm" style="width:100%;">
                            &#128465; Eliminar Jogo
                        </button>
                    </form>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

            </div>
        </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="empty-state">
            <div class="icon">&#128681;</div>
            <p>
                <?php if ($filtro === 'pendente'): ?>
                    Não há denúncias pendentes. Tudo limpo!
                <?php elseif ($filtro === 'resolvida'): ?>
                    Ainda não há denúncias resolvidas.
                <?php else: ?>
                    Ainda não há denúncias na plataforma.
                <?php endif; ?>
            </p>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
