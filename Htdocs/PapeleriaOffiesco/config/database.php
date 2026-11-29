<?php
// config/database.php
$host = 'localhost';
$dbname = 'offiesco_db';   // nombre real de tu BD
$user = 'root';
$pass = '';                        // en XAMPP suele estar vacío

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die(" Error de conexión: " . $e->getMessage());
}
?>