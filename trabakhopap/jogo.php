<?php
require_once 'includes/config.php';
require_once 'includes/sessao.php';

$id = intval($_GET['id'] ?? 0);
if (!$id) { header("Location: jogos.php"); exit(); }

$conn = conectar();

// Buscar jogo
$stmt = $conn->prepare("
    SELECT j.*, u.nome AS autor, u.tipo AS autor_tipo, u.verificado AS autor_verificado,
           COALESCE(AVG(a.nota), 0) AS media_nota,
           COUNT(a.id) AS total_avaliacoes
    FROM jogos j
    LEFT JOIN utilizadores u ON j.utilizador_id = u.id
    LEFT JOIN avaliacoes a ON a.jogo_id = j.id
    WHERE j.id = ?
    GROUP BY j.id
");
$stmt->bind_param("i", $id);
$stmt->execute();
$jogo = $stmt->get_result()->fetch_assoc();

if (!$jogo) { header("Location: jogos.php"); exit(); }

$tituloPagina = $jogo['titulo'];

$erro = '';
$sucesso = '';

// Processar avaliação
if ($_SERVER['REQUEST_METHOD'] === 'POST' && estaLogado()) {
    $nota = intval($_POST['nota'] ?? 0);
    $comentario = trim($_POST['comentario'] ?? '');
    $uid = $_SESSION['utilizador_id'];

    if ($nota < 1 || $nota > 10) {
        $erro = 'Nota inválida. Escolhe entre 1 e 10.';
    } else {
        // Verificar se já avaliou
        $check = $conn->prepare("SELECT id FROM avaliacoes WHERE jogo_id = ? AND utilizador_id = ?");
        $check->bind_param("ii", $id, $uid);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $erro = 'Já avaliaste este jogo.';
        } else {
            $ins = $conn->prepare("INSERT INTO avaliacoes (jogo_id, utilizador_id, nota, comentario) VALUES (?, ?, ?, ?)");
            $ins->bind_param("iiis", $id, $uid, $nota, $comentario);
            if ($ins->execute()) {
                $sucesso = 'Avaliação publicada com sucesso!';
                // Recarregar jogo com nova média
                $stmt->execute();
                $jogo = $stmt->get_result()->fetch_assoc();
            }
        }
    }
}

// Avaliações
$avaliacoes = $conn->prepare("
    SELECT a.*, u.nome AS autor
    FROM avaliacoes a
    JOIN utilizadores u ON a.utilizador_id = u.id
    WHERE a.jogo_id = ?
    ORDER BY a.criado_em DESC
");
$avaliacoes->bind_param("i", $id);
$avaliacoes->execute();
$avaliacoes = $avaliacoes->get_result();

// Verificar se utilizador já avaliou
$jaAvaliou = false;
if (estaLogado()) {
    $c = $conn->prepare("SELECT id FROM avaliacoes WHERE jogo_id = ? AND utilizador_id = ?");
    $uid = $_SESSION['utilizador_id'];
    $c->bind_param("ii", $id, $uid);
    $c->execute();
    $jaAvaliou = $c->get_result()->num_rows > 0;
}

// Verificar se utilizador já denunciou este jogo
$jaDenunciou = false;
if (estaLogado()) {
    $cd = $conn->prepare("SELECT id FROM denuncias WHERE jogo_id = ? AND utilizador_id = ? AND estado = 'pendente'");
    $uid2 = $_SESSION['utilizador_id'];
    $cd->bind_param("ii", $id, $uid2);
    $cd->execute();
    $jaDenunciou = $cd->get_result()->num_rows > 0;
}

// Processar denúncia
$erroDenuncia = '';
$sucessoDenuncia = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['motivo']) && estaLogado()) {
    $motivo = $_POST['motivo'] ?? '';
    $descricao = trim($_POST['descricao'] ?? '');
    $motivosValidos = ['copia', 'linguagem', 'spam', 'outro'];
    $uid3 = $_SESSION['utilizador_id'];
    if (!in_array($motivo, $motivosValidos)) {
        $erroDenuncia = 'Seleciona um motivo válido.';
    } elseif ($jaDenunciou) {
        $erroDenuncia = 'Já denunciaste este jogo anteriormente.';
    } else {
        $ins = $conn->prepare("INSERT INTO denuncias (jogo_id, utilizador_id, motivo, descricao) VALUES (?, ?, ?, ?)");
        $ins->bind_param("iiss", $id, $uid3, $motivo, $descricao);
        if ($ins->execute()) {
            $sucessoDenuncia = true;
            $jaDenunciou = true;
        } else {
            $erroDenuncia = 'Erro ao enviar a denúncia.';
        }
    }
}

