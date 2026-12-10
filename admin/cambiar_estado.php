
<?php
session_start();
require_once "../conexion.php";

if (empty($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST" ||
    !hash_equals($_SESSION["csrf_token"] ?? "", $_POST["csrf_token"] ?? "")) {
    $_SESSION["mensaje"] = "Solicitud no válida.";
    header("Location: productos.php");
    exit;
}

$id = filter_var($_POST["producto_id"] ?? null, FILTER_VALIDATE_INT);
$agotado = filter_var($_POST["agotado"] ?? null, FILTER_VALIDATE_INT);

if (!$id || !in_array($agotado, [0, 1], true)) {
    $_SESSION["mensaje"] = "Datos incorrectos.";
    header("Location: productos.php");
    exit;
}

$stmt = $conexion->prepare("
    UPDATE productos
    SET agotado = ?
    WHERE id = ?
");

$stmt->execute([$agotado, $id]);

$_SESSION["mensaje"] = $agotado
    ? "Producto marcado como agotado."
    : "Producto habilitado nuevamente.";

header("Location: productos.php");
exit;
