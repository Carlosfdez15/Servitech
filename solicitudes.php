<?php
require 'config.php'; require_rol('administrador','empleado');
$titulo='Solicitudes'; $pdo=db(); $u=usuario_actual(); $error='';

$miEmpId=null;
if ($u['rol']==='empleado') {
    $s=$pdo->prepare("SELECT id FROM empleados WHERE usuario_id=?"); $s->execute([$u['id']]);
    $miEmpId=$s->fetchColumn();
}

if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_verificar($_POST['csrf'] ?? '');
    $accion=$_POST['accion'] ?? '';

    if ($accion==='crear') {
        if ($u['rol']!=='administrador') die('Solo admin.');
        $pri=$_POST['prioridad'] ?? 'media';
        if (!in_array($pri,['baja','media','alta'])) $pri='media';
        $emp=$_POST['empleado_id']!=='' ? (int)$_POST['empleado_id'] : null;
        $pdo->prepare("INSERT INTO solicitudes (cliente_id,servicio_id,empleado_id,descripcion,prioridad) VALUES (?,?,?,?,?)")
            ->execute([(int)$_POST['cliente_id'],(int)$_POST['servicio_id'],$emp,trim($_POST['descripcion'] ?? ''),$pri]);
        $sid=$pdo->lastInsertId();
        $pdo->prepare("INSERT INTO historial (solicitud_id,usuario_id,estado_anterior,estado_nuevo) VALUES (?,?,NULL,'pendiente')")
            ->execute([$sid,$u['id']]);
        header('Location: solicitudes.php'); exit;
    }

    if ($accion==='estado') {
        $id=(int)$_POST['id']; $nuevo=$_POST['estado'];
        if (!in_array($nuevo,['pendiente','en_proceso','en_espera','finalizada'])) die('Estado inválido.');
        $st=$pdo->prepare("SELECT * FROM solicitudes WHERE id=?"); $st->execute([$id]);
        $sol=$st->fetch();
        if (!$sol) die('No existe.');
        if ($u['rol']==='empleado' && (int)$sol['empleado_id']!==(int)$miEmpId) die('No autorizado.');
        $pdo->prepare("UPDATE solicitudes SET estado=? WHERE id=?")->execute([$nuevo,$id]);
        $pdo->prepare("INSERT INTO historial (solicitud_id,usuario_id,estado_anterior,estado_nuevo) VALUES (?,?,?,?)")
            ->execute([$id,$u['id'],$sol['estado'],$nuevo]);
        header('Location: solicitudes.php'); exit;
    }
}

$filtro=$_GET['estado'] ?? '';
$where=''; $params=[];
if (in_array($filtro,['pendiente','en_proceso','en_espera','finalizada'])) { $where='WHERE s.estado=?'; $params[]=$filtro; }
if ($u['rol']==='empleado') {
    $where.=($where?' AND':'WHERE').' s.empleado_id=?'; $params[]=$miEmpId;
}
$sql="SELECT s.*,c.nombre AS cliente,sv.nombre AS servicio,uu.nombre AS empleado
      FROM solicitudes s
      JOIN clientes c ON c.id=s.cliente_id
      JOIN servicios sv ON sv.id=s.servicio_id
      LEFT JOIN empleados e ON e.id=s.empleado_id
      LEFT JOIN usuarios uu ON uu.id=e.usuario_id
      $where ORDER BY s.id DESC";
$st=$pdo->prepare($sql); $st->execute($params); $solicitudes=$st->fetchAll();

$clientes=$servicios=$empleados=[];
if ($u['rol']==='administrador') {
    $clientes=$pdo->query("SELECT id,nombre FROM clientes WHERE activo=1 ORDER BY nombre")->fetchAll();
    $servicios=$pdo->query("SELECT id,nombre FROM servicios ORDER BY nombre")->fetchAll();
    $empleados=$pdo->query("SELECT e.id,uu.nombre FROM empleados e JOIN usuarios uu ON uu.id=e.usuario_id WHERE e.estado<>'inactivo' ORDER BY uu.nombre")->fetchAll();
}
require 'includes/header.php';
?>
<h1>Solicitudes</h1>
<?php if ($error): ?><p class="error"><?=e($error)?></p><?php endif; ?>

<?php if ($u['rol']==='administrador'): ?>
<form method="post" class="card">
  <h3>Nueva solicitud</h3>
  <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
  <input type="hidden" name="accion" value="crear">
  <div class="form-grid">
    <label>Cliente<select name="cliente_id" required>
      <?php foreach ($clientes as $c): ?><option value="<?=$c['id']?>"><?=e($c['nombre'])?></option><?php endforeach; ?>
    </select></label>
    <label>Servicio<select name="servicio_id" required>
      <?php foreach ($servicios as $sv): ?><option value="<?=$sv['id']?>"><?=e($sv['nombre'])?></option><?php endforeach; ?>
    </select></label>
    <label>Empleado<select name="empleado_id">
      <option value="">— Sin asignar —</option>
      <?php foreach ($empleados as $em): ?><option value="<?=$em['id']?>"><?=e($em['nombre'])?></option><?php endforeach; ?>
    </select></label>
    <label>Prioridad<select name="prioridad">
      <option value="baja">Baja</option><option value="media" selected>Media</option><option value="alta">Alta</option>
    </select></label>
  </div>
  <label>Descripción<textarea name="descripcion" rows="2"></textarea></label>
  <button>Crear solicitud</button>
</form>
<?php endif; ?>

<form method="get" class="card form-inline">
  <label>Filtrar estado
    <select name="estado" onchange="this.form.submit()">
      <option value="">Todos</option>
      <?php foreach (['pendiente','en_proceso','en_espera','finalizada'] as $st): ?>
        <option value="<?=$st?>" <?= $filtro===$st?'selected':'' ?>><?=ucfirst(str_replace('_',' ',$st))?></option>
      <?php endforeach; ?>
    </select>
  </label>
</form>

<table>
  <thead><tr><th>ID</th><th>Cliente</th><th>Servicio</th><th>Empleado</th><th>Prioridad</th><th>Estado</th><th>Fecha</th><th>Cambiar estado</th></tr></thead>
  <tbody>
  <?php foreach ($solicitudes as $s): ?>
    <tr>
      <td><?=$s['id']?></td><td><?=e($s['cliente'])?></td><td><?=e($s['servicio'])?></td>
      <td><?=e($s['empleado'] ?? '—')?></td>
      <td><span class="badge badge-<?=$s['prioridad']?>"><?=$s['prioridad']?></span></td>
      <td><span class="badge badge-<?=$s['estado']?>"><?=str_replace('_',' ',$s['estado'])?></span></td>
      <td><?=e($s['fecha'])?></td>
      <td>
        <form method="post" class="inline-form">
          <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
          <input type="hidden" name="accion" value="estado">
          <input type="hidden" name="id" value="<?=$s['id']?>">
          <select name="estado">
            <?php foreach (['pendiente','en_proceso','en_espera','finalizada'] as $st): ?>
              <option value="<?=$st?>" <?= $s['estado']===$st?'selected':'' ?>><?=str_replace('_',' ',$st)?></option>
            <?php endforeach; ?>
          </select>
          <button>Cambiar</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php require 'includes/footer.php'; ?>