<?php
require 'config.php';
$correo = 'admin@demo.com';
$stmt = db()->prepare("SELECT id FROM usuarios WHERE correo = ?");
$stmt->execute([$correo]);
if ($stmt->fetch()) {
    echo "Ya existe el admin. <a href='login.php'>Iniciar sesión</a>";
    exit;
}
db()->prepare("INSERT INTO usuarios (nombre, correo, password, rol) VALUES (?,?,?, 'administrador')")
    ->execute(['Administrador', $correo, password_hash('admin123', PASSWORD_DEFAULT)]);
echo "Admin creado: <b>admin@demo.com / admin123</b><br><a href='login.php'>Ir al login</a>";