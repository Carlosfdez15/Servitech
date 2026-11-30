<?php
require 'config.php'; require_rol('administrador','empleado');
$titulo='Clientes'; $pdo=db(); $error='';

if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_verificar($_POST['csrf'] ?? '');
    $id=(int)($_POST['id'] ?? 0);
    $nombre=trim($_POST['nombre'] ?? '');
    $tel=trim($_POST['telefono'] ?? ''); $cor=trim($_POST['correo'] ?? ''); $dir=trim($_POST['direccion'] ?? '');
    if ($nombre==='') $error='El nombre es obligatorio.';
    elseif ($id) {
        $pdo->prepare("UPDATE clientes SET nombre=?,telefono=?,correo=?,direccion=? WHERE id=?")
            ->execute([$nombre,$tel,$cor,$dir,$id]);
        header('Location: clientes.php'); exit;
    } else {
        $pdo->prepare("INSERT INTO clientes (nombre,telefono,correo,direccion) VALUES (?,?,?,?)")
            ->execute([$nombre,$tel,$cor,$dir]);
        header('Location: clientes.php'); exit;
    }
}
if (($_GET['accion'] ?? '')==='eliminar') {
    $pdo->prepare("UPDATE clientes SET activo=0 WHERE id=?")->execute([(int)$_GET['id']]);
    header('Location: clientes.php'); exit;
}
$edit=null;
if (($_GET['accion'] ?? '')==='editar') {
    $st=$pdo->prepare("SELECT * FROM clientes WHERE id=?"); $st->execute([(int)$_GET['id']]);
    $edit=$st->fetch();
}
$q=trim($_GET['q'] ?? '');
if ($q!=='') {
    $st=$pdo->prepare("SELECT * FROM clientes WHERE activo=1 AND (nombre LIKE ? OR telefono LIKE ? OR correo LIKE ?) ORDER BY id DESC");
    $like="%$q%"; $st->execute([$like,$like,$like]);
} else {
    $st=$pdo->query("SELECT * FROM clientes WHERE activo=1 ORDER BY id DESC");
}
$clientes=$st->fetchAll();
require 'includes/header.php';
?>
<h1>Gestión de clientes</h1>
<?php if ($error): ?><p class="error"><?=e($error)?></p><?php endif; ?>

<form method="post" class="card form-inline">
    <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
    <input type="hidden" name="id" value="<?=e($edit['id'] ?? '')?>">
    <input name="nombre" placeholder="Nombre" value="<?=e($edit['nombre'] ?? '')?>" required>
    <input name="telefono" placeholder="Teléfono" value="<?=e($edit['telefono'] ?? '')?>">
    <input type="email" name="correo" placeholder="Correo" value="<?=e($edit['correo'] ?? '')?>">
    <input name="direccion" placeholder="Dirección" value="<?=e($edit['direccion'] ?? '')?>">
    <button><?= $edit ? 'Actualizar' : 'Registrar' ?></button>
    <?php if ($edit): ?><a href="clientes.php" class="btn btn-light">Cancelar</a><?php endif; ?>
</form>

<form method="get" class="card form-inline">
    <input name="q" placeholder="Buscar por nombre, teléfono o correo" value="<?=e($q)?>">
    <button>Buscar</button>
    <?php if ($q): ?><a href="clientes.php" class="btn btn-light">Limpiar</a><?php endif; ?>
</form>

<table>
    <thead><tr><th>ID</th><th>Nombre</th><th>Teléfono</th><th>Correo</th><th>Dirección</th><th>Acciones</th></tr></thead>
    <tbody>
    <?php foreach ($clientes as $c): ?>
    <tr>
        <td><?=$c['id']?></td><td><?=e($c['nombre'])?></td><td><?=e($c['telefono'])?></td>
        <td><?=e($c['correo'])?></td><td><?=e($c['direccion'])?></td>
        <td>
            <a href="clientes.php?accion=editar&id=<?=$c['id']?>" class="btn">Editar</a>
            <a href="clientes.php?accion=eliminar&id=<?=$c['id']?>" class="btn btn-danger" data-confirm="¿Eliminar cliente?">Eliminar</a>
        </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php require 'includes/footer.php'; ?>