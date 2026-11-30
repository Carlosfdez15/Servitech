<?php
require 'config.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar($_POST['csrf'] ?? '');
    $nombre = trim($_POST['nombre'] ?? '');
    $correo = trim($_POST['correo'] ?? '');
    $pass   = $_POST['password'] ?? '';
    $rol    = $_POST['rol'] ?? 'cliente';
    if (!in_array($rol, ['cliente','empleado'])) $rol = 'cliente';
    if ($nombre === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)) $error = 'Datos inválidos.';
    elseif (strlen($pass) < 6) $error = 'Contraseña mínimo 6 caracteres.';
    else {
        try {
            $pdo = db(); $pdo->beginTransaction();
            $pdo->prepare("INSERT INTO usuarios (nombre,correo,password,rol) VALUES (?,?,?,?)")
                ->execute([$nombre, $correo, password_hash($pass, PASSWORD_DEFAULT), $rol]);
            $uid = $pdo->lastInsertId();
            if ($rol === 'cliente') {
                $pdo->prepare("INSERT INTO clientes (nombre,correo) VALUES (?,?)")
                    ->execute([$nombre, $correo]);
            } else {
                $pdo->prepare("INSERT INTO empleados (usuario_id,especialidad,estado) VALUES (?, 'General','disponible')")
                    ->execute([$uid]);
            }
            $pdo->commit();
            header('Location: login.php'); exit;
        } catch (PDOException $e) {
            if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
            $error = 'El correo ya está registrado.';
        }
    }
}
?>
<!DOCTYPE html><html><head><meta charset="utf-8"><title>Registro</title>
<link rel="stylesheet" href="assets/style.css"></head><body class="auth">
<form method="post" class="card">
  <h2>Crear cuenta</h2>
  <?php if ($error): ?><p class="error"><?=e($error)?></p><?php endif; ?>
  <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
  <label>Nombre <input name="nombre" required></label>
  <label>Correo <input type="email" name="correo" required></label>
  <label>Contraseña <input type="password" name="password" minlength="6" required></label>
  <label>Rol
    <select name="rol">
      <option value="cliente">Cliente</option>
      <option value="empleado">Empleado</option>
    </select>
  </label>
  <button>Registrarme</button>
  <p>¿Ya tienes cuenta? <a href="login.php">Entrar</a></p>
</form>
</body></html>