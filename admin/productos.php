
<?php
session_start();
require_once "../conexion.php";

if (empty($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

$productos = $conexion->query("
    SELECT p.*, c.nombre AS categoria
    FROM productos p
    INNER JOIN categorias c ON p.categoria_id = c.id
    ORDER BY p.id DESC
")->fetchAll();

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$mensaje = $_SESSION["mensaje"] ?? "";
unset($_SESSION["mensaje"]);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Productos | Administración</title>
    <link rel="stylesheet" href="css/admin.css">
</head>
<body class="admin-body">

<aside class="sidebar">

    <div class="sidebar-logo">
        <img src="../img/logo_gians.png" alt="Logo">
    </div>

    <span class="sidebar-etiqueta">ADMINISTRACIÓN</span>

    <nav>
        <a href="panel.php">▦ Dashboard</a>
        <a href="productos.php" class="activo">▣ Productos</a>
        <a href="categorias.php">▤ Categorías</a>
    </nav>

    <a href="cerrar_sesion.php" class="sidebar-salir">
        Cerrar sesión
    </a>

</aside>

<main class="admin-contenido">

    <header class="admin-header">
        <div>
            <span class="admin-kicker">CATÁLOGO</span>
            <h1>Mis productos</h1>
            <p>Administra los productos de tu tienda.</p>
        </div>

        <a href="agregar_producto.php" class="btn-tienda">
            + Agregar producto
        </a>
    </header>

    <?php if ($mensaje): ?>
        <div class="mensaje">
            <?= htmlspecialchars($mensaje) ?>
        </div>
    <?php endif; ?>

    <section class="tabla-contenedor">

        <div class="tabla-titulo">
            <h2>Productos registrados</h2>
            <span><?= count($productos) ?> productos</span>
        </div>

        <div class="tabla-scroll">

            <table class="tabla-productos">

                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Categoría</th>
                        <th>Precio unidad</th>
                        <th>Precio mayor</th>
                        <th>Disponibilidad</th>
                        <th>Acciones</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (count($productos) > 0): ?>

                    <?php foreach ($productos as $producto): ?>

                    <tr>

                        <td>
                            <div class="producto-tabla">

                                <?php if (!empty($producto["imagen_principal"])): ?>
                                    <img
                                        src="../uploads/productos/<?= htmlspecialchars($producto["imagen_principal"]) ?>"
                                        alt="Producto"
                                    >
                                <?php else: ?>
                                    <div class="imagen-vacia">Sin foto</div>
                                <?php endif; ?>

                                <strong>
                                    <?= htmlspecialchars($producto["nombre"]) ?>
                                </strong>

                            </div>
                        </td>

                        <td><?= htmlspecialchars($producto["categoria"]) ?></td>

                        <td>
                            S/ <?= number_format($producto["precio_unidad"], 2) ?>
                        </td>

                        <td>
                            S/ <?= number_format($producto["precio_mayor"], 2) ?>
                        </td>

                        <td>
                            <?php if ($producto["estado"] == 0): ?>
                                <span class="estado-producto oculto">Oculto</span>
                            <?php elseif ($producto["agotado"] == 1): ?>
                                <span class="estado-producto agotado">Agotado</span>
                            <?php else: ?>
                                <span class="estado-producto disponible">Disponible</span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <div class="acciones-producto">

                                <form action="cambiar_estado.php" method="POST">

                                    <input type="hidden" name="csrf_token"
                                           value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">

                                    <input type="hidden" name="producto_id"
                                           value="<?= (int)$producto["id"] ?>">

                                    <input type="hidden" name="agotado"
                                           value="<?= $producto["agotado"] ? 0 : 1 ?>">

                                    <button type="submit"
                                        class="btn-estado <?= $producto["agotado"] ? "btn-disponible" : "btn-agotado" ?>">

                                        <?= $producto["agotado"] ? "Habilitar" : "Marcar agotado" ?>

                                    </button>

                                </form>

                            </div>
                        </td>

                    </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" class="tabla-vacia">
                            Todavía no tienes productos registrados.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>

        </div>

    </section>

</main>

</body>
</html>
