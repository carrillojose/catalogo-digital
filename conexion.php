
<?php

$host = "127.0.0.1";
$puerto = "3307";
$db = "catalogo_digital";
$user = "root";
$password = "";

try {

    $conexion = new PDO(
        "mysql:host=$host;port=$puerto;dbname=$db;charset=utf8mb4",
        $user,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

} catch (PDOException $e) {

    die("ERROR DE CONEXION: " . $e->getMessage());

}
