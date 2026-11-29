CREATE DATABASE IF NOT EXISTS offiesco_db 
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE offiesco_db;

CREATE TABLE roles (
    rol_nombre VARCHAR(50) NOT NULL    PRIMARY KEY,,
    descripcion VARCHAR(150),
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO roles (rol_nombre, descripcion) VALUES
('Administrador', 'Acceso total al sistema'),
('Vendedor', 'Acceso a ventas y productos'),
('Bodeguero', 'Acceso a inventario');

CREATE TABLE reportes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    rol_nombre  Varchar (50) NOT NULL,
    producto_id INT NOT NULL,
    descripcion VARCHAR(255) NOT NULL,
    fecha DATE NOT NULL,
    valor DECIMAL(12,2) NOT NULL,
    FOREIGN KEY (rol_nombre) REFERENCES roles(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE RESTRICT ON UPDATE CASCADE
);

CREATE TABLE productos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fecha_ingreso DATE NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    ubicacion VARCHAR(50) DEFAULT '—',
    stock INT NOT NULL DEFAULT 0,
    precio DECIMAL(10,2) NOT NULL,
    rol_nombre INT NOT NULL,
    FOREIGN KEY (rol_nombre) REFERENCES roles(id) ON DELETE RESTRICT ON UPDATE CASCADE
);

-- Insertando los productos exactos de la Imagen 2
INSERT INTO productos (fecha_ingreso, nombre, ubicacion, stock, precio, rol_nombre) VALUES
(CURDATE(), 'cuaderno postman', '—', 70, 5500.00, 'Administrador' ),
(CURDATE(), 'Bisturin', '—', 67, 5000.00, 'Administrador' ),
(CURDATE(), 'Pega Notas', '—', 50, 5000.00, 'Administrador' ),
(CURDATE(), 'Marcador permanente', '—', 35, 3200.00, 'Administrador' ),
(CURDATE(), 'Borrador', '—', 46, 800.00, 'Administrador' ,
(CURDATE(), 'Lapicero negro', '—', 150, 1200.00, 'Administrador' ),
(CURDATE(), 'Cuaderno 100 hojas', '—', 80, 3500.00, 'Administrador' );

INSERT INTO reportes (rol_nombre, producto_id, descripcion, fecha, valor) VALUES
('Administrador' , 1, 'Reporte de compras mensuales - Cuaderno Postman', CURDATE(), 4200.00),
('Administrador' , 2, 'Reporte de inventario bodega - Bisturin', CURDATE(), 2000.00);

CREATE TABLE ventas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    rol_nombre Varchar (50) INT NOT NULL,
    producto_id INT NOT NULL, 
    fecha DATE NOT NULL,
    total DECIMAL(12,2) NOT NULL,
    descripcion VARCHAR(255) NOT NULL,
    FOREIGN KEY (rol_nombre) REFERENCES roles(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE RESTRICT ON UPDATE CASCADE
);

INSERT INTO ventas (rol_nombre , producto_id, fecha, total, descripcion) VALUES
('Administrador' , 5, CURDATE(), 3200.00, 'Recente #1 - Venta de Borradores'),
('Administrador' , 2, CURDATE(), 15000.00, 'Recente #2 - Venta de Bisturin'),
('Administrador' 5, CURDATE(), 3200.00, 'Recente #4 - Venta de Borradores');

CREATE TABLE orden_venta (
    id INT AUTO_INCREMENT PRIMARY KEY,
    venta_id INT NOT NULL,
    id_producto INT NOT NULL,
    fecha DATE NOT NULL,
    total DECIMAL(12,2) NOT NULL,
    FOREIGN KEY (venta_id) REFERENCES ventas(id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_producto) REFERENCES productos(id) ON DELETE RESTRICT ON UPDATE CASCADE
);


INSERT INTO orden_venta (venta_id, id_producto, fecha, total) VALUES
(1, 5, CURDATE(), 3200.00),
(2, 2, CURDATE(), 15000.00),
(3, 5, CURDATE(), 3200.00);                                                                                                                                                                                                             QUE TODA ESTA BACE DE DATOS FUNCIONE