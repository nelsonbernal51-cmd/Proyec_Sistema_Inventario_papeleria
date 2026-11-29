<?php
require_once __DIR__ . 'config/database.phpp';

echo "Conexión exitosa a la BD<br><br>";
echo "<b>Tablas encontradas:</b><br>";
$tablas = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
foreach ($tablas as $t) echo "• $t<br>";

echo "<br><b>Columnas de productos:</b><br>";
foreach ($pdo->query("DESCRIBE productos") as $c) {
    echo "• {$c['Field']} ({$c['Type']})<br>";
}

echo "<br><b>Columnas de ventas:</b><br>";
foreach ($pdo->query("DESCRIBE ventas") as $c) {
    echo "• {$c['Field']} ({$c['Type']})<br>";
}