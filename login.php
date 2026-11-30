<?php
require 'config.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar($_POST['csrf'] ?? '');
    $stmt = db()->prepare("SELECT * FROM usuarios WHERE correo = ? AND activo = 1");
    $stmt->execute([trim($_POST['correo'] ?? '')]);
    $u = $stmt->fetch();
    if ($u && password_verify($_POST['password'] ?? '', $u['password'])) {
        session_regenerate_id(true);
        $_SESSION['usuario'] = ['id'=>$u['id'],'nombre'=>$u['nombre'],'correo'=>$u['correo'],'rol'=>$u['rol']];
        header('Location: index.php'); exit;
    }
    $error = 'Credenciales incorrectas.';
}
?>
<!DOCTYPE html><html><head><meta charset="utf-8"><title>Login</title>
<link rel="stylesheet" href="assets/style.css"></head><body class="auth">
<form method="post" class="card">
    <h2>Iniciar sesión</h2>
    <?php if ($error): ?><p class="error"><?=e($error)?></p><?php endif; ?>
    <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
    <label>Correo <input type="email" name="correo" required></label>
    <label>Contraseña <input type="password" name="password" required></label>
    <button>Entrar</button>
    <p>¿Sin cuenta? <a href="register.php">Registrarse</a></p>
</form>
</body></html>