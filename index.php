
<?php
session_start();
require_once "conexion.php";

$sqlCategorias = $conexion->query("
    SELECT * FROM categorias
    WHERE estado = 1
    ORDER BY nombre ASC
");

$categorias = $sqlCategorias->fetchAll();

$sqlProductos = $conexion->query("
    SELECT p.*, c.nombre AS categoria
    FROM productos p
    INNER JOIN categorias c ON p.categoria_id = c.id
    WHERE p.estado = 1 AND c.estado = 1
    ORDER BY p.id DESC
");

$productos = $sqlProductos->fetchAll();

$config = $conexion->query("
    SELECT * FROM configuracion LIMIT 1
")->fetch();

$totalCarrito = 0;

if (!empty($_SESSION['carrito'])) {
    foreach ($_SESSION['carrito'] as $item) {
        $totalCarrito += $item['cantidad'];
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?= htmlspecialchars($config['nombre_tienda'] ?? 'Catálogo Digital') ?>
    </title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/estilos.css">
</head>

<body>

<header class="header">

    <a href="index.php" class="logo">
        <img src="img/logo_gians.png" alt="Logo de la tienda">
    </a>

    <nav class="menu">

        <a href="index.php">Inicio</a>

        <?php foreach ($categorias as $categoria): ?>

            <a href="#categoria-<?= $categoria['id'] ?>">
                <?= htmlspecialchars($categoria['nombre']) ?>
            </a>

        <?php endforeach; ?>

    </nav>

    <a href="carrito.php" class="boton-carrito">
        <span>Mi carrito</span>
        <span class="carrito-contador"><?= $totalCarrito ?></span>
    </a>

</header>

<main>

    <section class="portada">

        <div class="portada-contenido">

            <span class="subtitulo">CATÁLOGO DIGITAL</span>

            <h1>
                <?= htmlspecialchars($config['titulo_portada'] ?? 'Descubre nuestros productos') ?>
            </h1>

            <p>
                <?= htmlspecialchars($config['descripcion_portada'] ?? 'Encuentra los mejores productos en nuestra tienda.') ?>
            </p>

            <a href="#productos" class="btn-principal">
                Explorar productos
                <span>→</span>
            </a>

        </div>

        <div class="portada-decoracion">
            <span></span>
        </div>

    </section>

    <section class="productos-seccion" id="productos">

        <div class="titulo-seccion">

            <div class="titulo-superior">
                <span></span>
                NUESTRA SELECCIÓN
                <span></span>
            </div>

            <h2>Descubre nuestra colección</h2>

            <p>
                Productos seleccionados para quienes valoran cada detalle.
            </p>

        </div>

        <div class="productos-grid">

            <?php foreach ($productos as $producto): ?>

                <article class="producto-card">

                    <div class="producto-imagen">

                        <?php if (!empty($producto['imagen_principal'])): ?>

                            <img
                                src="uploads/productos/<?= htmlspecialchars($producto['imagen_principal']) ?>"
                                alt="<?= htmlspecialchars($producto['nombre']) ?>"
                                loading="lazy"
                            >

                        <?php else: ?>

                            <div class="sin-imagen">
                                <span>Imagen no disponible</span>
                            </div>

                        <?php endif; ?>

                        <div class="producto-etiqueta">
                            <?= htmlspecialchars($producto['categoria']) ?>
                        </div>

                    </div>

                    <div class="producto-info">

                        <span class="producto-categoria">
                            <?= htmlspecialchars($producto['categoria']) ?>
                        </span>

                        <h3>
                            <?= htmlspecialchars($producto['nombre']) ?>
                        </h3>

                        <p class="producto-descripcion">
                            <?= htmlspecialchars($producto['descripcion'] ?? '') ?>
                        </p>

                        <div class="producto-pie">

                            <div class="precio">
                                <small>Precio</small>
                                <strong>
                                    S/ <?= number_format($producto['precio_unidad'], 2) ?>
                                </strong>
                            </div>

                            <form action="agregar_carrito.php" method="POST">

                                <input
                                    type="hidden"
                                    name="producto_id"
                                    value="<?= $producto['id'] ?>"
                                >

                                <input
                                    type="hidden"
                                    name="cantidad"
                                    value="1"
                                >

                                <button type="submit" class="btn-agregar" aria-label="Agregar al carrito">
                                    +
                                </button>

                            </form>

                        </div>

                    </div>

                </article>

            <?php endforeach; ?>

            <?php if (empty($productos)): ?>

                <p class="sin-productos">
                    Próximamente tendremos productos disponibles.
                </p>

            <?php endif; ?>

        </div>

    </section>

</main>

<footer class="footer">

    <div class="footer-contenido">

        <span class="footer-linea"></span>

        <p>
            © <?= date('Y') ?>
            <?= htmlspecialchars($config['nombre_tienda'] ?? 'Mi Tienda') ?>.
            Todos los derechos reservados.
        </p>

        <span class="footer-linea"></span>

    </div>

</footer>

<script src="js/script.js"></script>

</body>
</html>