$conn->close();
?>
<?php include 'includes/header.php'; ?>

<div class="container">

    <!-- DETALHE DO JOGO -->
    <div class="detalhe-header">
        <div class="detalhe-img">
            <?php if ($jogo['imagem']): ?>
                <img src="uploads/games/<?= htmlspecialchars($jogo['imagem']) ?>" alt="<?= htmlspecialchars($jogo['titulo']) ?>">
            <?php else: ?>
                <div class="detalhe-img-placeholder">&#127918;</div>
            <?php endif; ?>
        </div>

        <div class="detalhe-info">
            <h1><?= htmlspecialchars($jogo['titulo']) ?> <?php if ($jogo['autor_verificado']): ?><span title="Empresa Verificada" style="color:var(--accent);font-size:1.3rem;">&#10003;</span><?php endif; ?></h1>

            <div class="detalhe-tags">
                <?php if ($jogo['genero']): ?>
                    <span class="tag">&#127918; <?= htmlspecialchars($jogo['genero']) ?></span>
                <?php endif; ?>
                <?php if ($jogo['plataforma']): ?>
                    <span class="tag">&#128187; <?= htmlspecialchars($jogo['plataforma']) ?></span>
                <?php endif; ?>
                <?php if ($jogo['desenvolvedor']): ?>
                    <span class="tag">&#128736; <?= htmlspecialchars($jogo['desenvolvedor']) ?></span>
                <?php endif; ?>
            </div>

            <?php if ($jogo['total_avaliacoes'] > 0): ?>
            <div class="nota-grande">
                <div class="numero"><?= number_format($jogo['media_nota'], 1) ?></div>
                <div class="label">/ 10<br><span style="color:var(--text-muted)"><?= $jogo['total_avaliacoes'] ?> avaliação(ões)</span></div>
            </div>
            <?php else: ?>
            <p style="color:var(--text-muted);margin-bottom:18px;">Sem avaliações ainda.</p>
            <?php endif; ?>

            <p class="detalhe-desc"><?= nl2br(htmlspecialchars($jogo['descricao'])) ?></p>

            <p style="color:var(--text-muted);font-size:0.8rem;margin-top:16px;">
                Publicado por <strong><?= htmlspecialchars($jogo['autor'] ?? 'Desconhecido') ?></strong>
                <?php if ($jogo['autor_verificado']): ?><span style="color:var(--accent);">&#10003; Verificada</span><?php endif; ?>
                em <?= date('d/m/Y', strtotime($jogo['criado_em'])) ?>
            </p>
        </div>
    </div>

    <!-- FORM DE AVALIAÇÃO -->
    <?php if (estaLogado() && !$jaAvaliou): ?>
    <div style="background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius-lg);padding:28px;margin-bottom:40px;">
        <h3 style="font-size:1.1rem;margin-bottom:20px;">&#9733; A tua Avaliação</h3>

        <?php if ($erro): ?><div class="alerta alerta-erro"><?= htmlspecialchars($erro) ?></div><?php endif; ?>
        <?php if ($sucesso): ?><div class="alerta alerta-sucesso"><?= htmlspecialchars($sucesso) ?></div><?php endif; ?>

        <?php if (!$sucesso): ?>
        <form method="POST" action="">
            <div class="form-row">
                <div class="form-group">
                    <label>Nota (1-10)</label>
                    <select name="nota" required>
                        <option value="">Seleciona...</option>
                        <?php for ($i = 10; $i >= 1; $i--): ?>
                            <option value="<?= $i ?>"><?= $i ?>/10</option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Comentário (opcional)</label>
                    <input type="text" name="comentario" placeholder="A tua opinião...">
                </div>
            </div>
            <button type="submit" class="btn btn-primary">Publicar Avaliação</button>
        </form>
        <?php endif; ?>
    </div>
    <?php elseif (!estaLogado()): ?>
    <div style="background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);padding:20px;margin-bottom:40px;text-align:center;">
        <p style="color:var(--text-secondary)"><a href="login.php">Entra na tua conta</a> para avaliares este jogo.</p>
    </div>
    <?php elseif ($jaAvaliou): ?>
    <div class="alerta alerta-sucesso" style="margin-bottom:40px;">Já avaliaste este jogo. Obrigado!</div>
    <?php endif; ?>

    <!-- AVALIAÇÕES -->
    <div class="section-header">
        <h2>Avaliações</h2>
    </div>

    <?php if ($avaliacoes->num_rows > 0): ?>
        <?php while ($av = $avaliacoes->fetch_assoc()): ?>
        <div class="avaliacao-card">
            <div class="topo">
                <div>
                    <span class="autor"><?= htmlspecialchars($av['autor']) ?></span>
                    <span class="nota-badge" style="margin-left:10px;">&#9733; <?= $av['nota'] ?>/10</span>
                </div>
                <span class="data"><?= date('d/m/Y', strtotime($av['criado_em'])) ?></span>
            </div>
            <?php if ($av['comentario']): ?>
                <p><?= nl2br(htmlspecialchars($av['comentario'])) ?></p>
            <?php else: ?>
                <p style="color:var(--text-muted);font-style:italic;">Sem comentário.</p>
            <?php endif; ?>
        </div>
        <?php endwhile; ?>
    <?php else: ?>
    <div class="empty-state">
        <div class="icon">&#128172;</div>
        <p>Ainda não há avaliações. Sê o primeiro!</p>
    </div>
    <?php endif; ?>

    <!-- DENÚNCIA -->
    <?php if (estaLogado() && !eAdmin()): ?>
    <div style="margin-top:48px;padding-top:28px;border-top:1px solid var(--border);">
        <div class="section-header">
            <h2>&#128681; Denunciar Jogo</h2>
        </div>
        <?php if ($jaDenunciou || $sucessoDenuncia): ?>
            <div class="alerta alerta-sucesso">
                Denúncia enviada. O administrador irá analisar em breve. Obrigado!
            </div>
        <?php else: ?>
            <?php if ($erroDenuncia): ?>
                <div class="alerta alerta-erro"><?= htmlspecialchars($erroDenuncia) ?></div>
            <?php endif; ?>
            <div style="background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius-lg);padding:24px;">
                <p style="color:var(--text-muted);font-size:0.88rem;margin-bottom:18px;">
                    Encontraste conteúdo inapropriado? Envia uma denúncia e o administrador irá analisar.
                </p>
                <form method="POST" action="">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Motivo *</label>
                            <select name="motivo" required>
                                <option value="">Seleciona o motivo...</option>
                                <option value="copia">Cópia / Plágio</option>
                                <option value="linguagem">Linguagem Inadequada</option>
                                <option value="spam">Spam / Publicidade Enganosa</option>
                                <option value="outro">Outro</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Descrição (opcional)</label>
                            <input type="text" name="descricao" placeholder="Descreve brevemente o problema...">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-sm" style="background:rgba(231,76,60,0.15);color:#e74c3c;border:1px solid rgba(231,76,60,0.3);">
                        &#128681; Enviar Denúncia
                    </button>
                </form>
            </div>
        <?php endif; ?>
    </div>
    <?php elseif (!estaLogado()): ?>
    <div style="margin-top:48px;padding-top:28px;border-top:1px solid var(--border);text-align:center;">
        <p style="color:var(--text-muted);font-size:0.85rem;">
            <a href="login.php">Entra na tua conta</a> para poderes denunciar este jogo.
        </p>
    </div>
    <?php endif; ?>

    <br>
    <a href="jogos.php" class="btn btn-outline">&larr; Voltar aos Jogos</a>
    <br><br>

</div>

<?php include 'includes/footer.php'; ?>
