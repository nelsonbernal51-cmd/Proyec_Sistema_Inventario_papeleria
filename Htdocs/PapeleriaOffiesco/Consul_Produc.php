<?php
require_once __DIR__ . '/config/database.php';

$accion = $_GET['accion'] ?? 'listar';
$rol = "Bodeguero"; // Coincide con el nombre en la tabla roles
$msg = $_GET['msg'] ?? '';
$error = '';

/* ========
   ELIMINAR
 */
if ($accion === 'eliminar') {
    $id = (int)($_GET['id'] ?? 0);
    if ($id > 0) {
        try {
            $stmt = $pdo->prepare("DELETE FROM productos WHERE id = ?");
            $stmt->execute([$id]);
        } catch (Exception $e) {
            header("Location: Consul_Produc.php?msg=error_delete");
            exit;
        }
    }
    header("Location: Consul_Produc.php?msg=eliminado");
    exit;
}

/* ========
   AGREGAR
 */
if ($accion === 'agregar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre    = trim($_POST['nombre'] ?? '');
    $stock     = (int)($_POST['stock'] ?? 0);
    $ubicacion = trim($_POST['ubicacion'] ?? 'Bodega');
    $precio    = (float)($_POST['precio'] ?? 0);

    if ($nombre === '' || $stock < 0 || $precio < 0) {
        $error = "Datos inválidos. Revisa nombre, stock y precio.";
    } else {
        $sql = "INSERT INTO productos (fecha_ingreso, nombre, stock, ubicacion, precio, rol_nombre) 
                VALUES (CURDATE(), ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$nombre, $stock, $ubicacion, $precio, $rol]);
        header("Location: Consul_Produc.php?msg=agregado");
        exit;
    }
}

/* =======
   EDITAR
 */
$productoEditar = null;
if ($accion === 'editar') {
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) { header("Location: Consul_Produc.php"); exit; }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $stock = (int)$_POST['stock'];
        $ubicacion = trim($_POST['ubicacion'] ?? 'Bodega');
        
        $stmt = $pdo->prepare("UPDATE productos SET nombre=?, stock=?, ubicacion=?, precio=? WHERE id=?");
        $stmt->execute([
            trim($_POST['nombre']),
            $stock,
            $ubicacion,
            (float)$_POST['precio'],
            $id
        ]);
        header("Location: Consul_Produc.php?msg=actualizado");
        exit;
    }

    $p = $pdo->prepare("SELECT * FROM productos WHERE id=?");
    $p->execute([$id]);
    $productoEditar = $p->fetch();
}

/* =======
   VENDER
 */
if ($accion === 'vender' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id       = (int)($_POST['producto_id'] ?? 0);
    $cantidad = (int)($_POST['stock_vender'] ?? 0); 

    try {
        $pdo->beginTransaction();
        
        // Bloqueamos el producto para evitar ventas simultáneas
        $stmt = $pdo->prepare("SELECT nombre, stock, precio FROM productos WHERE id=? FOR UPDATE");
        $stmt->execute([$id]);
        $p = $stmt->fetch();

        if (!$p) throw new Exception("El producto no existe.");
        if ($cantidad <= 0) throw new Exception("La cantidad debe ser mayor a cero.");
        if ($p['stock'] < $cantidad) throw new Exception("Stock insuficiente. Stock actual: " . $p['stock']);

        // Calculamos el total correctamente
        $total = $cantidad * $p['precio'];
        
        // Descripción automática para la venta
        $descripcion = "Venta de " . $p['nombre'] . " x" . $cantidad;
        
        // Insertamos la venta usando rol_nombre (nueva estructura)
        // En ventas: stock = cantidad vendida
        $sqlInsert = "INSERT INTO ventas (rol_nombre, producto_id, fecha, total, stock, descripcion) 
                      VALUES (?, ?, CURDATE(), ?, ?, ?)";
        $stmtInsert = $pdo->prepare($sqlInsert);
        $stmtInsert->execute([$rol, $id, $total, $cantidad, $descripcion]);
        
        $ventaId = $pdo->lastInsertId();

        // Insertamos también en orden_venta (nueva tabla)
        $sqlOrden = "INSERT INTO orden_venta (venta_id, id_producto, fecha, total, stock) 
                     VALUES (?, ?, CURDATE(), ?, ?)";
        $pdo->prepare($sqlOrden)->execute([$ventaId, $id, $total, $cantidad]);

        // Actualizamos el stock del producto
        $pdo->prepare("UPDATE productos SET stock = stock - ? WHERE id=?")->execute([$cantidad, $id]);
        
        $pdo->commit();
        header("Location: Consul_Produc.php?msg=venta");
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = $e->getMessage();
    }
}


