<?php
require 'config.php'; require_rol('administrador');
$titulo='Empleados'; $pdo=db(); $error='';

if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_verificar($_POST['csrf'] ?? '');
    $id=(int)($_POST['id'] ?? 0);
    $nombre=trim($_POST['nombre'] ?? ''); $correo=trim($_POST['correo'] ?? '');
    $pass=$_POST['password'] ?? ''; $esp=trim($_POST['especialidad'] ?? '');
    $est=$_POST['estado'] ?? 'disponible';
    if (!in_array($est,['disponible','ocupado','inactivo'])) $est='disponible';
    if ($nombre==='' || !filter_var($correo, FILTER_VALIDATE_EMAIL)) $error='Datos inválidos.';
    else {
        try {
            $pdo->beginTransaction();
            if ($id) {
                $pdo->prepare("UPDATE usuarios SET nombre=?, correo=? WHERE id=(SELECT usuario_id FROM empleados WHERE id=?)")
                    ->execute([$nombre,$correo,$id]);
                if ($pass!=='') $pdo->prepare("UPDATE usuarios SET password=? WHERE id=(SELECT usuario_id FROM empleados WHERE id=?)")
                    ->execute([password_hash($pass,PASSWORD_DEFAULT),$id]);
                $pdo->prepare("UPDATE empleados SET especialidad=?, estado=? WHERE id=?")->execute([$esp,$est,$id]);
            } else {
                if (strlen($pass)<6) throw new Exception('Contraseña mínimo 6 caracteres.');
                $pdo->prepare("INSERT INTO usuarios (nombre,correo,password,rol) VALUES (?,?,?, 'empleado')")
                    ->execute([$nombre,$correo,password_hash($pass,PASSWORD_DEFAULT)]);
                $pdo->prepare("INSERT INTO empleados (usuario_id,especialidad,estado) VALUES (?,?,?)")
                    ->execute([$pdo->lastInsertId(),$esp,$est]);
            }
            $pdo->commit(); header('Location: empleados.php'); exit;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error=$e->getMessage();
        }
    }
}
$edit=null;
if (($_GET['accion'] ?? '')==='editar') {
    $st=$pdo->prepare("SELECT e.*,u.nombre,u.correo FROM empleados e JOIN usuarios u ON u.id=e.usuario_id WHERE e.id=?");
    $st->execute([(int)$_GET['id']]); $edit=$st->fetch();
}
$empleados=$pdo->query("SELECT e.*,u.nombre,u.correo FROM empleados e JOIN usuarios u ON u.id=e.usuario_id ORDER BY e.id DESC")->fetchAll();
require 'includes/header.php';
?>
<h1>Gestión de empleados</h1>
<?php if ($error): ?><p class="error"><?=e($error)?></p><?php endif; ?>

<form method="post" class="card form-inline">
  <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
  <input type="hidden" name="id" value="<?=e($edit['id'] ?? '')?>">
  <input name="nombre" placeholder="Nombre" value="<?=e($edit['nombre'] ?? '')?>" required>
  <input type="email" name="correo" placeholder="Correo" value="<?=e($edit['correo'] ?? '')?>" required>
  <input type="password" name="password" placeholder="<?= $edit?'Nueva contraseña (opcional)':'Contraseña' ?>" <?= $edit?'':'required' ?>>
  <input name="especialidad" placeholder="Especialidad" value="<?=e($edit['especialidad'] ?? '')?>">
  <select name="estado">
    <?php foreach (['disponible','ocupado','inactivo'] as $st): ?>
      <option value="<?=$st?>" <?= ($edit['estado'] ?? '')===$st?'selected':'' ?>><?=ucfirst($st)?></option>
    <?php endforeach; ?>
  </select>
  <button><?= $edit?'Actualizar':'Registrar' ?></button>
  <?php if ($edit): ?><a href="empleados.php" class="btn btn-light">Cancelar</a><?php endif; ?>
</form>

<table>
  <thead><tr><th>ID</th><th>Nombre</th><th>Correo</th><th>Especialidad</th><th>Estado</th><th>Asignadas</th><th>Acciones</th></tr></thead>
  <tbody>
  <?php foreach ($empleados as $em):
    $c=$pdo->prepare("SELECT COUNT(*) FROM solicitudes WHERE empleado_id=?"); $c->execute([$em['id']]);
  ?>
    <tr>
      <td><?=$em['id']?></td><td><?=e($em['nombre'])?></td><td><?=e($em['correo'])?></td>
      <td><?=e($em['especialidad'])?></td>
      <td><span class="badge badge-<?=e($em['estado'])?>"><?=e($em['estado'])?></span></td>
      <td><?=$c->fetchColumn()?></td>
      <td><a href="empleados.php?accion=editar&id=<?=$em['id']?>" class="btn">Editar</a></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php require 'includes/footer.php'; ?>