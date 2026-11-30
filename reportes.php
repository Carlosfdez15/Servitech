<?php
require 'config.php'; require_rol('administrador');
$titulo='Reportes'; $pdo=db();
$s = fn($q)=>$pdo->query($q)->fetchColumn();

$totalClientes    = $s("SELECT COUNT(*) FROM clientes WHERE activo=1");
$totalSolicitudes = $s("SELECT COUNT(*) FROM solicitudes");
$pendientes       = $s("SELECT COUNT(*) FROM solicitudes WHERE estado='pendiente'");
$enProceso        = $s("SELECT COUNT(*) FROM solicitudes WHERE estado='en_proceso'");
$enEspera         = $s("SELECT COUNT(*) FROM solicitudes WHERE estado='en_espera'");
$finalizadas      = $s("SELECT COUNT(*) FROM solicitudes WHERE estado='finalizada'");

$serviciosTop = $pdo->query("SELECT sv.nombre,COUNT(s.id) AS total
  FROM servicios sv LEFT JOIN solicitudes s ON s.servicio_id=sv.id
  GROUP BY sv.id ORDER BY total DESC LIMIT 8")->fetchAll();

$rendimiento = $pdo->query("SELECT uu.nombre,COUNT(s.id) AS total
  FROM empleados e JOIN usuarios uu ON uu.id=e.usuario_id
  LEFT JOIN solicitudes s ON s.empleado_id=e.id AND s.estado='finalizada'
  GROUP BY e.id ORDER BY total DESC")->fetchAll();

require 'includes/header.php';
?>
<h1>Reportes y estadísticas</h1>
<section class="grid">
  <div class="stat"><span><?=$totalClientes?></span><label>Clientes</label></div>
  <div class="stat"><span><?=$totalSolicitudes?></span><label>Solicitudes</label></div>
  <div class="stat"><span><?=$pendientes?></span><label>Pendientes</label></div>
  <div class="stat"><span><?=$finalizadas?></span><label>Finalizadas</label></div>
</section>

<div class="charts">
  <div class="card"><h3>Servicios más solicitados</h3><canvas id="chartServicios"></canvas></div>
  <div class="card"><h3>Solicitudes por estado</h3><canvas id="chartEstados"></canvas></div>
  <div class="card"><h3>Rendimiento por empleado (finalizadas)</h3><canvas id="chartEmpleados"></canvas></div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const serviciosData = <?=json_encode($serviciosTop)?>;
const estadosData = <?=json_encode(['Pendiente'=>(int)$pendientes,'En proceso'=>(int)$enProceso,'En espera'=>(int)$enEspera,'Finalizada'=>(int)$finalizadas])?>;
const empleadosData = <?=json_encode($rendimiento)?>;

new Chart(document.getElementById('chartServicios'), {
  type:'bar',
  data:{ labels:serviciosData.map(x=>x.nombre),
         datasets:[{ label:'Solicitudes', data:serviciosData.map(x=>x.total), backgroundColor:'#4f7cff' }] }
});
new Chart(document.getElementById('chartEstados'), {
  type:'doughnut',
  data:{ labels:Object.keys(estadosData),
         datasets:[{ data:Object.values(estadosData),
                     backgroundColor:['#f5a623','#4f7cff','#9b59b6','#2ecc71'] }] }
});
new Chart(document.getElementById('chartEmpleados'), {
  type:'bar',
  data:{ labels:empleadosData.map(x=>x.nombre),
         datasets:[{ label:'Finalizadas', data:empleadosData.map(x=>x.total), backgroundColor:'#2ecc71' }] }
});
</script>
<?php require 'includes/footer.php'; ?>