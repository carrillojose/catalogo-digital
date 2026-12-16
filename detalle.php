
<?php
session_start();
require_once "conexion.php";

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id) {
    header("Location: index.php");
    exit;
}

$consulta = $conexion->prepare("
    SELECT p.*, c.nombre AS categoria
    FROM productos p
    INNER JOIN categorias c ON c.id = p.categoria_id
    WHERE p.id = ? AND p.estado = 1 AND c.estado = 1
    LIMIT 1
");
$consulta->execute([$id]);
$producto = $consulta->fetch();

if (!$producto) {
    header("Location: index.php");
    exit;
}

// Obtener fotografías adicionales
$consultaFotos = $conexion->prepare("
    SELECT imagen
    FROM producto_fotos
    WHERE producto_id = ?
");
$consultaFotos->execute([$id]);
$fotosAdicionales = $consultaFotos->fetchAll();

// Imagen principal + fotografías adicionales
$imagenes = [];

if (!empty($producto["imagen_principal"])) {
    $rutaPrincipal = $producto["imagen_principal"];

if (strpos($rutaPrincipal, "uploads/") !== 0) {
    $rutaPrincipal = "uploads/productos/" . $rutaPrincipal;
}

$imagenes[] = $rutaPrincipal;
}

foreach ($fotosAdicionales as $foto) {
    if (count($imagenes) < 4) {

        $ruta = $foto["imagen"];

        // Si solo está guardado el nombre, agregar la carpeta
        if (strpos($ruta, "uploads/") !== 0) {
            $ruta = "uploads/productos/" . $ruta;
        }

        $imagenes[] = $ruta;
    }
}

$totalCarrito = 0;

if (!empty($_SESSION["carrito"])) {
    foreach ($_SESSION["carrito"] as $item) {
        $totalCarrito += (int)$item["cantidad"];
    }
}

$config = $conexion->query(
    "SELECT * FROM configuracion LIMIT 1"
)->fetch();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?= htmlspecialchars($producto["nombre"]) ?> |
        <?= htmlspecialchars($config["nombre_tienda"] ?? "Mi tienda") ?>
    </title>

    <link rel="stylesheet" href="css/estilos.css">
    <link rel="stylesheet" href="css/detalle.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
</head>
<body>

<header class="header">
    <a href="index.php" class="logo">
        <img src="img/logo_gians.png" alt="Logo">
    </a>

    <nav class="menu">
        <a href="index.php">Inicio</a>
        <a href="index.php">Productos</a>
        <a style="color: white" href="carrito.php" class="boton-carrito">
        <span >Mi carrito</span>
        <span class="carrito-contador"><?= $totalCarrito ?></span>
        </a>
    </nav>
</header>

<main class="detalle-pagina">

    <a href="index.php" class="volver-catalogo">
        ← Volver al catálogo
    </a>

    <div class="detalle-contenedor">

        <!-- GALERÍA DE FOTOGRAFÍAS -->

        <section class="detalle-galeria">

    <div class="imagen-principal-detalle">

        <?php if (!empty($imagenes)): ?>

<img
    src="<?= htmlspecialchars($imagenes[0]) ?>"
    id="imagen-grande"
    alt="<?= htmlspecialchars($producto["nombre"]) ?>"
    onclick="abrirVisor(indiceFotoActual)"
>

<button type="button"
        class="btn-ampliar"
        onclick="abrirVisor(indiceFotoActual)"
        aria-label="Ampliar fotografía">

    <i class="fa-solid fa-expand"></i>

</button>

            <?php if (count($imagenes) > 1): ?>
                <p style="color:red; position:relative; z-index:9999;">
    Fotografías encontradas: <?= count($imagenes) ?>
</p>
                <button type="button"
                    class="flecha-detalle anterior"
                    onclick="cambiarFoto(-1)">
                    &#10094;
                </button>

                <button type="button"
                    class="flecha-detalle siguiente"
                    onclick="cambiarFoto(1)">
                    &#10095;
                </button>
            <?php endif; ?>

        <?php else: ?>
            <div class="sin-imagen">Sin fotografía</div>
        <?php endif; ?>

    </div>

    <?php if (count($imagenes) > 1): ?>
        <div class="miniaturas-detalle">

            <?php foreach ($imagenes as $indice => $imagen): ?>

                <button
    type="button"
    class="miniatura-detalle <?= $indice === 0 ? "seleccionada" : "" ?>"
    onclick="seleccionarFoto(<?= $indice ?>)"
>
    <img
        src="<?= htmlspecialchars($imagen) ?>"
        alt="Fotografía <?= $indice + 1 ?>"
    >

    <span class="icono-ampliar-miniatura"
          onclick="event.stopPropagation(); abrirVisor(<?= $indice ?>)">
        <i class="fa-solid fa-expand"></i>
    </span>
</button>

            <?php endforeach; ?>

        </div>
    <?php endif; ?>

</section>

        <!-- INFORMACIÓN DEL PRODUCTO -->
        <section class="detalle-informacion">

            <span class="detalle-categoria">
                <?= htmlspecialchars($producto["categoria"]) ?>
            </span>

            <h1>
                <?= htmlspecialchars($producto["nombre"]) ?>
            </h1>

            <?php if ((int)$producto["agotado"] === 1): ?>

                <span class="detalle-agotado">PRODUCTO AGOTADO</span>

            <?php else: ?>

                <span class="detalle-disponible">DISPONIBLE</span>

            <?php endif; ?>

            <div class="detalle-precios">
                <div>
                    <small>Precio por unidad</small>
                    <strong>
                        S/ <?= number_format($producto["precio_unidad"], 2) ?>
                    </strong>
                </div>

                <div>
                    <small>Precio mayorista</small>
                    <strong class="precio-mayor">
                        S/ <?= number_format($producto["precio_mayor"], 2) ?>
                    </strong>
                    <small>Por compras desde 3 unidades</small>
                </div>
            </div>

            <div class="detalle-descripcion">
                <h3>Descripción del producto</h3>

                <p>
                    <?= nl2br(htmlspecialchars(
                        $producto["descripcion"] ?: "Sin descripción disponible."
                    )) ?>
                </p>
            </div>

            <div class="detalle-caracteristicas">

                <h3>Características</h3>

                <div class="caracteristica">
                    <span>Material</span>
                    <strong>
                        <?= htmlspecialchars($producto["material"] ?: "No especificado") ?>
                    </strong>
                </div>

                <div class="caracteristica">
                    <span>Tamaño</span>
                    <strong>
                        <?= htmlspecialchars($producto["tamano"] ?: "No especificado") ?>
                    </strong>
                </div>

                <div class="caracteristica">
                    <span>Categoría</span>
                    <strong>
                        <?= htmlspecialchars($producto["categoria"]) ?>
                    </strong>
                </div>

            </div>

<?php if ((int)$producto["agotado"] === 0): ?>

    
<form action="agregar_carrito.php"
      method="POST"
      class="form-agregar-carrito">

    <input type="hidden"
           name="producto_id"
           value="<?= (int)$producto["id"] ?>">

    <div class="controles-compra">

        <div class="selector-cantidad">

            <button type="button"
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
                    onclick="cambiarCantidad(this, 1)">
                +
            </button>

        </div>

        <button type="submit" class="btn-detalle-carrito">
            Agregar al carrito
        </button>

    </div>

</form>


<?php else: ?>

                <button class="btn-detalle-agotado" disabled>
                    Producto agotado
                </button>

            <?php endif; ?>

        </section>

    </div>
    <!-- VISOR DE FOTOGRAFÍAS -->
<div class="visor-fotografia" id="visor-fotografia">

    <button type="button" class="visor-cerrar"
            onclick="cerrarVisor()">
        &times;
    </button>

    <button type="button" class="visor-flecha visor-anterior"
            onclick="moverVisor(-1)">
        &#10094;
    </button>

    <img src="" id="imagen-visor" alt="Fotografía ampliada">

    <button type="button" class="visor-flecha visor-siguiente"
            onclick="moverVisor(1)">
        &#10095;
    </button>

    <span class="visor-contador" id="visor-contador"></span>

</div>
<style>

/* =====================================
   DETALLE - CANTIDAD + BOTÓN CARRITO
===================================== */

.detalle-pagina .detalle-informacion form.form-agregar-carrito {
    display: block;
    width: 100%;
    margin-top: 25px;
}

.detalle-pagina .detalle-informacion .controles-compra {
    display: grid;
    grid-template-columns: 125px minmax(0, 1fr);
    gap: 12px;
    width: 100%;
    align-items: stretch;
}

/* SELECTOR DE CANTIDAD */

.detalle-pagina .detalle-informacion .selector-cantidad {
    display: flex;
    width: 125px;
    height: 52px;
    border: 1px solid #C9A34A;
    border-radius: 5px;
    overflow: hidden;
    background: #FFFFFF;
    box-sizing: border-box;
}

.detalle-pagina .detalle-informacion .selector-cantidad button {
    width: 35px;
    min-width: 35px;
    height: 100%;
    border: none;
    background: #F4F5F7;
    color: #102B50;
    font-size: 22px;
    cursor: pointer;
}

.detalle-pagina .detalle-informacion .selector-cantidad button:hover {
    background: #E5C77E;
}

.detalle-pagina .detalle-informacion .cantidad-input {
    width: 55px;
    min-width: 0;
    height: 100%;
    padding: 0;
    border: none;
    outline: none;
    background: #FFFFFF;
    color: #102B50;
    text-align: center;
    font-size: 16px;
    font-weight: 600;
    box-sizing: border-box;
    appearance: textfield;
    -moz-appearance: textfield;
}

.detalle-pagina .detalle-informacion .cantidad-input::-webkit-inner-spin-button,
.detalle-pagina .detalle-informacion .cantidad-input::-webkit-outer-spin-button {
    -webkit-appearance: none;
    margin: 0;
}

/* BOTÓN AGREGAR */

.detalle-pagina .detalle-informacion button.btn-detalle-carrito {
    display: flex;
    justify-content: center;
    align-items: center;
    width: 100%;
    min-width: 0;
    height: 52px;
    margin: 0;
    padding: 10px;
    border: 1px solid #102B50;
    border-radius: 5px;
    background: #102B50;
    color: #FFFFFF;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    box-sizing: border-box;
    transition: .3s;
}

.detalle-pagina .detalle-informacion button.btn-detalle-carrito:hover {
    background: #1C416B;
    border-color: #C9A34A;
}

@media (max-width: 480px) {
    .detalle-pagina .detalle-informacion .controles-compra {
        grid-template-columns: 110px minmax(0, 1fr);
        gap: 8px;
    }

    .detalle-pagina .detalle-informacion .selector-cantidad {
        width: 110px;
    }

    .detalle-pagina .detalle-informacion button.btn-detalle-carrito {
        font-size: 12px;
    }
}

 
/* =================================
   MODAL CARRITO - DISEÑO PREMIUM
================================= */

.modal-carrito {
    position: fixed !important;
    inset: 0;
    background: rgba(5, 15, 30, 0.78);
    backdrop-filter: blur(5px);
    display: none !important;
    justify-content: center;
    align-items: center;
    padding: 20px;
    z-index: 999999;
}

.modal-carrito.activo {
    display: flex !important;
}

.modal-carrito-contenido {
    position: relative;
    width: 100%;
    max-width: 430px;
    background: #FFFFFF;
    padding: 45px 35px 35px;
    border-radius: 14px;
    text-align: center;
    border: 1px solid #E5C77E;
    box-shadow: 0 20px 70px rgba(0, 0, 0, 0.3);
    overflow: hidden;
    animation: modalEntrada .35s ease;
}

.modal-carrito-contenido::before {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 6px;
    background: linear-gradient(
        90deg,
        #102B50,
        #C9A34A,
        #E5C77E,
        #102B50
    );
}

.modal-carrito-cerrar {
    position: absolute;
    top: 12px;
    right: 17px;
    width: 32px;
    height: 32px;
    border: none;
    border-radius: 50%;
    background: #F4F5F7;
    color: #102B50;
    font-size: 25px;
    cursor: pointer;
    transition: .3s;
}

.modal-carrito-cerrar:hover {
    background: #102B50;
    color: #FFFFFF;
    transform: rotate(90deg);
}

.modal-carrito-icono {
    width: 76px;
    height: 76px;
    margin: 0 auto 22px;
    border-radius: 50%;
    background: #102B50;
    border: 3px solid #E5C77E;
    color: #E5C77E;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 38px;
    box-shadow: 0 5px 18px rgba(16, 43, 80, .2);
}

.modal-carrito-contenido h2 {
    color: #102B50;
    font-size: 25px;
    font-weight: 700;
    margin: 0 0 12px;
}

.modal-carrito-contenido p {
    color: #666666;
    font-size: 14px;
    line-height: 1.7;
    margin: 0 0 28px;
}

.modal-carrito-botones {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.modal-continuar,
.modal-ver-carrito {
    display: block;
    width: 100%;
    padding: 14px;
    border-radius: 6px;
    font-size: 14px;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
    transition: .3s;
    box-sizing: border-box;
}

.modal-continuar {
    background: #102B50;
    color: #FFFFFF;
    border: 1px solid #102B50;
}

.modal-continuar:hover {
    background: #1C416B;
    border-color: #1C416B;
}

.modal-ver-carrito {
    background: #FFFFFF;
    color: #102B50;
    border: 1px solid #C9A34A;
}

.modal-ver-carrito:hover {
    background: #F9F5EA;
}

@keyframes modalEntrada {
    from {
        opacity: 0;
        transform: translateY(25px) scale(.95);
    }

    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

@media (max-width: 480px) {
    .modal-carrito-contenido {
        padding: 42px 23px 27px;
    }

    .modal-carrito-contenido h2 {
        font-size: 22px;
    }
}


    /* ICONO AMPLIAR IMAGEN PRINCIPAL */

.imagen-principal-detalle {
    position: relative;
}

.btn-ampliar {
    position: absolute;
    right: 15px;
    bottom: 15px;
    width: 42px;
    height: 42px;
    border: none;
    border-radius: 50%;
    background: #102B50;
    color: white;
    font-size: 17px;
    cursor: pointer;
    z-index: 5;
    box-shadow: 0 3px 12px rgba(0,0,0,.25);
}

/* ICONO EN MINIATURAS */

.miniatura-detalle {
    position: relative;
}

.icono-ampliar-miniatura {
    position: absolute;
    right: 5px;
    bottom: 5px;
    width: 27px;
    height: 27px;
    display: flex;
    justify-content: center;
    align-items: center;
    background: #102B50;
    color: white;
    border-radius: 50%;
    font-size: 12px;
}

/* VISOR A PANTALLA COMPLETA */

.visor-fotografia {
    position: fixed;
    inset: 0;
    background: rgba(5, 12, 23, .96);
    z-index: 99999;
    display: none;
    justify-content: center;
    align-items: center;
    padding: 55px 65px;
}

.visor-fotografia.activo {
    display: flex;
}

.visor-fotografia img {
    max-width: 100%;
    max-height: 85vh;
    width: auto;
    height: auto;
    object-fit: contain;
    border-radius: 8px;
}

.visor-cerrar {
    position: absolute;
    top: 15px;
    right: 22px;
    background: none;
    border: none;
    color: white;
    font-size: 42px;
    cursor: pointer;
}

.visor-flecha {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    background: rgba(255,255,255,.12);
    border: 1px solid rgba(255,255,255,.3);
    color: white;
    width: 45px;
    height: 45px;
    border-radius: 50%;
    font-size: 20px;
    cursor: pointer;
}

.visor-anterior {
    left: 15px;
}

.visor-siguiente {
    right: 15px;
}

.visor-contador {
    position: absolute;
    bottom: 18px;
    color: white;
    font-size: 14px;
}

@media(max-width: 600px) {
    .visor-fotografia {
        padding: 55px 12px;
    }

    .visor-fotografia img {
        max-width: 100%;
        max-height: 78vh;
    }

    .visor-flecha {
        width: 38px;
        height: 38px;
        font-size: 16px;
    }

    .visor-anterior {
        left: 5px;
    }

    .visor-siguiente {
        right: 5px;
    }
}
</style>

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

</main>

<script>
    
const imagenesDetalle = <?= json_encode(
    array_values($imagenes),
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
) ?>;

let indiceFotoActual = 0;

// CAMBIAR FOTOGRAFÍA PRINCIPAL
function mostrarImagenDetalle() {
    const imagenGrande = document.getElementById("imagen-grande");

    imagenGrande.src = imagenesDetalle[indiceFotoActual];

    document.querySelectorAll(".miniatura-detalle").forEach((miniatura, indice) => {
        miniatura.classList.toggle(
            "seleccionada",
            indice === indiceFotoActual
        );
    });
}

// FLECHAS DE LA GALERÍA
function cambiarFoto(direccion) {
    indiceFotoActual += direccion;

    if (indiceFotoActual >= imagenesDetalle.length) {
        indiceFotoActual = 0;
    }

    if (indiceFotoActual < 0) {
        indiceFotoActual = imagenesDetalle.length - 1;
    }

    mostrarImagenDetalle();
}

// SELECCIONAR MINIATURA
function seleccionarFoto(indice) {
    indiceFotoActual = indice;
    mostrarImagenDetalle();
}

// ABRIR VISOR
function abrirVisor(indice) {
    indiceFotoActual = indice;
    mostrarImagenDetalle();

    document.getElementById("imagen-visor").src =
        imagenesDetalle[indiceFotoActual];

    document.getElementById("visor-contador").textContent =
        (indiceFotoActual + 1) + " / " + imagenesDetalle.length;

    document.getElementById("visor-fotografia").classList.add("activo");

    document.body.style.overflow = "hidden";
}

// ACTUALIZAR VISOR
function actualizarVisor() {
    document.getElementById("imagen-visor").src =
        imagenesDetalle[indiceFotoActual];

    document.getElementById("visor-contador").textContent =
        (indiceFotoActual + 1) + " / " + imagenesDetalle.length;
}

// SIGUIENTE Y ANTERIOR EN VISOR
function moverVisor(direccion) {
    indiceFotoActual += direccion;

    if (indiceFotoActual >= imagenesDetalle.length) {
        indiceFotoActual = 0;
    }

    if (indiceFotoActual < 0) {
        indiceFotoActual = imagenesDetalle.length - 1;
    }

    actualizarVisor();
}

// CERRAR VISOR
function cerrarVisor() {
    document.getElementById("visor-fotografia").classList.remove("activo");
    document.body.style.overflow = "";
}

// TECLADO
document.addEventListener("keydown", function(e) {

    const visor = document.getElementById("visor-fotografia");

    if (!visor.classList.contains("activo")) return;

    if (e.key === "Escape") {
        cerrarVisor();
    }

    if (e.key === "ArrowRight") {
        moverVisor(1);
    }

    if (e.key === "ArrowLeft") {
        moverVisor(-1);
    }
});


document.querySelectorAll(".form-agregar-carrito").forEach(form => {

    form.addEventListener("submit", async function(e) {

        e.preventDefault();

        const boton = form.querySelector("button[type='submit']");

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

           const contador = document.querySelector(".carrito-contador");

if (contador) {
    contador.textContent = datos.cart_count;
}

        } catch (error) {

            alert(error.message);

        } finally {

            boton.disabled = false;
            boton.textContent = "Agregar al carrito";

        }

    });

});

function cerrarModalCarrito() {
    document.getElementById("modal-carrito").classList.remove("activo");
    document.body.style.overflow = "";
}

document.getElementById("modal-carrito").addEventListener("click", function(e) {
    if (e.target === this) {
        cerrarModalCarrito();
    }
});
function cambiarCantidad(boton, cambio) {
    const input = boton.closest(".selector-cantidad")
                       .querySelector(".cantidad-input");

    let cantidad = parseInt(input.value) || 1;

    cantidad += cambio;

    input.value = Math.max(1, Math.min(99, cantidad));
}
</script>

</body>
</html>
