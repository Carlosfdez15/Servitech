<?php
require 'config.php'; require_rol('administrador');
$titulo='Servicios'; $pdo=db(); $error='';

if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_verificar($_POST['csrf'] ?? '');
    $id=(int)($_POST['id'] ?? 0); $n=trim($_POST['nombre'] ?? '');
    $d=trim($_POST['descripcion'] ?? ''); $p=(float)($_POST['precio'] ?? 0);
    if ($n==='') $error='Nombre obligatorio.';
    else {
        if ($id) $pdo->prepare("UPDATE servicios SET nombre=?,descripcion=?,precio=? WHERE id=?")->execute([$n,$d,$p,$id]);
        else     $pdo->prepare("INSERT INTO servicios (nombre,descripcion,precio) VALUES (?,?,?)")->execute([$n,$d,$p]);
        header('Location: servicios.php'); exit;
    }
}
if (($_GET['accion'] ?? '')==='eliminar') {
    $pdo->prepare("DELETE FROM servicios WHERE id=?")->execute([(int)$_GET['id']]);
    header('Location: servicios.php'); exit;
}
$edit=null;
if (($_GET['accion'] ?? '')==='editar') {
    $st=$pdo->prepare("SELECT * FROM servicios WHERE id=?"); $st->execute([(int)$_GET['id']]); $edit=$st->fetch();
}
$servicios=$pdo->query("SELECT * FROM servicios ORDER BY id DESC")->fetchAll();
require 'includes/header.php';
?>
<h1>Servicios</h1>
<?php if ($error): ?><p class="error"><?=e($error)?></p><?php endif; ?>
<form method="post" class="card form-inline">
  <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
  <input type="hidden" name="id" value="<?=e($edit['id'] ?? '')?>">
  <input name="nombre" placeholder="Nombre" value="<?=e($edit['nombre'] ?? '')?>" required>
  <input name="descripcion" placeholder="Descripción" value="<?=e($edit['descripcion'] ?? '')?>">
  <input type="number" step="0.01" name="precio" placeholder="Precio" value="<?=e($edit['precio'] ?? '')?>">
  <button><?= $edit?'Actualizar':'Registrar' ?></button>
  <?php if ($edit): ?><a href="servicios.php" class="btn btn-light">Cancelar</a><?php endif; ?>
</form>
<table>
  <thead><tr><th>ID</th><th>Nombre</th><th>Descripción</th><th>Precio</th><th>Acciones</th></tr></thead>
  <tbody>
  <?php foreach ($servicios as $s): ?>
    <tr>
      <td><?=$s['id']?></td><td><?=e($s['nombre'])?></td><td><?=e($s['descripcion'])?></td>
      <td>$<?=number_format($s['precio'],2)?></td>
      <td>
        <a href="servicios.php?accion=editar&id=<?=$s['id']?>" class="btn">Editar</a>
        <a href="servicios.php?accion=eliminar&id=<?=$s['id']?>" class="btn btn-danger" data-confirm="¿Eliminar servicio?">Eliminar</a>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php require 'includes/footer.php'; ?>