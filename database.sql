DROP DATABASE IF EXISTS homebit_db;
CREATE DATABASE homebit_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE homebit_db;

CREATE TABLE usuarios (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    nombres VARCHAR(80) NOT NULL,
    apellidos VARCHAR(80) NOT NULL,
    tipo_doc VARCHAR(10) NOT NULL DEFAULT 'CC',
    n_doc VARCHAR(30) NOT NULL,
    telefono VARCHAR(30) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    rol ENUM('Cliente', 'Administrador') DEFAULT 'Cliente',
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE propiedades (
    id_inmueble INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(150) NOT NULL,
    tipo ENUM('Casa', 'Apartamento') NOT NULL,
    ciudad VARCHAR(80) NOT NULL,
    direccion VARCHAR(150) NOT NULL,
    precio BIGINT NOT NULL,
    estado ENUM('Disponible', 'Reservado', 'Vendido', 'Borrador') DEFAULT 'Disponible',
    foto TEXT NOT NULL,
    descripcion TEXT NOT NULL,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE visitas (
    id_visita INT AUTO_INCREMENT PRIMARY KEY,
    id_inmueble INT NOT NULL,
    cliente_email VARCHAR(150) NOT NULL,
    cliente_nombre VARCHAR(150) NOT NULL,
    fecha DATE NOT NULL,
    hora VARCHAR(20) NOT NULL,
    notas TEXT,
    estado ENUM('Programada', 'Confirmada', 'Realizada', 'Cancelada') DEFAULT 'Programada',
    FOREIGN KEY (id_inmueble) REFERENCES propiedades(id_inmueble) ON DELETE CASCADE
);

CREATE TABLE solicitudes (
    id_solicitud INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL,
    tipo VARCHAR(80) NOT NULL,
    mensaje TEXT NOT NULL,
    estado ENUM('Pendiente', 'En Gestión', 'Atendida') DEFAULT 'Pendiente',
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE procesos (
    id_proceso INT AUTO_INCREMENT PRIMARY KEY,
    id_inmueble INT NOT NULL,
    modalidad ENUM('Compra', 'Arriendo') NOT NULL,
    cliente_email VARCHAR(150) NOT NULL,
    cliente_nombre VARCHAR(150) NOT NULL,
    estado VARCHAR(60) DEFAULT 'En Revisión',
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_inmueble) REFERENCES propiedades(id_inmueble) ON DELETE CASCADE
);

INSERT INTO usuarios (nombres, apellidos, tipo_doc, n_doc, telefono, email, password, rol) VALUES
('Laura Sofía', 'Mendoza', 'CC', '1012345678', '3001234567', 'cliente@homebit.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Cliente'),
('Administrador', 'Homebit', 'CC', '1000000001', '3175329929', 'admin@homebit.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrador');

INSERT INTO propiedades (titulo, tipo, ciudad, direccion, precio, estado, foto, descripcion) VALUES
('Apartamento Mirador de los Cerros', 'Apartamento', 'Bogotá', 'Carrera 7 # 84-20, Rosales', 1850000000, 'Disponible', 'https://images.unsplash.com/photo-1512917774080-9991f1c4c750?auto=format&fit=crop&w=1200&q=85', 'Apartamento dúplex con terraza panorámica hacia los cerros orientales, ascensor privado y cocina italiana.'),
('Casa Brisa del Caribe', 'Casa', 'Cartagena', 'Zona Norte, Manzanillo del Mar', 2450000000, 'Disponible', 'https://images.unsplash.com/photo-1613490493576-7fde63acd811?auto=format&fit=crop&w=1200&q=85', 'Casa contemporánea frente al mar con piscina privada, cubierta de madera natural y cuatro habitaciones.'),
('Casa Reserva del Bosque', 'Casa', 'La Calera', 'Km 8 Vía La Calera, Condominio Alto Verde', 1320000000, 'Disponible', 'https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=1200&q=85', 'Residencia campestre de arquitectura en concreto visto y ventanales piso a techo con vista a la sabana.'),
('Apartamento Loft El Poblado', 'Apartamento', 'Medellín', 'Calle 10 Sur # 32-45, El Poblado', 580000000, 'Disponible', 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1200&q=85', 'Apartamento moderno con balcón amplio, acabados en piedra natural y coworking.'),
('Casa Horizonte Tayrona', 'Casa', 'Santa Marta', 'Sector Bello Horizonte, Calle 115', 1480000000, 'Reservado', 'https://images.unsplash.com/photo-1600566753190-17f0baa2a6c3?auto=format&fit=crop&w=1200&q=85', 'Casa vacacional minimalista con acceso directo a la playa y terraza social equipada.'),
('Apartamento Parque El Virrey', 'Apartamento', 'Bogotá', 'Calle 88 # 14-30, Chicó Norte', 920000000, 'Disponible', 'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=1200&q=85', 'Apartamento exterior frente al Parque El Virrey con iluminación natural y vigilancia 24 horas.');