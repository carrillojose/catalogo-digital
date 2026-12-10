
<?php
session_start();
require_once "../conexion.php";

if (empty($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

$totalProductos = $conexion->query(
    "SELECT COUNT(*) FROM productos"
)->fetchColumn();

$totalCategorias = $conexion->query(
    "SELECT COUNT(*) FROM categorias"
)->fetchColumn();

$totalAgotados = $conexion->query(
    "SELECT COUNT(*) FROM productos WHERE agotado = 1"
)->fetchColumn();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel administrativo</title>
    <link rel="stylesheet" href="css/admin.css">
</head>
<body class="admin-body">

<aside class="sidebar">

    <div class="sidebar-logo">
        <img src="../img/fondo-footer.png" alt="Logo">
    </div>

    <span class="sidebar-etiqueta">ADMINISTRACIÓN</span>

    <nav>
        <a href="panel.php" class="activo">▦ Dashboard</a>
        <a href="productos.php">▣ Productos</a>
        <a href="categorias.php">▤ Categorías</a>
    </nav>

    <a href="cerrar_sesion.php" class="sidebar-salir">
        Cerrar sesión
    </a>

</aside>

<main class="admin-contenido">

    <header class="admin-header">
        <div>
            <span class="admin-kicker">RESUMEN GENERAL</span>
            <h1>Panel administrativo</h1>
            <p>Bienvenido, <?= htmlspecialchars($_SESSION["admin_usuario"]) ?>.</p>
        </div>

        <a href="../index.php" target="_blank" class="btn-tienda">
            Ver mi tienda ↗
        </a>
    </header>

    <section class="estadisticas">

        <article class="estadistica">
            <span>Total de productos</span>
            <strong><?= $totalProductos ?></strong>
            <small>Productos registrados</small>
        </article>

        <article class="estadistica">
            <span>Categorías</span>
            <strong><?= $totalCategorias ?></strong>
            <small>Categorías registradas</small>
        </article>

        <article class="estadistica estadistica-agotado">
            <span>Productos agotados</span>
            <strong><?= $totalAgotados ?></strong>
            <small>Sin disponibilidad</small>
        </article>

    </section>

    <section class="admin-bienvenida">
        <span>GESTIONA TU CATÁLOGO</span>
        <h2>Todo tu negocio en un solo lugar.</h2>
        <p>
            Administra tus productos, fotografías, categorías
            y precios desde este panel.
        </p>

        <a href="productos.php">Administrar productos →</a>
    </section>

</main>

</body>
</html>
