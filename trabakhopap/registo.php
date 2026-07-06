<?php
$tituloPagina = 'Registar';
require_once 'includes/config.php';
require_once 'includes/sessao.php';

if (estaLogado()) {
    header("Location: index.php");
    exit();
}

$erro = '';
$sucesso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmar = $_POST['confirmar'] ?? '';
    $tipo = $_POST['tipo'] ?? 'utilizador';

    if (empty($nome) || empty($email) || empty($password)) {
        $erro = 'Preenche todos os campos.';
    } elseif ($password !== $confirmar) {
        $erro = 'As passwords não coincidem.';
    } elseif (strlen($password) < 6) {
        $erro = 'A password deve ter pelo menos 6 caracteres.';
    } elseif (!in_array($tipo, ['utilizador', 'empresa'])) {
        $erro = 'Tipo de conta inválido.';
    } else {
        $conn = conectar();

        // Verificar email
        $check = $conn->prepare("SELECT id FROM utilizadores WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $erro = 'Este email já está registado.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO utilizadores (nome, email, password, tipo) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $nome, $email, $hash, $tipo);
            if ($stmt->execute()) {
                $sucesso = 'Conta criada com sucesso! Podes <a href="login.php">entrar agora</a>.';
            } else {
                $erro = 'Erro ao criar a conta. Tenta novamente.';
            }
        }
        $conn->close();
    }
}
?>
<?php include 'includes/header.php'; ?>

<div class="container">
    <div class="form-card">
        <h2>&#128100; Criar Conta</h2>

        <?php if ($erro): ?>
            <div class="alerta alerta-erro"><?= $erro ?></div>
        <?php endif; ?>
        <?php if ($sucesso): ?>
            <div class="alerta alerta-sucesso"><?= $sucesso ?></div>
        <?php else: ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="nome">Nome</label>
                <input type="text" id="nome" name="nome" placeholder="O teu nome" value="<?= htmlspecialchars($_POST['nome'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" placeholder="o.teu@email.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="••••••••" required>
                </div>
                <div class="form-group">
                    <label for="confirmar">Confirmar</label>
                    <input type="password" id="confirmar" name="confirmar" placeholder="••••••••" required>
                </div>
            </div>
            <div class="form-group">
                <label for="tipo">Tipo de Conta</label>
                <select id="tipo" name="tipo">
                    <option value="utilizador" <?= (($_POST['tipo'] ?? '') === 'utilizador') ? 'selected' : '' ?>>Utilizador (apenas avalia)</option>
                    <option value="empresa" <?= (($_POST['tipo'] ?? '') === 'empresa') ? 'selected' : '' ?>>Empresa / Criador (publica jogos)</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;">Criar Conta</button>
        </form>

        <div class="form-footer">
            Já tens conta? <a href="login.php">Entrar</a>
        </div>

        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
