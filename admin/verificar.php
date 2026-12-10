
<?php
session_start();
require_once "../conexion.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: login.php");
    exit;
}

$usuario = trim($_POST["usuario"] ?? "");
$password = $_POST["password"] ?? "";

$sql = "SELECT * FROM administradores WHERE usuario = :usuario LIMIT 1";
$stmt = $conexion->prepare($sql);
$stmt->execute([":usuario" => $usuario]);

$admin = $stmt->fetch();

if ($admin && password_verify($password, $admin["password"])) {

    session_regenerate_id(true);

    $_SESSION["admin_id"] = $admin["id"];
    $_SESSION["admin_usuario"] = $admin["usuario"];

    header("Location: panel.php");
    exit;
}

$_SESSION["login_error"] = "Usuario o contraseña incorrectos.";

header("Location: login.php");
exit;
