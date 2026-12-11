
<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

require_once "../conexion.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: categorias.php");
    exit;
}

$token = $_POST["csrf_token"] ?? "";

if (
    empty($token) ||
    !hash_equals($_SESSION["csrf_token"] ?? "", $token)
) {
    die("Solicitud no válida.");
}

$id = filter_var($_POST["categoria_id"] ?? null, FILTER_VALIDATE_INT);
$estado = $_POST["estado"] ?? "";

if (!$id || !in_array($estado, ["0", "1"], true)) {
    $_SESSION["mensaje_categoria"] = "Datos no válidos.";
    header("Location: categorias.php");
    exit;
}

$consulta = $conexion->prepare(
    "UPDATE categorias SET estado = ? WHERE id = ?"
);

$consulta->execute([(int)$estado, $id]);

$_SESSION["mensaje_categoria"] = "Estado de categoría actualizado.";

header("Location: categorias.php");
exit;
