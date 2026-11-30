<?php
require 'config.php'; require_rol('cliente');
$titulo='Mis solicitudes'; $u=usuario_actual(); $pdo=db();

$st=$pdo->prepare("SELECT id FROM clientes WHERE correo=? AND activo=1 LIMIT 1");
$st->execute([$u['correo']]); $clienteId=$st->fetchColumn();

if ($_SERVER['REQUEST_METHOD']==='POST' && $clienteId) {
    csrf_verificar($_POST['csrf'] ?? '');
    $pri=$_POST['prioridad'] ?? 'media';
    if (!in_array($pri,['baja','media','alta'])) $pri='media';
    $pdo->prepare("INSERT INTO solicitudes (cliente_id,servicio_id,descripcion,prioridad) VALUES (?,?,?,?)")
        ->execute([$clienteId,(int)$_POST['servicio_id'],trim($_POST['descripcion'] ?? ''),$pri]);
    $sid=$pdo->lastInsertId();
    $pdo->prepare("INSERT INTO historial (solicitud_id,usuario_id,estado_anterior,estado_nuevo) VALUES (?,?,NULL,'pendiente')")
        ->execute([$sid,$u['id']]);
    header('Location: mis_solicitudes.php'); exit;
}

$servicios=$pdo->query("SELECT * FROM servicios ORDER BY nombre")->fetchAll();
$solicitudes=[];
if ($clienteId) {
    $st=$pdo->prepare("SELECT s.*,sv.nombre AS servicio FROM solicitudes s JOIN servicios sv ON sv.id=s.servicio_id WHERE s.cliente_id=? ORDER BY s.id DESC");
    $st->execute([$clienteId]); $solicitudes=$st->fetchAll();
}
require 'includes/header.php';
?>
<h1>Mis solicitudes</h1>
<?php if (!$clienteId): ?>
  <p class="error">No se encontró tu ficha de cliente. Contacta al administrador.</p>
<?php else: ?>
<form method="post" class="card">
  <h3>Nueva solicitud</h3>
  <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
  <div class="form-grid">
    <label>Servicio<select name="servicio_id" required>
      <?php foreach ($servicios as $sv): ?><option value="<?=$sv['id']?>"><?=e($sv['nombre'])?> — $<?=number_format($sv['precio'],2)?></option><?php endforeach; ?>
    </select></label>
    <label>Prioridad<select name="prioridad">
      <option value="baja">Baja</option><option value="media" selected>Media</option><option value="alta">Alta</option>
    </select></label>
  </div>
  <label>Descripción<textarea name="descripcion" rows="2"></textarea></label>
  <button>Enviar solicitud</button>
</form>

<table>
  <thead><tr><th>ID</th><th>Servicio</th><th>Descripción</th><th>Prioridad</th><th>Estado</th><th>Fecha</th></tr></thead>
  <tbody>
  <?php foreach ($solicitudes as $s): ?>
    <tr>
      <td><?=$s['id']?></td><td><?=e($s['servicio'])?></td><td><?=e($s['descripcion'])?></td>
      <td><span class="badge badge-<?=$s['prioridad']?>"><?=$s['prioridad']?></span></td>
      <td><span class="badge badge-<?=$s['estado']?>"><?=str_replace('_',' ',$s['estado'])?></span></td>
      <td><?=e($s['fecha'])?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>