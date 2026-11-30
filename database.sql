-- Crear la base de datos
CREATE DATABASE IF NOT EXISTS servicios_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE servicios_db;

-- Eliminar tablas si existen (en orden inverso por las llaves foráneas)
-- Esto es útil si tu amigo necesita reiniciar la base de datos desde cero.
DROP TABLE IF EXISTS historial;
DROP TABLE IF EXISTS solicitudes;
DROP TABLE IF EXISTS empleados;
DROP TABLE IF EXISTS clientes;
DROP TABLE IF EXISTS servicios;
DROP TABLE IF EXISTS usuarios;

-- 1. Tabla Usuarios
CREATE TABLE usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  correo VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  rol ENUM('administrador','empleado','cliente') NOT NULL DEFAULT 'cliente',
  activo TINYINT(1) NOT NULL DEFAULT 1,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Tabla Clientes
CREATE TABLE clientes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  telefono VARCHAR(20),
  correo VARCHAR(100),
  direccion VARCHAR(255),
  activo TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- 3. Tabla Empleados
CREATE TABLE empleados (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  especialidad VARCHAR(100),
  estado ENUM('disponible','ocupado','inactivo') NOT NULL DEFAULT 'disponible',
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. Tabla Servicios
CREATE TABLE servicios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  descripcion TEXT,
  precio DECIMAL(10,2) NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- 5. Tabla Solicitudes
CREATE TABLE solicitudes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  cliente_id INT NOT NULL,
  servicio_id INT NOT NULL,
  empleado_id INT NULL,
  descripcion TEXT,
  prioridad ENUM('baja','media','alta') NOT NULL DEFAULT 'media',
  estado ENUM('pendiente','en_proceso','en_espera','finalizada') NOT NULL DEFAULT 'pendiente',
  fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE,
  FOREIGN KEY (servicio_id) REFERENCES servicios(id) ON DELETE CASCADE,
  FOREIGN KEY (empleado_id) REFERENCES empleados(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 6. Tabla Historial (FORZANDO INNODB PARA QUE NUNCA FALLE)
CREATE TABLE historial (
  id INT AUTO_INCREMENT PRIMARY KEY,
  solicitud_id INT NOT NULL,
  usuario_id INT NULL,
  estado_anterior VARCHAR(50),
  estado_nuevo VARCHAR(50),
  fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (solicitud_id) REFERENCES solicitudes(id) ON DELETE CASCADE,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Datos de prueba (Servicios)
INSERT INTO servicios (nombre, descripcion, precio) VALUES
('Soporte técnico', 'Reparación y mantenimiento de equipos', 500.00),
('Instalación de redes', 'Cableado y configuración de red', 1200.00),
('Desarrollo web', 'Sitios y aplicaciones web', 3000.00),
('Mantenimiento preventivo', 'Revisión periódica de equipos', 400.00);
