
<?php
session_start();

if (empty($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

require_once "../conexion.php";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

function volverCategorias($mensaje) {
    $_SESSION["mensaje_categoria"] = $mensaje;
    header("Location: categorias.php");
    exit;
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
        volverCategorias("Escribe el nombre de la categoría.");
    }

    $consulta = $conexion->prepare("
        INSERT INTO categorias (nombre, descripcion, estado)
        VALUES (?, ?, 1)
    ");

    $consulta->execute([$nombre, $descripcion]);

    volverCategorias("Categoría agregada correctamente.");
}

// AGREGAR SUBCATEGORÍA
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["agregar_subcategoria"])) {

    if (
        empty($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        die("Solicitud no válida.");
    }

    $categoriaId = filter_var(
        $_POST["categoria_id"] ?? null,
        FILTER_VALIDATE_INT
    );

    $nombre = trim($_POST["nombre_subcategoria"] ?? "");
    $descripcion = trim($_POST["descripcion_subcategoria"] ?? "");

    if (!$categoriaId || $nombre === "") {
        volverCategorias("Selecciona una categoría y escribe el nombre de la subcategoría.");
    }

    $consulta = $conexion->prepare("
        SELECT COUNT(*)
        FROM categorias
        WHERE id = ? AND estado = 1
    ");

    $consulta->execute([$categoriaId]);

    if (!$consulta->fetchColumn()) {
        volverCategorias("La categoría seleccionada no está disponible.");
    }

    $consulta = $conexion->prepare("
        INSERT INTO subcategorias
        (categoria_id, nombre, descripcion, estado)
        VALUES (?, ?, ?, 1)
    ");

    $consulta->execute([
        $categoriaId,
        $nombre,
        $descripcion
    ]);

    volverCategorias("Subcategoría agregada correctamente.");
}

// LISTAR CATEGORÍAS
$categorias = $conexion->query("
    SELECT c.*,
    (
        SELECT COUNT(*)
        FROM productos p
        WHERE p.categoria_id = c.id
    ) AS total_productos,
    (
        SELECT COUNT(*)
        FROM subcategorias s
        WHERE s.categoria_id = c.id
    ) AS total_subcategorias
    FROM categorias c
    ORDER BY c.id DESC
")->fetchAll();

// LISTAR SUBCATEGORÍAS
$subcategorias = $conexion->query("
    SELECT s.*, c.nombre AS categoria_nombre,
    (
        SELECT COUNT(*)
        FROM productos p
        WHERE p.subcategoria_id = s.id
    ) AS total_productos
    FROM subcategorias s
    INNER JOIN categorias c ON c.id = s.categoria_id
    ORDER BY c.nombre ASC, s.nombre ASC
")->fetchAll();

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
                <h1>Categorías y subcategorías</h1>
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

        <!-- AGREGAR CATEGORÍA -->
        <section class="form-seccion">
            <h2>Agregar nueva categoría</h2>

            <form method="POST" class="form-producto">

                <input type="hidden" name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">

                <div class="form-grid">

                    <div class="campo">
                        <label>Nombre de la categoría *</label>
                        <input type="text" name="nombre"
                               placeholder="Ej. Collares"
                               maxlength="100" required>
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

        <!-- AGREGAR SUBCATEGORÍA -->
        <section class="form-seccion">
            <h2>Agregar nueva subcategoría</h2>

            <form method="POST" class="form-producto">

                <input type="hidden" name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">

                <div class="form-grid">

                    <div class="campo">
                        <label>Categoría principal *</label>

                        <select name="categoria_id" required>
                            <option value="">Seleccionar categoría</option>

                            <?php foreach ($categorias as $categoria): ?>
                                <?php if ($categoria["estado"] == 1): ?>
                                    <option value="<?= (int)$categoria["id"] ?>">
                                        <?= htmlspecialchars($categoria["nombre"]) ?>
                                    </option>
                                <?php endif; ?>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="campo">
                        <label>Nombre de la subcategoría *</label>

                        <input type="text"
                               name="nombre_subcategoria"
                               placeholder="Ej. Collares de acero"
                               maxlength="100"
                               required>
                    </div>

                    <div class="campo campo-completo">
                        <label>Descripción</label>

                        <textarea name="descripcion_subcategoria"
                                  rows="3"
                                  placeholder="Describe esta subcategoría..."></textarea>
                    </div>

                </div>

                <div class="form-botones">
                    <button type="submit" name="agregar_subcategoria"
                            class="btn-guardar">
                        Agregar subcategoría
                    </button>
                </div>

            </form>
        </section>

        <!-- TABLA DE CATEGORÍAS -->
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
                            <th>Subcategorías</th>
                            <th>Productos</th>
                            <th>Estado</th>
                            <th>Acción</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (empty($categorias)): ?>

                        <tr>
                            <td colspan="6" class="tabla-vacia">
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
                                    <?= (int)$categoria["total_subcategorias"] ?>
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

        <!-- TABLA DE SUBCATEGORÍAS -->
        <section class="tabla-contenedor">

            <div class="tabla-titulo">
                <h2>Subcategorías registradas</h2>
                <span><?= count($subcategorias) ?> subcategorías</span>
            </div>

            <div class="tabla-scroll">
                <table class="tabla-productos">

                    <thead>
                        <tr>
                            <th>Subcategoría</th>
                            <th>Categoría principal</th>
                            <th>Descripción</th>
                            <th>Productos</th>
                            <th>Estado</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (empty($subcategorias)): ?>

                        <tr>
                            <td colspan="5" class="tabla-vacia">
                                Todavía no tienes subcategorías registradas.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($subcategorias as $subcategoria): ?>

                            <tr>
                                <td>
                                    <strong>
                                        <?= htmlspecialchars($subcategoria["nombre"]) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= htmlspecialchars($subcategoria["categoria_nombre"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($subcategoria["descripcion"] ?? "") ?>
                                </td>

                                <td>
                                    <?= (int)$subcategoria["total_productos"] ?>
                                </td>

                                <td>
                                    <?php if ($subcategoria["estado"] == 1): ?>
                                        <span class="estado-producto disponible">Activa</span>
                                    <?php else: ?>
                                        <span class="estado-producto oculto">Inactiva</span>
                                    <?php endif; ?>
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
