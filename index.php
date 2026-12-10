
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
<style>

/* ==============================
   FOOTER PREMIUM
============================== */

.footer {
    background: #091B31;
    color: #FFFFFF;
    padding: 70px 7% 0;
    position: relative;
    overflow: hidden;
    width: 100%;
    box-sizing: border-box;
}

.footer *,
.footer *::before,
.footer *::after {
    box-sizing: border-box;
}

.footer::before {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 3px;
    background: linear-gradient(90deg, transparent, #C9A34A, #E5C77E, #C9A34A, transparent);
}

.footer-principal {
    display: grid;
    grid-template-columns: 1.5fr 1fr 1fr 1.2fr;
    gap: 45px;
    padding-bottom: 55px;
}

.footer-marca {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
}

.footer-logo {
    display: inline-block;
    margin-bottom: 15px;
}

.footer-logo img {
    width: 150px;
    height: 60px;
    object-fit: contain;
    display: block;
    transform: scale(2.6);
}

.footer-marca p {
    color: #B9C3D0;
    font-size: 14px;
    line-height: 1.8;
    max-width: 300px;
    margin: 15px 0 22px;
}

.footer-sello {
    display: flex;
    align-items: center;
    gap: 10px;
    color: #E5C77E;
    font-size: 10px;
    letter-spacing: 2px;
}

.footer-sello i,
.footer-inferior span i {
    display: inline-block;
    width: 7px;
    height: 7px;
    background: #C9A34A;
    border-radius: 50%;
}

.footer-columna {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 15px;
}

.footer-columna h3 {
    color: #E5C77E;
    font-family: 'Playfair Display', serif;
    font-size: 20px;
    font-weight: 600;
    margin: 0 0 10px;
}

.footer-columna a {
    color: #B9C3D0;
    text-decoration: none;
    font-size: 14px;
    transition: all .3s ease;
}

.footer-columna a:hover {
    color: #E5C77E;
    padding-left: 5px;
}

.footer-columna p {
    color: #B9C3D0;
    font-size: 14px;
    line-height: 1.8;
    margin: 0;
}

.footer-whatsapp {
    display: inline-flex;
    align-items: center;
    gap: 12px;
    padding: 12px 16px;
    border: 1px solid rgba(201, 163, 74, .5);
    border-radius: 5px;
    color: #E5C77E !important;
    transition: all .3s ease;
}

.footer-whatsapp:hover {
    background: #C9A34A;
    color: #091B31 !important;
    padding-left: 16px !important;
}

.whatsapp-icon {
    width: 28px;
    height: 28px;
    flex-shrink: 0;
    background: #25D366;
    color: #FFFFFF;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
}

.footer-separador {
    width: 100%;
    height: 1px;
    background: rgba(255, 255, 255, .12);
}

.footer-inferior {
    min-height: 75px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
}

.footer-inferior p {
    color: #8F9BAB;
    font-size: 12px;
    margin: 0;
}

.footer-inferior span {
    display: flex;
    align-items: center;
    gap: 10px;
    color: #E5C77E;
    font-size: 10px;
    letter-spacing: 2px;
}

/* TABLETS */

@media (max-width: 1000px) {
    .footer-principal {
        grid-template-columns: repeat(2, 1fr);
        gap: 40px;
    }
}

/* CELULARES */

@media (max-width: 550px) {
    .footer {
        padding: 50px 7% 0;
    }

    .footer-principal {
        grid-template-columns: 1fr;
        gap: 35px;
    }

    .footer-inferior {
        padding: 22px 0;
        flex-direction: column;
        align-items: flex-start;
    }
}
</style>

<footer class="footer">

    <div class="footer-principal">

        <div class="footer-marca">

            <a href="index.php" class="footer-logo">
                <img src="img/fondo-footer.png" alt="Logo de la tienda">
            </a>

            <p>
                Calidad, elegancia y estilo en cada detalle.
                Descubre nuestra colección y encuentra
                aquello que estás buscando.
            </p>

            <span class="footer-sello">
                <i></i>
                CALIDAD EN CADA DETALLE
            </span>

        </div>

        <div class="footer-columna">

            <h3>Explora</h3>

            <a href="index.php">Inicio</a>
            <a href="#productos">Nuestros productos</a>

            <?php foreach ($categorias as $categoria): ?>

                <a href="#categoria-<?= $categoria['id'] ?>">
                    <?= htmlspecialchars($categoria['nombre']) ?>
                </a>

            <?php endforeach; ?>

        </div>

        <div class="footer-columna">

            <h3>Tu compra</h3>

            <a href="carrito.php">Mi carrito</a>
            <a href="#productos">Ver catálogo</a>



        </div>

        <div class="footer-columna footer-contacto">

            <h3>Contáctanos</h3>

            <p>Estamos para atenderte.</p>

            <?php if (!empty($config['whatsapp'])): ?>

                <a
                    href="https://wa.me/<?= htmlspecialchars(preg_replace('/\D/', '', $config['whatsapp'])) ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="footer-whatsapp"
                >
                    <span class="whatsapp-icon">W</span>
                    Escríbenos por WhatsApp
                </a>

            <?php endif; ?>

        </div>

    </div>

    <div class="footer-separador"></div>

    <div class="footer-inferior">

        <p>
            © <?= date('Y') ?>
            <?= htmlspecialchars($config['nombre_tienda'] ?? 'Mi Tienda') ?>.
            Todos los derechos reservados.
        </p>

        <span>
            DISEÑADO CON DISTINCIÓN
            <i></i>
        </span>

    </div>

</footer>


<script src="js/script.js"></script>

</body>
</html>
