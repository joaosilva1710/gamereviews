<?php
$tituloPagina = 'Publicar Notícia';
require_once 'includes/config.php';
require_once 'includes/sessao.php';

requerLogin();
if (!podePublicarNoticias()) {
    header("Location: index.php");
    exit();
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titulo = trim($_POST['titulo'] ?? '');
    $conteudo = trim($_POST['conteudo'] ?? '');

    if (empty($titulo) || empty($conteudo)) {
        $erro = 'Título e conteúdo são obrigatórios.';
    } else {
        $imagem = null;

        if (!empty($_FILES['imagem']['name']) && $_FILES['imagem']['error'] !== UPLOAD_ERR_NO_FILE) {
            $erroUpload = $_FILES['imagem']['error'];
            if ($erroUpload !== UPLOAD_ERR_OK) {
                $erro = 'Erro no upload da imagem (código ' . $erroUpload . '). Verifica o tamanho do ficheiro.';
            } else {
                $extensoesPermitidas = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
                $ext = strtolower(pathinfo($_FILES['imagem']['name'], PATHINFO_EXTENSION));
                $tiposMime = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
                $mimeReal = mime_content_type($_FILES['imagem']['tmp_name']);
                if (!in_array($ext, $extensoesPermitidas) || !in_array($mimeReal, $tiposMime)) {
                    $erro = 'Formato inválido. Usa JPG, PNG, WEBP ou GIF.';
                } elseif ($_FILES['imagem']['size'] > 10 * 1024 * 1024) {
                    $erro = 'Imagem demasiado grande (máx. 10MB).';
                } else {
                    $pastaDestino = __DIR__ . '/uploads/news/';
                    if (!is_dir($pastaDestino)) {
                        mkdir($pastaDestino, 0777, true);
                    }
                    $imagem = uniqid('noticia_') . '.' . $ext;
                    if (!move_uploaded_file($_FILES['imagem']['tmp_name'], $pastaDestino . $imagem)) {
                        $erro = 'Não foi possível guardar a imagem. Verifica as permissões da pasta uploads/news/.';
                        $imagem = null;
                    }
                }
            }
        }

        if (!$erro) {
            $conn = conectar();
            $uid = $_SESSION['utilizador_id'];
            $stmt = $conn->prepare("INSERT INTO noticias (titulo, conteudo, imagem, utilizador_id) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("sssi", $titulo, $conteudo, $imagem, $uid);
            if ($stmt->execute()) {
                $novoId = $conn->insert_id;
                $conn->close();
                header("Location: noticia.php?id=$novoId");
                exit();
            } else {
                $erro = 'Erro ao publicar a notícia.';
            }
            $conn->close();
        }
    }
}
?>
<?php include 'includes/header.php'; ?>

<div class="container">
    <div class="form-card" style="max-width:680px;">
        <h2>&#128240; Publicar Notícia</h2>

        <?php if ($erro): ?>
            <div class="alerta alerta-erro"><?= htmlspecialchars($erro) ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label>Título da Notícia *</label>
                <input type="text" name="titulo" placeholder="Título chamativo" value="<?= htmlspecialchars($_POST['titulo'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label>Conteúdo *</label>
                <textarea name="conteudo" style="min-height:220px;" placeholder="Escreve o conteúdo da notícia aqui..."><?= htmlspecialchars($_POST['conteudo'] ?? '') ?></textarea>
            </div>

            <div class="form-group">
                <label>Imagem de Destaque (opcional — JPG, PNG, WEBP — máx. 5MB)</label>
                <input type="file" name="imagem" accept="image/jpeg,image/png,image/webp">
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;">Publicar Notícia</button>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
