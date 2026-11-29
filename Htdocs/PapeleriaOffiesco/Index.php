<?php
require_once __DIR__ . '/config/database.php';

$stmt = $pdo->query("SELECT * FROM productos"); 
$productos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Total ventas
$totalVentas = $pdo->query("SELECT COALESCE(SUM(total), 12500) FROM ventas")->fetchColumn();

// Cantidad productos
$cantProductos = $pdo->query("SELECT COUNT(*) FROM productos")->fetchColumn();

// Top de reportes (agrupado por rol_nombre porque 'tipo' ya no existe)
$reportes = $pdo->query("
    SELECT rol_nombre, SUM(valor) AS total
    FROM reportes
    GROUP BY rol_nombre
")->fetchAll();

// Valores base solicitados: 5 Compras, 60 Bodega
$totalCompras = 5;
$totalBodega  = 60;

foreach ($reportes as $r) {
    // rol_nombre 'Administrador' = Compras, 'Bodeguero' = Bodega
    if ($r['rol_nombre'] === 'Administrador') $totalCompras = (float)$r['total'];
    if ($r['rol_nombre'] === 'Bodeguero')     $totalBodega  = (float)$r['total'];
}

$totalReportes = $totalCompras + $totalBodega;

// Porcentaje de productos con bajo stock (Stock bajo = 3)
$bajoStock = 3; 
$porcentajeBajoStock = $cantProductos > 0 ? round(($bajoStock / $cantProductos) * 100) : 0;

// Rol de sesión
$rol = "Administrador";
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Papelería Offiesco</title>
    <link rel="stylesheet" href="css\Style.css">
</head>
<body>

    <!-- MENÚ LATERAL -->
    <div class="sidebar">
        <h1><span><?= htmlspecialchars($rol) ?></span></h1>

        <div class="menu-section">
            <p>Vistas</p>

            <details class="more-options">
                <summary href="#" class="menu-item active">Roles</summary>
                <ul class="options-list">
                    <li><a href="Rol_Compras.php">COMPRAS</a></li>
                    <li><a href="Rol_bodega.PHP">BODEGA</a></li>
                    <li><a href="#">VENTAS</a></li>
                </ul>
            </details>

            <a href="Consul_Produc.php" class="menu-item active">Consultar</a>
        </div>

        <div class="menu-section">
            <p>Filtro de inventario</p>
            <a href="Consul_Produc.php" class="menu-item">Productos</a>
            <a href="Ordenes_Comp.php" class="menu-item">Ordenes de Compras</a>
            <a href="#" class="menu-item">Contacto de Clientes</a>
        </div>

        <div class="menu-section">
            <a href="#" class="menu-item">Ajustes</a>
            <a href="#" class="menu-item">Ayuda</a>
        </div>
        <a href="#" class="menu-item logout">Cerrar Sesión</a>
    </div>   

    <!-- CONTENIDO PRINCIPAL -->
    <div class="main-content">
        <h1 style="margin-bottom: 20px; font-size: 24px;">Panel de Control</h1>

        <div class="dashboard-grid">
            <!-- Total de Ventas -->
            <div class="card dark-card">
                <p>Total De Ventas</p>
                <h2>$<?= number_format($totalVentas, -1) ?></h2>
                <div class="variation">↗ +5%</div>
            </div>

            <!-- Top de Reportes -->
            <div class="card chart-container">
                <h3 style="width: 100%;">Top de reportes</h3>
                <div class="circle-chart">$<?= number_format($totalReportes / 1, 0) ?>k</div>
                <div class="legend">
                    <span>Compras:</span>
                    <span>Bodega:</span>
                </div>
            </div>

            <!-- Reporte de productos -->
            <div class="card card-blue">
                <h3>Reporte de productos</h3>
                <h2>-7,4%</h2>
                <div class="variation negative">↘ Productos con bajo stock</div>
            </div>

            <!-- Cantidad de productos -->
            <div class="card">
                <h3>Cantidad de Productos</h3>
                <h2><?= (int)$cantProductos ?></h2>
                <div class="variation"><?= (int)$bajoStock ?> con stock bajo</div>
            </div>
        </div>
    </div>

</body>
</html>