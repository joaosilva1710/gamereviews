<?php
$tituloPagina = 'Publicar Jogo';
require_once 'includes/config.php';
require_once 'includes/sessao.php';

requerLogin();
if (!podePublicarJogos()) {
    header("Location: index.php");
    exit();
}

$erro = '';
$sucesso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titulo = trim($_POST['titulo'] ?? '');
    $descricao = trim($_POST['descricao'] ?? '');
    $genero = trim($_POST['genero'] ?? '');
    $plataforma = trim($_POST['plataforma'] ?? '');
    $desenvolvedor = trim($_POST['desenvolvedor'] ?? '');

    if (empty($titulo) || empty($descricao)) {
        $erro = 'Título e descrição são obrigatórios.';
    } else {
        $imagem = null;

        // Upload de imagem
        if (!empty($_FILES['imagem']['name']) && $_FILES['imagem']['error'] !== UPLOAD_ERR_NO_FILE) {
            $erroUpload = $_FILES['imagem']['error'];
            if ($erroUpload !== UPLOAD_ERR_OK) {
                $erro = 'Erro no upload da imagem (código ' . $erroUpload . '). Verifica o tamanho do ficheiro.';
            } else {
                $extensoesPermitidas = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
                $ext = strtolower(pathinfo($_FILES['imagem']['name'], PATHINFO_EXTENSION));
                // Verificar também pelo tipo MIME real do ficheiro
                $tiposMime = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
                $mimeReal = mime_content_type($_FILES['imagem']['tmp_name']);
                if (!in_array($ext, $extensoesPermitidas) || !in_array($mimeReal, $tiposMime)) {
                    $erro = 'Formato inválido. Usa JPG, PNG, WEBP ou GIF.';
                } elseif ($_FILES['imagem']['size'] > 10 * 1024 * 1024) {
                    $erro = 'Imagem demasiado grande (máx. 10MB).';
                } else {
                    // Caminho absoluto para evitar erros de diretório relativo
                    $pastaDestino = __DIR__ . '/uploads/games/';
                    if (!is_dir($pastaDestino)) {
                        mkdir($pastaDestino, 0777, true);
                    }
                    $imagem = uniqid('jogo_') . '.' . $ext;
                    if (!move_uploaded_file($_FILES['imagem']['tmp_name'], $pastaDestino . $imagem)) {
                        $erro = 'Não foi possível guardar a imagem. Verifica as permissões da pasta uploads/games/.';
                        $imagem = null;
                    }
                }
            }
        }

        if (!$erro) {
            $conn = conectar();
            $uid = $_SESSION['utilizador_id'];
            $stmt = $conn->prepare("INSERT INTO jogos (titulo, descricao, genero, plataforma, desenvolvedor, imagem, utilizador_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssssi", $titulo, $descricao, $genero, $plataforma, $desenvolvedor, $imagem, $uid);
            if ($stmt->execute()) {
                $novoId = $conn->insert_id;
                $conn->close();
                header("Location: jogo.php?id=$novoId");
                exit();
            } else {
                $erro = 'Erro ao publicar o jogo.';
            }
            $conn->close();
        }
    }
}
?>
<?php include 'includes/header.php'; ?>

<div class="container">
    <div class="form-card" style="max-width:680px;">
        <h2>&#127918; Publicar Jogo</h2>

        <?php if ($erro): ?>
            <div class="alerta alerta-erro"><?= htmlspecialchars($erro) ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label>Título do Jogo *</label>
                <input type="text" name="titulo" placeholder="Nome do jogo" value="<?= htmlspecialchars($_POST['titulo'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label>Descrição / Sinopse *</label>
                <textarea name="descricao" placeholder="Descreve o jogo, a história, o que o torna especial..."><?= htmlspecialchars($_POST['descricao'] ?? '') ?></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Género</label>
                    <select name="genero">
                        <option value="">Seleciona...</option>
                        <?php
                        $generos = ['Ação', 'Aventura', 'RPG', 'Estratégia', 'Desporto', 'Simulação', 'Terror', 'Puzzle', 'Plataformas', 'Luta', 'Corridas', 'Indie', 'Outro'];
                        foreach ($generos as $g): ?>
                            <option value="<?= $g ?>" <?= (($_POST['genero'] ?? '') === $g) ? 'selected' : '' ?>><?= $g ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Plataforma</label>
                    <select name="plataforma">
                        <option value="">Seleciona...</option>
                        <?php
                        $plataformas = ['PC', 'PlayStation 5', 'PlayStation 4', 'Xbox Series X', 'Xbox One', 'Nintendo Switch', 'Mobile', 'Multiplataforma'];
                        foreach ($plataformas as $p): ?>
                            <option value="<?= $p ?>" <?= (($_POST['plataforma'] ?? '') === $p) ? 'selected' : '' ?>><?= $p ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label>Desenvolvedor / Estúdio</label>
                <input type="text" name="desenvolvedor" placeholder="Nome do estúdio ou criador" value="<?= htmlspecialchars($_POST['desenvolvedor'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label>Imagem de Capa (JPG, PNG, WEBP — máx. 5MB)</label>
                <input type="file" name="imagem" accept="image/jpeg,image/png,image/webp">
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;">Publicar Jogo</button>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
