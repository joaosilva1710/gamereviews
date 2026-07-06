<?php
$tituloPagina = 'Jogos';
require_once 'includes/config.php';
require_once 'includes/sessao.php';

$conn = conectar();

$pesquisa = trim($_GET['q'] ?? '');
$genero = trim($_GET['genero'] ?? '');

$where = [];
$params = [];
$tipos = '';

if ($pesquisa) {
    $where[] = "(j.titulo LIKE ? OR j.descricao LIKE ? OR j.desenvolvedor LIKE ?)";
    $like = "%$pesquisa%";
    $params[] = $like; $params[] = $like; $params[] = $like;
    $tipos .= 'sss';
}
if ($genero) {
    $where[] = "j.genero = ?";
    $params[] = $genero;
    $tipos .= 's';
}

$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$sql = "
    SELECT j.*, u.nome AS autor, u.tipo AS autor_tipo, u.verificado AS autor_verificado,
           COALESCE(AVG(a.nota), 0) AS media_nota,
           COUNT(a.id) AS total_avaliacoes
    FROM jogos j
    LEFT JOIN utilizadores u ON j.utilizador_id = u.id
    LEFT JOIN avaliacoes a ON a.jogo_id = j.id
    $whereSQL
    GROUP BY j.id
    ORDER BY (u.verificado = 1) DESC, j.criado_em DESC
";

if ($params) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($tipos, ...$params);
    $stmt->execute();
    $resultado = $stmt->get_result();
} else {
    $resultado = $conn->query($sql);
}

// Separar jogos em destaque (empresas verificadas) dos restantes
$jogosDestaque = [];
$jogosNormais = [];
while ($j = $resultado->fetch_assoc()) {
    if ($j['autor_verificado']) {
        $jogosDestaque[] = $j;
    } else {
        $jogosNormais[] = $j;
    }
}
$totalJogos = count($jogosDestaque) + count($jogosNormais);

// Géneros disponíveis
$generosRes = $conn->query("SELECT DISTINCT genero FROM jogos WHERE genero IS NOT NULL AND genero != '' ORDER BY genero");

$conn->close();

// Função auxiliar para imprimir um card de jogo
function imprimirCardJogo($j) {
    ?>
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
    <?php
}
?>
<?php include 'includes/header.php'; ?>

<div class="container">
    <div class="page-title">
        <h1>Jogos</h1>
        <p>Explora e avalia os jogos publicados pela comunidade.</p>
    </div>

    <!-- Filtros -->
    <form method="GET" action="" style="margin-bottom:32px; display:flex; gap:12px; flex-wrap:wrap;">
        <input type="text" name="q" placeholder="&#128269; Pesquisar jogos..." value="<?= htmlspecialchars($pesquisa) ?>"
               style="background:var(--bg-card);border:1px solid var(--border-light);border-radius:var(--radius);color:var(--text-primary);padding:10px 14px;font-family:inherit;font-size:0.9rem;flex:1;min-width:200px;outline:none;">
        <select name="genero" style="background:var(--bg-card);border:1px solid var(--border-light);border-radius:var(--radius);color:var(--text-secondary);padding:10px 14px;font-family:inherit;font-size:0.9rem;outline:none;">
            <option value="">Todos os géneros</option>
            <?php while ($g = $generosRes->fetch_assoc()): ?>
                <option value="<?= htmlspecialchars($g['genero']) ?>" <?= $genero === $g['genero'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($g['genero']) ?>
                </option>
            <?php endwhile; ?>
        </select>
        <button type="submit" class="btn btn-primary">Filtrar</button>
        <?php if ($pesquisa || $genero): ?>
            <a href="jogos.php" class="btn btn-outline">Limpar</a>
        <?php endif; ?>
    </form>

    <?php if ($totalJogos > 0): ?>

        <?php if (count($jogosDestaque) > 0): ?>
        <div class="section-header" style="margin-top:0;">
            <h2>&#11088; Jogos em Destaque <span style="color:var(--text-muted);font-weight:400;font-size:0.85rem;">— Empresas Verificadas</span></h2>
        </div>
        <div class="grid-jogos" style="margin-bottom:48px;">
            <?php foreach ($jogosDestaque as $j) imprimirCardJogo($j); ?>
        </div>
        <?php endif; ?>

        <?php if (count($jogosNormais) > 0): ?>
        <div class="section-header">
            <h2>Outros Jogos</h2>
        </div>
        <div class="grid-jogos">
            <?php foreach ($jogosNormais as $j) imprimirCardJogo($j); ?>
        </div>
        <?php endif; ?>

    <?php else: ?>
    <div class="empty-state">
        <div class="icon">&#127918;</div>
        <p>Nenhum jogo encontrado<?= $pesquisa ? " para \"$pesquisa\"" : '' ?>.</p>
    </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
