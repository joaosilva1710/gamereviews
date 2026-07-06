<?php
$tituloPagina = 'Entrar';
require_once 'includes/config.php';
require_once 'includes/sessao.php';

if (estaLogado()) {
    header("Location: index.php");
    exit();
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $erro = 'Preenche todos os campos.';
    } else {
        $conn = conectar();
        $stmt = $conn->prepare("SELECT * FROM utilizadores WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $resultado = $stmt->get_result();
        $utilizador = $resultado->fetch_assoc();
        $conn->close();

        if ($utilizador && password_verify($password, $utilizador['password'])) {
            $_SESSION['utilizador_id'] = $utilizador['id'];
            $_SESSION['nome'] = $utilizador['nome'];
            $_SESSION['email'] = $utilizador['email'];
            $_SESSION['tipo'] = $utilizador['tipo'];
            $_SESSION['verificado'] = $utilizador['verificado'];
            header("Location: index.php");
            exit();
        } else {
            $erro = 'Email ou password incorretos.';
        }
    }
}
?>
<?php include 'includes/header.php'; ?>

<div class="container">
    <div class="form-card">
        <h2>&#128274; Entrar na Conta</h2>

        <?php if ($erro): ?>
            <div class="alerta alerta-erro"><?= htmlspecialchars($erro) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" placeholder="o.teu@email.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="••••••••" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;">Entrar</button>
        </form>

        <div class="form-footer">
            Ainda não tens conta? <a href="registo.php">Registar</a>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
