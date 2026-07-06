<?php
$tituloPagina = 'Painel Admin';
$base = '../';
require_once '../includes/config.php';
require_once '../includes/sessao.php';

requerAdmin();

$conn = conectar();

$totalUtilizadores = $conn->query("SELECT COUNT(*) AS t FROM utilizadores")->fetch_assoc()['t'];
$totalEmpresas = $conn->query("SELECT COUNT(*) AS t FROM utilizadores WHERE tipo='empresa'")->fetch_assoc()['t'];
$totalVerificadas = $conn->query("SELECT COUNT(*) AS t FROM utilizadores WHERE tipo='empresa' AND verificado=1")->fetch_assoc()['t'];
$totalJogos = $conn->query("SELECT COUNT(*) AS t FROM jogos")->fetch_assoc()['t'];
$totalNoticias = $conn->query("SELECT COUNT(*) AS t FROM noticias")->fetch_assoc()['t'];
$totalAvaliacoes = $conn->query("SELECT COUNT(*) AS t FROM avaliacoes")->fetch_assoc()['t'];
$totalComentarios = $conn->query("SELECT COUNT(*) AS t FROM comentarios_noticias")->fetch_assoc()['t'];

$pendentes = $conn->query("SELECT COUNT(*) AS t FROM utilizadores WHERE tipo='empresa' AND verificado=0")->fetch_assoc()['t'];
$denunciasPendentes = $conn->query("SELECT COUNT(*) AS t FROM denuncias WHERE estado='pendente'")->fetch_assoc()['t'];

$conn->close();
?>
<?php include '../includes/header.php'; ?>

<div class="container">
    <div class="page-title">
        <h1>&#9881; Painel de Administração</h1>
        <p>Gere empresas, jogos, notícias e utilizadores da plataforma.</p>
    </div>

    <?php if ($denunciasPendentes > 0): ?>
    <div class="alerta" style="background:rgba(231,76,60,0.1);border:1px solid rgba(231,76,60,0.35);color:#e74c3c;margin-bottom:10px;">
        &#128681; Tens <strong><?= $denunciasPendentes ?></strong> denúncia(s) pendente(s) por analisar.
        <a href="denuncias.php" style="color:#e74c3c;text-decoration:underline;margin-left:6px;">Ver denúncias</a>
    </div>
    <?php endif; ?>

    <?php if ($pendentes > 0): ?>
    <div class="alerta" style="background:rgba(232,160,32,0.12);border:1px solid rgba(232,160,32,0.3);color:var(--accent);">
        &#9888; Tens <strong><?= $pendentes ?></strong> empresa(s) à espera de verificação.
        <a href="empresas.php" style="color:var(--accent);text-decoration:underline;">Ver agora</a>
    </div>
    <?php endif; ?>

    <div class="stats-bar" style="flex-wrap:wrap;">
        <div class="stat"><div class="numero"><?= $totalUtilizadores ?></div><div class="label">Utilizadores</div></div>
        <div class="stat"><div class="numero"><?= $totalEmpresas ?></div><div class="label">Empresas</div></div>
        <div class="stat"><div class="numero"><?= $totalVerificadas ?></div><div class="label">Verificadas</div></div>
        <div class="stat"><div class="numero"><?= $totalJogos ?></div><div class="label">Jogos</div></div>
        <div class="stat"><div class="numero"><?= $totalNoticias ?></div><div class="label">Notícias</div></div>
        <div class="stat"><div class="numero"><?= $totalAvaliacoes ?></div><div class="label">Avaliações</div></div>
        <div class="stat"><div class="numero"><?= $totalComentarios ?></div><div class="label">Comentários</div></div>
        <div class="stat"><div class="numero" style="color:<?= $denunciasPendentes > 0 ? '#e74c3c' : 'var(--accent)' ?>"><?= $denunciasPendentes ?></div><div class="label">Denúncias</div></div>
    </div>

    <div class="grid-jogos" style="grid-template-columns:repeat(auto-fill,minmax(240px,1fr));">

        <a href="empresas.php" class="card-jogo" style="text-decoration:none;padding:24px;">
            <div class="card-jogo-body" style="padding:0;">
                <h3>&#127970; Gerir Empresas</h3>
                <p>Verifica ou remove a verificação de contas de empresas.</p>
                <?php if ($pendentes > 0): ?><span class="nota-badge"><?= $pendentes ?> pendente(s)</span><?php endif; ?>
            </div>
        </a>

        <a href="utilizadores.php" class="card-jogo" style="text-decoration:none;padding:24px;">
            <div class="card-jogo-body" style="padding:0;">
                <h3>&#128100; Gerir Utilizadores</h3>
                <p>Vê e remove contas de utilizadores registados.</p>
            </div>
        </a>

        <a href="jogos.php" class="card-jogo" style="text-decoration:none;padding:24px;">
            <div class="card-jogo-body" style="padding:0;">
                <h3>&#127918; Gerir Jogos</h3>
                <p>Remove jogos publicados na plataforma.</p>
            </div>
        </a>

        <a href="noticias.php" class="card-jogo" style="text-decoration:none;padding:24px;">
            <div class="card-jogo-body" style="padding:0;">
                <h3>&#128240; Gerir Notícias</h3>
                <p>Remove notícias publicadas na plataforma.</p>
            </div>
        </a>

        <a href="denuncias.php" class="card-jogo" style="text-decoration:none;padding:24px;<?= $denunciasPendentes > 0 ? 'border-color:rgba(231,76,60,0.4);' : '' ?>">
            <div class="card-jogo-body" style="padding:0;">
                <h3>&#128681; Denúncias</h3>
                <p>Analisa e resolve as denúncias enviadas pelos utilizadores.</p>
                <?php if ($denunciasPendentes > 0): ?>
                    <span style="background:rgba(231,76,60,0.15);color:#e74c3c;padding:3px 10px;border-radius:20px;font-size:0.78rem;font-weight:700;">
                        <?= $denunciasPendentes ?> pendente(s)
                    </span>
                <?php endif; ?>
            </div>
        </a>

    </div>
</div>

<?php include '../includes/footer.php'; ?>
