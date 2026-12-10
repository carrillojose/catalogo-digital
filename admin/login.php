
<?php
session_start();

if (!empty($_SESSION["admin_id"])) {
    header("Location: panel.php");
    exit;
}

$mensaje = $_SESSION["login_error"] ?? "";
unset($_SESSION["login_error"]);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso administrativo</title>
    <link rel="stylesheet" href="css/admin.css">
</head>
<body class="login-body">

<div class="login-contenedor">

    <div class="login-logo">
        <img src="../img/logo_gians.png" alt="Logo de la tienda">
    </div>

    <span class="login-subtitulo">PANEL ADMINISTRATIVO</span>
    <h1>Bienvenido</h1>
    <p>Ingresa tus credenciales para continuar.</p>

    <?php if ($mensaje): ?>
        <div class="mensaje">
            <?= htmlspecialchars($mensaje) ?>
        </div>
    <?php endif; ?>

    <form action="verificar.php" method="POST">

        <label>Usuario</label>
        <input type="text" name="usuario" required autocomplete="username">

        <label>Contraseña</label>
        <input type="password" name="password" required autocomplete="current-password">

        <button type="submit">Ingresar al panel</button>

    </form>

    <a href="../index.php" class="volver-tienda">Volver a la tienda</a>

</div>

</body>
</html>
