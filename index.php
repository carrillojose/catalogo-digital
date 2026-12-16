
<?php
session_start();
require_once "conexion.php";

// CATEGORÍAS ACTIVAS
$sqlCategorias = $conexion->query("
    SELECT *
    FROM categorias
    WHERE estado = 1
    ORDER BY nombre ASC
");

$categorias = $sqlCategorias->fetchAll();

// SUBCATEGORÍAS ACTIVAS
$sqlSubcategorias = $conexion->query("
    SELECT s.id, s.nombre, s.categoria_id
    FROM subcategorias s
    INNER JOIN categorias c ON c.id = s.categoria_id
    WHERE s.estado = 1 AND c.estado = 1
    ORDER BY s.nombre ASC
");

$subcategorias = $sqlSubcategorias->fetchAll();

// PRODUCTOS ACTIVOS

$sqlProductos = $conexion->query("
    SELECT
        p.*,
        c.nombre AS categoria
    FROM productos p
    INNER JOIN categorias c ON p.categoria_id = c.id
    WHERE p.estado = 1
      AND c.estado = 1
    ORDER BY p.id DESC
");

$productos = $sqlProductos->fetchAll();


// CONFIGURACIÓN
$config = $conexion->query("
    SELECT * FROM configuracion LIMIT 1
")->fetch();

// CONTADOR DEL CARRITO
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

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="css/estilos.css">
</head>

<body>


<header class="header">

    <a href="index.php" class="logo">
        <img src="img/logo_gians.png" alt="Logo de la tienda">
    </a>

    
<nav class="menu">

    <a href="index.php" class="filtro-inicio activo"
       data-reset-filtros>
        Inicio
    </a>

    <?php foreach ($categorias as $categoria): ?>

        <a href="#productos"
           class="enlace-categoria"
           data-categoria="<?= (int)$categoria['id'] ?>">
            <?= htmlspecialchars($categoria['nombre']) ?>
        </a>

    <?php endforeach; ?>

</nav>


    <a href="carrito.php" class="boton-carrito">
        <span>Mi carrito</span>
        <span class="carrito-contador"><?= $totalCarrito ?></span>
    </a>

</header>

<div class="barra-subcategorias" id="barra-subcategorias" hidden>

    <div class="subcategorias-contenido">

        <span class="subcategorias-titulo">
            FILTRAR POR:
        </span>

        <div class="subcategorias-lista" id="subcategorias-lista">

        </div>

    </div>

</div>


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

        <article class="producto-card"
            data-categoria="<?= (int)$producto['categoria_id'] ?>"
            data-subcategoria="<?= (int)($producto['subcategoria_id'] ?? 0) ?>">

            <div class="producto-imagen">

                <?php if (!empty($producto['imagen_principal'])): ?>

                    <div class="producto-imagen-ampliar">

                        <img
                            src="uploads/productos/<?= htmlspecialchars($producto['imagen_principal']) ?>"
                            alt="<?= htmlspecialchars($producto['nombre']) ?>"
                            loading="lazy"
                        >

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

                <div class="producto-pie">

                    <div class="precio">

                        <div class="precio-minorista">
                            <small>PRECIO MINORISTA</small>
                            <strong>
                                S/ <?= number_format($producto['precio_unidad'], 2) ?>
                            </strong>
                        </div>

                        <div class="precio-mayorista">
                            <small>PRECIO POR MAYOR</small>
                            <strong>
                                S/ <?= number_format($producto['precio_mayor'], 2) ?>
                            </strong>
                            <span>Desde 3 unidades</span>
                        </div>

                    </div>

                    <a href="detalle.php?id=<?= (int)$producto['id'] ?>"
                       class="btn-detalles">
                        Ver más detalles
                    </a>

                    <form action="agregar_carrito.php" method="POST" class="form-agregar-carrito">

                        <input type="hidden" name="producto_id"
                               value="<?= (int)$producto['id'] ?>">

                        <div class="controles-compra">

                            <div class="selector-cantidad">

                                <button type="button"
                                        class="cantidad-restar"
                                        onclick="cambiarCantidad(this, -1)">
                                    −
                                </button>

                                <input type="number"
                                       name="cantidad"
                                       value="1"
                                       min="1"
                                       max="99"
                                       class="cantidad-input">

                                <button type="button"
                                        class="cantidad-sumar"
                                        onclick="cambiarCantidad(this, 1)">
                                    +
                                </button>

                            </div>

                            <button type="submit"
                                    class="btn-agregar"
                                    aria-label="Añadir al carrito"
                                    title="Añadir al carrito">
                                <i class="bi bi-cart-plus-fill"></i>
                            </button>

                        </div>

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
.btn-agregar {
    width: 48px;
    height: 45px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #102B50;
    color: #E5C77E;
    border: 1px solid #C9A34A;
    border-radius: 5px;
    font-size: 22px;
    cursor: pointer;
    transition: .3s;
}

.btn-agregar:hover {
    background: #1C416B;
    color: #FFFFFF;
}

.btn-agregar i {
    pointer-events: none;
}
/* ==============================
   MODAL DE PRODUCTO AÑADIDO
============================== */

.modal-carrito {
    position: fixed;
    inset: 0;
    background: rgba(5, 19, 36, 0.75);
    display: none;
    justify-content: center;
    align-items: center;
    padding: 20px;
    z-index: 99999;
}

.modal-carrito.activo {
    display: flex;
}

.modal-carrito-contenido {
    position: relative;
    background: #FFFFFF;
    width: 100%;
    max-width: 420px;
    padding: 40px 30px;
    border-radius: 12px;
    text-align: center;
    border-top: 4px solid #C9A34A;
    box-shadow: 0 15px 50px rgba(0,0,0,.25);
    animation: aparecerModal .3s ease;
}

.modal-carrito-cerrar {
    position: absolute;
    top: 10px;
    right: 16px;
    border: none;
    background: none;
    font-size: 30px;
    color: #777;
    cursor: pointer;
}

.modal-carrito-icono {
    width: 65px;
    height: 65px;
    border-radius: 50%;
    background: #102B50;
    color: #E5C77E;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 32px;
    margin: 0 auto 20px;
    border: 2px solid #C9A34A;
}

.modal-carrito-contenido h2 {
    color: #102B50;
    font-size: 23px;
    margin-bottom: 10px;
}

.modal-carrito-contenido p {
    color: #666;
    font-size: 14px;
    line-height: 1.6;
    margin-bottom: 25px;
}

.modal-carrito-botones {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.modal-continuar,
.modal-ver-carrito {
    width: 100%;
    padding: 13px;
    border-radius: 5px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    box-sizing: border-box;
}

.modal-continuar {
    background: #102B50;
    color: #FFFFFF;
    border: 1px solid #102B50;
}

.modal-ver-carrito {
    background: #FFFFFF;
    color: #102B50;
    border: 1px solid #C9A34A;
}

.modal-continuar:hover {
    background: #1C416B;
}

.modal-ver-carrito:hover {
    background: #F4F5F7;
}

@keyframes aparecerModal {
    from {
        opacity: 0;
        transform: translateY(15px) scale(.96);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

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
/* CONTENEDOR DE IMAGEN */
.producto-imagen {
    position: relative;
}

.producto-imagen-ampliar {
    position: relative;
    width: 100%;
    height: 100%;
    overflow: hidden;
}

/* IMAGEN */
.producto-imagen-ampliar img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
}

/* BOTÓN LUPA */
.btn-ampliar-foto {
    position: absolute !important;
    right: 12px !important;
    bottom: 12px !important;
    width: 45px !important;
    height: 45px !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    background: #102B50 !important;
    color: #E5C77E !important;
    border: 2px solid #C9A34A !important;
    border-radius: 50% !important;
    cursor: pointer !important;
    z-index: 100 !important;
    opacity: 1 !important;
    visibility: visible !important;
}

.btn-ampliar-foto svg {
    width: 23px;
    height: 23px;
    display: block;
}

.btn-ampliar-foto:hover {
    background: #C9A34A !important;
    color: #102B50 !important;
}

/* VISOR */
.visor-fotografia {
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,.95);
    z-index: 999999;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.visor-fotografia.activo {
    display: flex;
}

.visor-fotografia img {
    max-width: 95%;
    max-height: 90vh;
    object-fit: contain;
}

.cerrar-visor {
    position: absolute;
    top: 18px;
    right: 22px;
    width: 45px;
    height: 45px;
    border: none;
    border-radius: 50%;
    background: #C9A34A;
    color: #102B50;
    font-size: 32px;
    cursor: pointer;
    z-index: 1000000;
}

@media (max-width: 768px) {
    .btn-ampliar-foto {
        width: 42px !important;
        height: 42px !important;
        right: 10px !important;
        bottom: 10px !important;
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
<!-- VISOR DE FOTOGRAFÍAS -->
<div id="visor-fotografia" class="visor-fotografia">

    <button
        type="button"
        class="cerrar-visor"
        onclick="cerrarFoto()"
    >
        &times;
    </button>

    <img
        id="imagen-ampliada"
        src=""
        alt="Fotografía ampliada"
    >

</div>


<div class="modal-carrito" id="modal-carrito">

    <div class="modal-carrito-contenido">

        <button type="button"
                class="modal-carrito-cerrar"
                onclick="cerrarModalCarrito()">
            &times;
        </button>

        <div class="modal-carrito-icono">
            ✓
        </div>

        <h2 id="modal-carrito-titulo">
            ¡Producto añadido!
        </h2>

        <p id="modal-carrito-mensaje">
            El producto se agregó correctamente a tu carrito.
        </p>

        <div class="modal-carrito-botones">

            <button type="button"
                    class="modal-continuar"
                    onclick="cerrarModalCarrito()">
                Continuar comprando
            </button>

            <a href="carrito.php" class="modal-ver-carrito">
                Ver mi carrito
            </a>

        </div>

    </div>

</div>

<style>

/* =================================
   CANTIDAD Y AÑADIR AL CARRITO
================================= */

.controles-compra {
    display: flex;
    align-items: stretch;
    gap: 10px;
    width: 100%;
    margin-top: 12px;
}

.selector-cantidad {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex: 0 0 115px;
    height: 45px;
    border: 1px solid #C9A34A;
    border-radius: 5px;
    overflow: hidden;
    background: #FFFFFF;
}

.selector-cantidad button {
    width: 32px;
    height: 100%;
    border: none;
    background: #F4F5F7;
    color: #102B50;
    font-size: 21px;
    cursor: pointer;
    transition: .2s;
}

.selector-cantidad button:hover {
    background: #E5C77E;
}

.cantidad-input {
    width: 40px;
    min-width: 0;
    height: 100%;
    border: none;
    outline: none;
    text-align: center;
    color: #102B50;
    font-size: 15px;
    font-weight: 600;
    background: transparent;
    appearance: textfield;
    -moz-appearance: textfield;
}

.cantidad-input::-webkit-inner-spin-button,
.cantidad-input::-webkit-outer-spin-button {
    -webkit-appearance: none;
    margin: 0;
}

.controles-compra .btn-agregar {
    flex: 1;
    min-width: 0;
    height: 45px;
    margin: 0;
    padding: 0 10px;
    background: #102B50;
    color: #FFFFFF;
    border: 1px solid #102B50;
    border-radius: 5px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: .3s;
}

.controles-compra .btn-agregar:hover {
    background: #1C416B;
    border-color: #C9A34A;
}

.controles-compra .btn-agregar:disabled {
    opacity: .6;
    cursor: not-allowed;
}

@media (max-width: 400px) {
    .controles-compra {
        gap: 6px;
    }

    .selector-cantidad {
        flex-basis: 105px;
    }

    .controles-compra .btn-agregar {
        font-size: 12px;
    }
}

/* ================================
   FILTRO DE SUBCATEGORÍAS
================================ */

.barra-subcategorias {
    width: 100%;
    background: #ffffff;
    border-bottom: 1px solid #e8e8e8;
    padding: 18px 7%;
    box-sizing: border-box;
}

.barra-subcategorias[hidden] {
    display: none !important;
}

.subcategorias-contenido {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.subcategorias-titulo {
    color: #102B50;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 1px;
}

.subcategorias-lista {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}

.filtro-subcategoria {
    padding: 9px 17px;
    border: 1px solid #d9dce2;
    background: #ffffff;
    color: #333333;
    border-radius: 25px;
    font-size: 13px;
    cursor: pointer;
    transition: .3s;
}

.filtro-subcategoria:hover {
    border-color: #C9A34A;
    color: #102B50;
}

.filtro-subcategoria.activo {
    background: #102B50;
    border-color: #C9A34A;
    color: #E5C77E;
}

/* CATEGORÍA ACTIVA EN HEADER */

.menu a.activo {
    color: #C9A34A;
}

/* MENSAJE SIN PRODUCTOS */

.sin-productos {
    width: 100%;
    text-align: center;
    padding: 35px 15px;
    color: #666666;
    grid-column: 1 / -1;
}

/* MÓVILES */

@media (max-width: 600px) {

    .barra-subcategorias {
        padding: 15px 5%;
    }

    .subcategorias-contenido {
        align-items: flex-start;
        flex-direction: column;
        gap: 12px;
    }

    .subcategorias-lista {
        width: 100%;
        gap: 8px;
    }

    .filtro-subcategoria {
        font-size: 12px;
        padding: 8px 13px;
    }

}

</style>


<script>
function ampliarFoto(boton) {
    const imagen = boton.parentElement.querySelector("img");

    document.getElementById("imagen-ampliada").src = imagen.src;

    document.getElementById("visor-fotografia").classList.add("activo");

    document.body.style.overflow = "hidden";
}

function cerrarFoto() {
    document.getElementById("visor-fotografia").classList.remove("activo");

    document.getElementById("imagen-ampliada").src = "";

    document.body.style.overflow = "";
}

// Cerrar al presionar fuera de la imagen
const visorFotografia = document.getElementById("visor-fotografia");

if (visorFotografia) {
    visorFotografia.addEventListener("click", function(e) {
        if (e.target === this) {
            cerrarFoto();
        }
    });
}

// Cerrar con ESC
document.addEventListener("keydown", function(e) {
    if (e.key === "Escape") {
        cerrarFoto();
    }
});


document.querySelectorAll(".form-agregar-carrito").forEach(form => {

    form.addEventListener("submit", async function(e) {

        e.preventDefault();

        const boton = form.querySelector(".btn-agregar");

        boton.disabled = true;
        boton.textContent = "Añadiendo...";

        try {

            const respuesta = await fetch(form.action, {
                method: "POST",
                body: new FormData(form),
                headers: {
                    "X-Requested-With": "XMLHttpRequest"
                }
            });

            const datos = await respuesta.json();

            if (!respuesta.ok || !datos.success) {
                throw new Error(datos.message || "No se pudo añadir el producto.");
            }

            document.getElementById("modal-carrito-titulo").textContent =
                "¡Producto añadido!";

            document.getElementById("modal-carrito-mensaje").textContent =
                datos.message;

            document.getElementById("modal-carrito").classList.add("activo");

            document.body.style.overflow = "hidden";

            // Actualizar contador del carrito si existe
            const contador = document.querySelector(".carrito-contador");

            if (contador) {
                contador.textContent = datos.cart_count;
            }

        } catch (error) {

            alert(error.message);

        } finally {

            boton.disabled = false;
            boton.textContent = "Añadir al carrito";

        }

    });

});

function cerrarModalCarrito() {
    document.getElementById("modal-carrito").classList.remove("activo");
    document.body.style.overflow = "";
}

// Cerrar al tocar fuera del modal
const modalCarrito = document.getElementById("modal-carrito");

if (modalCarrito) {
    modalCarrito.addEventListener("click", function(e) {
        if (e.target === this) {
            cerrarModalCarrito();
        }
    });
}

function cambiarCantidad(boton, cambio) {

    const selector = boton.closest(".selector-cantidad");
    const input = selector.querySelector(".cantidad-input");

    let cantidad = parseInt(input.value) || 1;

    cantidad += cambio;

    if (cantidad < 1) cantidad = 1;
    if (cantidad > 99) cantidad = 99;

    input.value = cantidad;
}

// Evitar cantidades vacías o menores a 1
document.querySelectorAll(".cantidad-input").forEach(input => {

    input.addEventListener("change", function() {

        let cantidad = parseInt(this.value) || 1;

        if (cantidad < 1) cantidad = 1;
        if (cantidad > 99) cantidad = 99;

        this.value = cantidad;

    });

});


// DATOS DE LAS SUBCATEGORÍAS
const subcategorias = <?= json_encode(
    $subcategorias,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
) ?>;

// ELEMENTOS
const enlacesCategorias = document.querySelectorAll(".enlace-categoria");
const enlaceInicio = document.querySelector("[data-reset-filtros]");
const tarjetasProductos = document.querySelectorAll(".producto-card");

const barraSubcategorias = document.getElementById("barra-subcategorias");
const listaSubcategorias = document.getElementById("subcategorias-lista");

// FILTRAR PRODUCTOS
function filtrarProductos(categoriaId = null, subcategoriaId = null) {

    tarjetasProductos.forEach(function(producto) {

        const categoriaProducto = producto.dataset.categoria;
        const subcategoriaProducto = producto.dataset.subcategoria;

        let mostrar = true;

        if (categoriaId !== null) {
            mostrar = categoriaProducto === String(categoriaId);
        }

        if (subcategoriaId !== null) {
            mostrar = mostrar &&
                subcategoriaProducto === String(subcategoriaId);
        }

        producto.style.display = mostrar ? "" : "none";
    });

    // Mostrar mensaje si no hay resultados
    let mensaje = document.getElementById("mensaje-filtro");

    const hayProductos = Array.from(tarjetasProductos).some(function(producto) {
        return producto.style.display !== "none";
    });

    if (!hayProductos) {

        if (!mensaje) {
            mensaje = document.createElement("p");
            mensaje.id = "mensaje-filtro";
            mensaje.className = "sin-productos";
            mensaje.textContent = "No hay productos disponibles en esta selección.";

            document.querySelector(".productos-grid").appendChild(mensaje);
        }

    } else if (mensaje) {
        mensaje.remove();
    }
}

// MOSTRAR SUBCATEGORÍAS
function mostrarSubcategorias(categoriaId) {

    listaSubcategorias.innerHTML = "";

    const disponibles = subcategorias.filter(function(subcategoria) {
        return String(subcategoria.categoria_id) === String(categoriaId);
    });

    if (disponibles.length === 0) {
        barraSubcategorias.hidden = true;
        return;
    }

    barraSubcategorias.hidden = false;

    // BOTÓN TODOS
    const botonTodos = document.createElement("button");
    botonTodos.type = "button";
    botonTodos.className = "filtro-subcategoria activo";
    botonTodos.textContent = "Todos";

    botonTodos.addEventListener("click", function() {

        filtrarProductos(categoriaId);

        document.querySelectorAll(".filtro-subcategoria").forEach(function(boton) {
            boton.classList.remove("activo");
        });

        botonTodos.classList.add("activo");
    });

    listaSubcategorias.appendChild(botonTodos);

    // BOTONES DE SUBCATEGORÍAS
    disponibles.forEach(function(subcategoria) {

        const boton = document.createElement("button");

        boton.type = "button";
        boton.className = "filtro-subcategoria";
        boton.textContent = subcategoria.nombre;

        boton.addEventListener("click", function() {

            filtrarProductos(categoriaId, subcategoria.id);

            document.querySelectorAll(".filtro-subcategoria").forEach(function(elemento) {
                elemento.classList.remove("activo");
            });

            boton.classList.add("activo");
        });

        listaSubcategorias.appendChild(boton);
    });
}

// CLIC EN CATEGORÍAS
enlacesCategorias.forEach(function(enlace) {

    enlace.addEventListener("click", function(event) {

        event.preventDefault();

        const categoriaId = this.dataset.categoria;

        enlacesCategorias.forEach(function(elemento) {
            elemento.classList.remove("activo");
        });

        enlaceInicio.classList.remove("activo");
        this.classList.add("activo");

        mostrarSubcategorias(categoriaId);
        filtrarProductos(categoriaId);

        document.getElementById("productos").scrollIntoView({
            behavior: "smooth"
        });
    });
});

// VOLVER A MOSTRAR TODOS LOS PRODUCTOS
enlaceInicio.addEventListener("click", function(event) {

    event.preventDefault();

    enlacesCategorias.forEach(function(elemento) {
        elemento.classList.remove("activo");
    });

    this.classList.add("activo");

    barraSubcategorias.hidden = true;

    filtrarProductos();

    document.getElementById("productos").scrollIntoView({
        behavior: "smooth"
    });
});


</script>

<script src="js/script.js"></script>

</body>
</html>