/* =======
   OBTENER DATOS
 */
$productos = $pdo->query("SELECT * FROM productos ORDER BY id DESC")->fetchAll();
$productosVenta = [];
if ($accion === 'vender') {
    $productosVenta = $pdo->query("SELECT id, nombre, stock, precio FROM productos WHERE stock > 0")->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ECB_Bodega - Panel</title>
    <link rel="stylesheet" href="css\Consulta_PD.css">
</head>
<body>

    <!-- MENÚ LATERAL -->
    <div class="sidebar">
        <h2><span><?= htmlspecialchars($rol) ?></span></h2>
      <div class="menu-section">
            <p>Vistas</p>
            <a href="Index.php" class="menu-item">Volver</a>

            <a href="#" class="menu-item active">Reporte de estado de Productos
                <svg xmlns="http://www.w3.org/2000/svg" width="40" height="20" fill="currentColor" class="bi bi-list-nested" viewBox="0 0 16 16">
                <path fill-rule="evenodd" d="M4.5 11.5A.5.5 0 0 1 5 11h10a.5.5 0 0 1 0 1H5a.5.5 0 0 1-.5-.5m-2-4A.5.5 0 0 1 3 7h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5m-2-4A.5.5 0 0 1 1 3h10a.5.5 0 0 1 0 1H1a.5.5 0 0 1-.5-.5"/>
            </svg></a>

            <a href="Consul_Produc.php" class="menu-item active">Consultar
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-search" viewBox="0 0 16 16">
                <path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001q.044.06.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1 1 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0" class="Iconos"/>
            </svg></a>
        </div>

        <div class="menu-section">
            <p>Filtro de inventario</p>
            <a href="Consul_Produc.php"class="menu-item">Productos
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-bag-heart-fill" viewBox="0 0 16 16">
                <path d="M11.5 4v-.5a3.5 3.5 0 1 0-7 0V4H1v10a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V4zM8 1a2.5 2.5 0 0 1 2.5 2.5V4h-5v-.5A2.5 2.5 0 0 1 8 1m0 6.993c1.664-1.711 5.825 1.283 0 5.132-5.825-3.85-1.664-6.843 0-5.132"/>
            </svg></a>

            <a href="Ordenes_Comp.php"class="menu-item">Ordenes de Compras
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-receipt" viewBox="0 0 16 16">
                <path d="M1.92.506a.5.5 0 0 1 .434.14L3 1.293l.646-.647a.5.5 0 0 1 .708 0L5 1.293l.646-.647a.5.5 0 0 1 .708 0L7 1.293l.646-.647a.5.5 0 0 1 .708 0L9 1.293l.646-.647a.5.5 0 0 1 .708 0l.646.647.646-.647a.5.5 0 0 1 .708 0l.646.647.646-.647a.5.5 0 0 1 .801.13l.5 1A.5.5 0 0 1 15 2v12a.5.5 0 0 1-.053.224l-.5 1a.5.5 0 0 1-.8.13L13 14.707l-.646.647a.5.5 0 0 1-.708 0L11 14.707l-.646.647a.5.5 0 0 1-.708 0L9 14.707l-.646.647a.5.5 0 0 1-.708 0L7 14.707l-.646.647a.5.5 0 0 1-.708 0L5 14.707l-.646.647a.5.5 0 0 1-.708 0L3 14.707l-.646.647a.5.5 0 0 1-.801-.13l-.5-1A.5.5 0 0 1 1 14V2a.5.5 0 0 1 .053-.224l.5-1a.5.5 0 0 1 .367-.27m.217 1.338L2 2.118v11.764l.137.274.51-.51a.5.5 0 0 1 .707 0l.646.647.646-.646a.5.5 0 0 1 .708 0l.646.646.646-.646a.5.5 0 0 1 .708 0l.646.646.646-.646a.5.5 0 0 1 .708 0l.646.646.646-.646a.5.5 0 0 1 .708 0l.646.646.646-.646a.5.5 0 0 1 .708 0l.509.509.137-.274V2.118l-.137-.274-.51.51a.5.5 0 0 1-.707 0L12 1.707l-.646.647a.5.5 0 0 1-.708 0L10 1.707l-.646.647a.5.5 0 0 1-.708 0L8 1.707l-.646.647a.5.5 0 0 1-.708 0L6 1.707l-.646.647a.5.5 0 0 1-.708 0L4 1.707l-.646.647a.5.5 0 0 1-.708 0z"/>
                <path d="M3 4.5a.5.5 0 0 1 .5-.5h6a.5.5 0 1 1 0 1h-6a.5.5 0 0 1-.5-.5m0 2a.5.5 0 0 1 .5-.5h6a.5.5 0 1 1 0 1h-6a.5.5 0 0 1-.5-.5m0 2a.5.5 0 0 1 .5-.5h6a.5.5 0 1 1 0 1h-6a.5.5 0 0 1-.5-.5m0 2a.5.5 0 0 1 .5-.5h6a.5.5 0 0 1 0 1h-6a.5.5 0 0 1-.5-.5m8-6a.5.5 0 0 1 .5-.5h1a.5.5 0 0 1 0 1h-1a.5.5 0 0 1-.5-.5m0 2a.5.5 0 0 1 .5-.5h1a.5.5 0 0 1 0 1h-1a.5.5 0 0 1-.5-.5m0 2a.5.5 0 0 1 .5-.5h1a.5.5 0 0 1 0 1h-1a.5.5 0 0 1-.5-.5m0 2a.5.5 0 0 1 .5-.5h1a.5.5 0 0 1 0 1h-1a.5.5 0 0 1-.5-.5"/>
            </svg></a>

            <a href="#" class="menu-item">Contacto de Clientes
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-people" viewBox="0 0 16 16">
                <path d="M15 14s1 0 1-1-1-4-5-4-5 3-5 4 1 1 1 1zm-7.978-1L7 12.996c.001-.264.167-1.03.76-1.72C8.312 10.629 9.282 10 11 10c1.717 0 2.687.63 3.24 1.276.593.69.758 1.457.76 1.72l-.008.002-.014.002zM11 7a2 2 0 1 0 0-4 2 2 0 0 0 0 4m3-2a3 3 0 1 1-6 0 3 3 0 0 1 6 0M6.936 9.28a6 6 0 0 0-1.23-.247A7 7 0 0 0 5 9c-4 0-5 3-5 4q0 1 1 1h4.216A2.24 2.24 0 0 1 5 13c0-1.01.377-2.042 1.09-2.904.243-.294.526-.569.846-.816M4.92 10A5.5 5.5 0 0 0 4 13H1c0-.26.164-1.03.76-1.724.545-.636 1.492-1.256 3.16-1.275ZM1.5 5.5a3 3 0 1 1 6 0 3 3 0 0 1-6 0m3-2a2 2 0 1 0 0 4 2 2 0 0 0 0-4"/>
            </svg></a>
        </div>

        <div class="menu-section">
            <a href="#" class="menu-item">Ajustes
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-gear" viewBox="0 0 16 16">
                <path d="M8 4.754a3.246 3.246 0 1 0 0 6.492 3.246 3.246 0 0 0 0-6.492M5.754 8a2.246 2.246 0 1 1 4.492 0 2.246 2.246 0 0 1-4.492 0"/>
                <path d="M9.796 1.343c-.527-1.79-3.065-1.79-3.592 0l-.094.319a.873.873 0 0 1-1.255.52l-.292-.16c-1.64-.892-3.433.902-2.54 2.541l.159.292a.873.873 0 0 1-.52 1.255l-.319.094c-1.79.527-1.79 3.065 0 3.592l.319.094a.873.873 0 0 1 .52 1.255l-.16.292c-.892 1.64.901 3.434 2.541 2.54l.292-.159a.873.873 0 0 1 1.255.52l.094.319c.527 1.79 3.065 1.79 3.592 0l.094-.319a.873.873 0 0 1 1.255-.52l.292.16c1.64.893 3.434-.902 2.54-2.541l-.159-.292a.873.873 0 0 1 .52-1.255l.319-.094c1.79-.527 1.79-3.065 0-3.592l-.319-.094a.873.873 0 0 1-.52-1.255l.16-.292c.893-1.64-.902-3.433-2.541-2.54l-.292.159a.873.873 0 0 1-1.255-.52zm-2.633.283c.246-.835 1.428-.835 1.674 0l.094.319a1.873 1.873 0 0 0 2.693 1.115l.291-.16c.764-.415 1.6.42 1.184 1.185l-.159.292a1.873 1.873 0 0 0 1.116 2.692l.318.094c.835.246.835 1.428 0 1.674l-.319.094a1.873 1.873 0 0 0-1.115 2.693l.16.291c.415.764-.42 1.6-1.185 1.184l-.291-.159a1.873 1.873 0 0 0-2.693 1.116l-.094.318c-.246.835-1.428.835-1.674 0l-.094-.319a1.873 1.873 0 0 0-2.692-1.115l-.292.16c-.764.415-1.6-.42-1.184-1.185l.159-.291A1.873 1.873 0 0 0 1.945 8.93l-.319-.094c-.835-.246-.835-1.428 0-1.674l.319-.094A1.873 1.873 0 0 0 3.06 4.377l-.16-.292c-.415-.764.42-1.6 1.185-1.184l.292.159a1.873 1.873 0 0 0 2.692-1.115z"/>
            </svg></a>

            <a href="#" class="menu-item">Ayuda
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-patch-question" viewBox="0 0 16 16">
                <path d="M8.05 9.6c.336 0 .504-.24.554-.627.04-.534.198-.815.847-1.26.673-.475 1.049-1.09 1.049-1.986 0-1.325-.92-2.227-2.262-2.227-1.02 0-1.792.492-2.1 1.29A1.7 1.7 0 0 0 6 5.48c0 .393.203.64.545.64.272 0 .455-.147.564-.51.158-.592.525-.915 1.074-.915.61 0 1.03.446 1.03 1.084 0 .563-.208.885-.822 1.325-.619.433-.926.914-.926 1.64v.111c0 .428.208.745.585.745"/>
                <path d="m10.273 2.513-.921-.944.715-.698.622.637.89-.011a2.89 2.89 0 0 1 2.924 2.924l-.01.89.636.622a2.89 2.89 0 0 1 0 4.134l-.637.622.011.89a2.89 2.89 0 0 1-2.924 2.924l-.89-.01-.622.636a2.89 2.89 0 0 1-4.134 0l-.622-.637-.89.011a2.89 2.89 0 0 1-2.924-2.924l.01-.89-.636-.622a2.89 2.89 0 0 1 0-4.134l.637-.622-.011-.89a2.89 2.89 0 0 1 2.924-2.924l.89.01.622-.636a2.89 2.89 0 0 1 4.134 0l-.715.698a1.89 1.89 0 0 0-2.704 0l-.92.944-1.32-.016a1.89 1.89 0 0 0-1.911 1.912l.016 1.318-.944.921a1.89 1.89 0 0 0 0 2.704l.944.92-.016 1.32a1.89 1.89 0 0 0 1.912 1.911l1.318-.016.921.944a1.89 1.89 0 0 0 2.704 0l.92-.944 1.32.016a1.89 1.89 0 0 0 1.911-1.912l-.016-1.318.944-.921a1.89 1.89 0 0 0 0-2.704l-.944-.92.016-1.32a1.89 1.89 0 0 0-1.912-1.911z"/>
                <path d="M7.001 11a1 1 0 1 1 2 0 1 1 0 0 1-2 0"/>
            </svg></a>
        </div>
        <a href="#" class="menu-item logout">Cerrar Sesión</a>
    </div>   




    <!-- CONTENIDO PRINCIPAL -->
    <div class="main-content">
        <h1>Panel de Control</h1>

        <?php if ($msg === 'agregado'): ?><p class="alerta-exito">Producto agregado correctamente.</p><?php endif; ?>
        <?php if ($msg === 'actualizado'): ?><p class="alerta-exito">Producto actualizado correctamente.</p><?php endif; ?>
        <?php if ($msg === 'eliminado'): ?><p class="alerta-exito">Producto eliminado correctamente.</p><?php endif; ?>
        <?php if ($msg === 'venta'): ?><p class="alerta-exito">Venta registrada correctamente.</p><?php endif; ?>
        <?php if ($msg === 'error_delete'): ?><p class="alerta-error">No se puede eliminar: el producto tiene ventas/reportes asociados.</p><?php endif; ?>
        <?php if (!empty($error)): ?><p class="alerta-error"><?= htmlspecialchars($error) ?></p><?php endif; ?>

        <div class="buscador-lateral">
            <input type="text" placeholder="Consultar..." class="input-busqueda">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="icono-lupa" viewBox="0 0 16 16">
                <path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001q.044.06.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1 1 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0"/>
            </svg>
        </div>

        <!--  VISTA: LISTAR  -->
        <?php if ($accion === 'listar'): ?>
            <div class="contenedor-tabla">
                <h2>Inventario de Productos</h2>

                <div class="acciones-tabla">
                    <a href="Consul_Produc.php?accion=agregar" class="btn btn-primario">Agregar Producto</a>
                    <a href="Consul_Produc.php?accion=vender"  class="btn btn-secundario">Vender Producto</a>
                </div>

                <table class="tabla-inventario">
                    <thead>
                        <tr>
                            <th>Fecha Ingreso</th>
                            <th>Nombre Producto</th>
                            <th>Stock</th>
                            <th>Ubicación</th>
                            <th>Precio</th>
                            <th>Rol</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($productos)): ?>
                            <tr><td colspan="7" style="text-align:center;">No hay productos registrados.</td></tr>
                        <?php else: ?>
                            <?php foreach ($productos as $p): ?>
                                <tr>
                                    <td><?= htmlspecialchars($p['fecha_ingreso'] ?? '—') ?></td>
                                    <td><?= htmlspecialchars($p['nombre']) ?></td>
                                    <td><?= (int)($p['stock'] ?? 0) ?></td>
                                    <td><?= htmlspecialchars($p['ubicacion'] ?? '—') ?></td>
                                    <td>$<?= number_format((float)($p['precio'] ?? 0), 2, ',', '.') ?></td>
                                    <td><?= htmlspecialchars($p['rol_nombre'] ?? '—') ?></td>
                                    <td class="acciones-fila">
                                        <a href="Consul_Produc.php?accion=editar&id=<?= (int)$p['id'] ?>" class="btn-mini btn-editar">Editar</a>
                                        <a href="Consul_Produc.php?accion=eliminar&id=<?= (int)$p['id'] ?>" class="btn-mini btn-eliminar" onclick="return confirm('¿Eliminar este producto?');">Eliminar</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <!--  VISTA: AGREGAR  -->
        <?php if ($accion === 'agregar'): ?>
            <div class="contenedor-tabla">
                <h2>Agregar Producto</h2>
                <form method="POST" action="Consul_Produc.php?accion=agregar" class="form-producto">
                    <label>Nombre producto <input name="nombre" required></label>
                    <label>Stock <input name="stock" type="number" min="0" required></label>
                    <label>Ubicación 
                        <select name="ubicacion" required>
                            <option value="Bodega">Bodega</option>
                            <option value="Tienda">Tienda</option>
                            <option value="—">—</option>
                        </select>
                    </label>
                    <label>Precio <input name="precio" type="number" step="0.01" min="0" required></label>
                    <div class="form-botones">
                        <button type="submit" class="btn btn-primario">Guardar</button>
                        <a href="Consul_Produc.php" class="btn btn-neutro">Cancelar</a>
                    </div>
                </form>
            </div>
        <?php endif; ?>

        <!--  VISTA: EDITAR  -->
        <?php if ($accion === 'editar' && $productoEditar): ?>
            <div class="contenedor-tabla">
                <h2>Editar Producto</h2>
                <form method="POST" action="Consul_Produc.php?accion=editar&id=<?= (int)$productoEditar['id'] ?>" class="form-producto">
                    <label>Nombre producto <input name="nombre" value="<?= htmlspecialchars($productoEditar['nombre']) ?>" required></label>
                    <label>Stock <input name="stock" type="number" min="0" value="<?= (int)($productoEditar['stock'] ?? 0) ?>" required></label>
                    <label>Ubicación 
                        <select name="ubicacion" required>
                            <option value="Bodega" <?= (($productoEditar['ubicacion'] ?? '') === 'Bodega') ? 'selected' : '' ?>>Bodega</option>
                            <option value="Tienda"  <?= (($productoEditar['ubicacion'] ?? '') === 'Tienda')  ? 'selected' : '' ?>>Tienda</option>
                            <option value="—"       <?= (($productoEditar['ubicacion'] ?? '') === '—')       ? 'selected' : '' ?>>—</option>
                        </select>
                    </label>
                    <label>Precio <input name="precio" type="number" step="0.01" min="0" value="<?= (float)($productoEditar['precio'] ?? 0) ?>" required></label>
                    <div class="form-botones">
                        <button type="submit" class="btn btn-primario">Actualizar</button>
                        <a href="Consul_Produc.php" class="btn btn-neutro">Cancelar</a>
                    </div>
                </form>
            </div>
        <?php endif; ?>

        <!--  VISTA: VENDER  -->
        <?php if ($accion === 'vender'): ?>
            <div class="contenedor-tabla">
                <h2>Vender Producto</h2>
                <?php if (empty($productosVenta)): ?>
                    <p class="alerta-error">No hay productos con stock disponible para vender.</p>
                <?php else: ?>
                    <form method="POST" action="Consul_Produc.php?accion=vender" class="form-producto">
                        <label>Producto
                            <select name="producto_id" required>
                                <?php foreach ($productosVenta as $pv): ?>
                                    <option value="<?= (int)$pv['id'] ?>">
                                        <?= htmlspecialchars($pv['nombre']) ?> — Stock: <?= (int)($pv['stock'] ?? 0) ?> — $<?= number_format((float)($pv['precio'] ?? 0), 2, ',', '.') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>Cantidad a vender <input name="stock_vender" type="number" min="1" required></label>
                        <div class="form-botones">
                            <button type="submit" class="btn btn-primario">Vender</button>
                            <a href="Consul_Produc.php" class="btn btn-neutro">Cancelar</a>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>