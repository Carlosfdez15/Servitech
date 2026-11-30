<?php $u = usuario_actual(); ?>
<!DOCTYPE html><html lang="es"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=e($titulo ?? 'ServiTech')?></title>
<link rel="stylesheet" href="assets/style.css">
</head><body>
<header class="topbar">
  <a href="index.php" class="brand">ServiTech</a>
  <nav>
    <a href="index.php">Inicio</a>
    <?php if (in_array($u['rol'],['administrador','empleado'])): ?>
      <a href="clientes.php">Clientes</a>
    <?php endif; ?>
    <?php if ($u['rol']==='administrador'): ?>
      <a href="empleados.php">Empleados</a>
      <a href="servicios.php">Servicios</a>
    <?php endif; ?>
    <?php if (in_array($u['rol'],['administrador','empleado'])): ?>
      <a href="solicitudes.php">Solicitudes</a>
    <?php endif; ?>
    <?php if ($u['rol']==='cliente'): ?>
      <a href="mis_solicitudes.php">Mis solicitudes</a>
    <?php endif; ?>
    <?php if ($u['rol']==='administrador'): ?>
      <a href="reportes.php">Reportes</a>
    <?php endif; ?>
    <span class="user"><?=e($u['nombre'])?> · <?=e($u['rol'])?></span>
    <a href="logout.php" class="btn-logout">Salir</a>
  </nav>
</header>
<main class="container">