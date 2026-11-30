<?php
require 'config.php'; require_login();
$titulo = 'Inicio'; $pdo = db();
$s = fn($q) => $pdo->query($q)->fetchColumn();
$stats = [
    'clientes'     => $s("SELECT COUNT(*) FROM clientes WHERE activo=1"),
    'solicitudes'  => $s("SELECT COUNT(*) FROM solicitudes"),
    'pendientes'   => $s("SELECT COUNT(*) FROM solicitudes WHERE estado='pendiente'"),
    'finalizadas'  => $s("SELECT COUNT(*) FROM solicitudes WHERE estado='finalizada'"),
];
require 'includes/header.php';
?>
<h1>Panel principal</h1>
<p>Bienvenido, <?=e(usuario_actual()['nombre'])?>.</p>
<section class="grid">
    <div class="stat"><span><?=$stats['clientes']?></span><label>Clientes</label></div>
    <div class="stat"><span><?=$stats['solicitudes']?></span><label>Solicitudes</label></div>
    <div class="stat"><span><?=$stats['pendientes']?></span><label>Pendientes</label></div>
    <div class="stat"><span><?=$stats['finalizadas']?></span><label>Finalizadas</label></div>
</section>
<?php require 'includes/footer.php'; ?>