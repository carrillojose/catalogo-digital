
<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

require_once "../conexion.php";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// AGREGAR CATEGORÍA
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["agregar_categoria"])) {

    if (
        empty($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        die("Solicitud no válida.");
    }

    $nombre = trim($_POST["nombre"] ?? "");
    $descripcion = trim($_POST["descripcion"] ?? "");

    if ($nombre === "") {
        $_SESSION["mensaje_categoria"] = "Escribe el nombre de la categoría.";
    } else {
        $consulta = $conexion->prepare(
            "INSERT INTO categorias (nombre, descripcion, estado)
             VALUES (?, ?, 1)"
        );

        $consulta->execute([$nombre, $descripcion]);

        $_SESSION["mensaje_categoria"] = "Categoría agregada correctamente.";
    }

    header("Location: categorias.php");
    exit;
}

// LISTAR CATEGORÍAS
$categorias = $conexion->query(
    "SELECT c.*,
    (SELECT COUNT(*) FROM productos p WHERE p.categoria_id = c.id) AS total_productos
    FROM categorias c
    ORDER BY c.id DESC"
)->fetchAll();

$mensaje = $_SESSION["mensaje_categoria"] ?? "";
unset($_SESSION["mensaje_categoria"]);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categorías | Administración</title>
    <link rel="stylesheet" href="css/admin.css">
</head>
<body>

<div class="admin-layout">

    <aside class="sidebar">
        <div class="sidebar-logo">
            <img src="../img/logo_gians.png" alt="Logo">
        </div>

        <nav class="sidebar-nav">
            <a href="panel.php">Dashboard</a>
            <a href="productos.php">Productos</a>
            <a href="categorias.php" class="activo">Categorías</a>
        </nav>

        <a href="cerrar_sesion.php" class="sidebar-salir">
            Cerrar sesión
        </a>
    </aside>

    <main class="admin-contenido">

        <header class="admin-header">
            <div>
                <h1>Categorías</h1>
                <p>Organiza los productos de tu catálogo.</p>
            </div>
            <a href="../index.php" target="_blank" class="btn-cancelar">
                Ver tienda
            </a>
        </header>

        <?php if ($mensaje): ?>
            <div class="mensaje-admin">
                <?= htmlspecialchars($mensaje) ?>
            </div>
        <?php endif; ?>

        <!-- FORMULARIO -->
        <section class="form-seccion">
            <h2>Agregar nueva categoría</h2>

            <form method="POST" class="form-producto">

                <input type="hidden" name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">

                <div class="form-grid">

                    <div class="campo">
                        <label>Nombre de la categoría *</label>
                        <input type="text" name="nombre"
                               placeholder="Ej. Collares" maxlength="100" required>
                    </div>

                    <div class="campo campo-completo">
                        <label>Descripción</label>
                        <textarea name="descripcion"
                                  placeholder="Describe brevemente esta categoría..."
                                  rows="3"></textarea>
                    </div>

                </div>

                <div class="form-botones">
                    <button type="submit" name="agregar_categoria"
                            class="btn-guardar">
                        Agregar categoría
                    </button>
                </div>

            </form>
        </section>

        <!-- TABLA -->
        <section class="tabla-contenedor">

            <div class="tabla-titulo">
                <h2>Categorías registradas</h2>
                <span><?= count($categorias) ?> categorías</span>
            </div>

            <div class="tabla-scroll">
                <table class="tabla-productos">

                    <thead>
                        <tr>
                            <th>Categoría</th>
                            <th>Descripción</th>
                            <th>Productos</th>
                            <th>Estado</th>
                            <th>Acción</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (empty($categorias)): ?>

                        <tr>
                            <td colspan="5" class="tabla-vacia">
                                Todavía no tienes categorías registradas.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($categorias as $categoria): ?>

                            <tr>
                                <td>
                                    <strong>
                                        <?= htmlspecialchars($categoria["nombre"]) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= htmlspecialchars($categoria["descripcion"] ?? "") ?>
                                </td>

                                <td>
                                    <?= (int)$categoria["total_productos"] ?>
                                </td>

                                <td>
                                    <?php if ($categoria["estado"] == 1): ?>
                                        <span class="estado-producto disponible">
                                            Activa
                                        </span>
                                    <?php else: ?>
                                        <span class="estado-producto oculto">
                                            Inactiva
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <form method="POST" action="cambiar_estado_categoria.php">

                                        <input type="hidden" name="csrf_token"
                                               value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">

                                        <input type="hidden" name="categoria_id"
                                               value="<?= (int)$categoria["id"] ?>">

                                        <input type="hidden" name="estado"
                                               value="<?= $categoria["estado"] == 1 ? 0 : 1 ?>">

                                        <button type="submit" class="btn-estado">
                                            <?= $categoria["estado"] == 1 ? "Desactivar" : "Activar" ?>
                                        </button>

                                    </form>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                    </tbody>
                </table>
            </div>
        </section>

    </main>
</div>

</body>
</html>
