
<?php
session_start();
require_once "../conexion.php";

if (empty($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

$categorias = $conexion->query("
    SELECT * FROM categorias
    WHERE estado = 1
    ORDER BY nombre ASC
")->fetchAll();

$subcategorias = $conexion->query("
    SELECT s.id, s.categoria_id, s.nombre
    FROM subcategorias s
    INNER JOIN categorias c ON c.id = s.categoria_id
    WHERE s.estado = 1 AND c.estado = 1
    ORDER BY s.nombre ASC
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
    <title>Agregar producto</title>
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
            <span class="admin-kicker">CATÁLOGO DIGITAL</span>
            <h1>Agregar producto</h1>
            <p>Completa la información de tu nuevo producto.</p>
        </div>

        <a href="productos.php" class="btn-tienda">
            ← Volver
        </a>
    </header>

    <?php if ($mensaje): ?>
        <div class="mensaje">
            <?= htmlspecialchars($mensaje) ?>
        </div>
    <?php endif; ?>

    <form action="guardar_producto.php"
          method="POST"
          enctype="multipart/form-data"
          class="form-producto">

        <input type="hidden" name="csrf_token"
               value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">

        <div class="form-seccion">
            <h2>Información general</h2>

            <div class="form-grid">

                <div class="campo">
                    <label>Nombre del producto *</label>
                    <input type="text" name="nombre" required maxlength="150">
                </div>

                <div class="campo">
    <label>Categoría *</label>

    <select name="categoria_id" id="categoria_id" required>
        <option value="">Seleccionar categoría</option>

        <?php foreach ($categorias as $categoria): ?>
            <option value="<?= (int)$categoria["id"] ?>">
                <?= htmlspecialchars($categoria["nombre"]) ?>
            </option>
        <?php endforeach; ?>

    </select>
</div>

<div class="campo">
    <label>Subcategoría</label>

    <select name="subcategoria_id" id="subcategoria_id" disabled>
        <option value="">Primero selecciona una categoría</option>
    </select>

    <small class="ayuda-form">
        Selecciona una categoría para ver sus subcategorías.
    </small>
</div>

                <div class="campo campo-completo">
                    <label>Descripción</label>
                    <textarea name="descripcion" rows="4"></textarea>
                </div>

                <div class="campo">
                    <label>Material</label>
                    <input type="text" name="material" maxlength="150">
                </div>

                <div class="campo">
                    <label>Tamaño</label>
                    <input type="text" name="tamano" maxlength="150">
                </div>

            </div>
        </div>

        <div class="form-seccion">

            <h2>Precios</h2>

            <div class="form-grid">

                <div class="campo">
                    <label>Precio por unidad (S/) *</label>
                    <input type="number" name="precio_unidad"
                           step="0.01" min="0.01" required>
                </div>

                <div class="campo">
                    <label>Precio mayorista (S/) *</label>
                    <input type="number" name="precio_mayor"
                           step="0.01" min="0.01" required>
                </div>

            </div>

            <p class="ayuda-form">
                El precio mayorista se aplicará según la regla de compra
                por cantidad que ya definimos para tu carrito.
            </p>

        </div>

        <div class="form-seccion">

    <h2>Fotografías del producto</h2>

    <p class="ayuda-form">
        Selecciona una imagen principal y hasta tres fotografías adicionales.
        Máximo cuatro imágenes en total.
    </p>

    <div class="form-grid">

        <div class="campo campo-completo">
            <label>Fotografía principal *</label>

            <input type="file"
                   name="imagen_principal"
                   id="imagen_principal"
                   accept="image/jpeg,image/png,image/webp"
                   required>

            <div id="vista-principal" class="vista-imagenes"></div>
        </div>

        <div class="campo campo-completo">
            <label>Fotografías adicionales (máximo 3)</label>

            <input type="file"
                   name="fotos_adicionales[]"
                   accept="image/jpeg,image/png,image/webp"
                   multiple
                   id="fotos_adicionales">

            <small id="contador-fotos">
                Puedes seleccionar hasta 3 fotografías.
            </small>

            <div id="vista-adicionales" class="vista-imagenes"></div>
        </div>

    </div>

</div>

        <div class="form-seccion">

            <h2>Disponibilidad</h2>

            <label class="check-agotado">
                <input type="checkbox" name="agotado" value="1">
                Marcar este producto como agotado
            </label>

        </div>

        <div class="form-botones">

            <a href="productos.php" class="btn-cancelar">
                Cancelar
            </a>

            <button type="submit" class="btn-guardar">
                Guardar producto
            </button>

        </div>

    </form>

</main>

<script>
const principal = document.getElementById("imagen_principal");
const fotos = document.getElementById("fotos_adicionales");
const contador = document.getElementById("contador-fotos");

const vistaPrincipal = document.getElementById("vista-principal");
const vistaAdicionales = document.getElementById("vista-adicionales");

let archivosAdicionales = [];

// IMAGEN PRINCIPAL
principal.addEventListener("change", function () {
    vistaPrincipal.innerHTML = "";

    if (this.files.length > 0) {
        const contenedor = document.createElement("div");
        contenedor.className = "miniatura-contenedor";

        const img = document.createElement("img");
        img.src = URL.createObjectURL(this.files[0]);
        img.className = "miniatura";

        const boton = document.createElement("button");
        boton.type = "button";
        boton.className = "eliminar-foto";
        boton.textContent = "×";

        boton.onclick = function () {
            principal.value = "";
            vistaPrincipal.innerHTML = "";
        };

        contenedor.appendChild(img);
        contenedor.appendChild(boton);
        vistaPrincipal.appendChild(contenedor);
    }
});

// AGREGAR FOTOGRAFÍAS ADICIONALES
fotos.addEventListener("change", function () {

    const nuevosArchivos = Array.from(this.files);

    // Limpiar primero para permitir seleccionar nuevamente la misma foto
    this.value = "";

    if (archivosAdicionales.length + nuevosArchivos.length > 3) {
        alert("Solo puedes agregar 3 fotografías adicionales como máximo.");
        sincronizarArchivos();
        return;
    }

    archivosAdicionales = [
        ...archivosAdicionales,
        ...nuevosArchivos
    ];

    actualizarVista();

    // Sincronizar después de limpiar el input
    sincronizarArchivos();
});

// ACTUALIZAR MINIATURAS
function actualizarVista() {
    vistaAdicionales.innerHTML = "";

    archivosAdicionales.forEach(function (archivo, indice) {
        const contenedor = document.createElement("div");
        contenedor.className = "miniatura-contenedor";

        const img = document.createElement("img");
        img.src = URL.createObjectURL(archivo);
        img.className = "miniatura";

        const boton = document.createElement("button");
        boton.type = "button";
        boton.className = "eliminar-foto";
        boton.textContent = "×";
        boton.title = "Eliminar fotografía";

        boton.onclick = function () {
            archivosAdicionales.splice(indice, 1);
            actualizarVista();
            sincronizarArchivos();
        };

        contenedor.appendChild(img);
        contenedor.appendChild(boton);

        vistaAdicionales.appendChild(contenedor);
    });

    contador.textContent = archivosAdicionales.length +
        " de 3 fotografías adicionales seleccionadas.";
}

// MANTENER LOS ARCHIVOS PARA ENVIARLOS A PHP
function sincronizarArchivos() {
    const dataTransfer = new DataTransfer();

    archivosAdicionales.forEach(function (archivo) {
        dataTransfer.items.add(archivo);
    });

    fotos.files = dataTransfer.files;
}

// SUBCATEGORÍAS DEPENDIENTES DE LA CATEGORÍA

const selectorCategoria = document.getElementById("categoria_id");
const selectorSubcategoria = document.getElementById("subcategoria_id");

const subcategoriasDisponibles = <?= json_encode(
    $subcategorias,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
) ?>;

selectorCategoria.addEventListener("change", function () {

    const categoriaSeleccionada = this.value;

    selectorSubcategoria.innerHTML = "";

    if (!categoriaSeleccionada) {
        selectorSubcategoria.disabled = true;
        selectorSubcategoria.innerHTML =
            '<option value="">Primero selecciona una categoría</option>';
        return;
    }

    const filtradas = subcategoriasDisponibles.filter(function (subcategoria) {
        return String(subcategoria.categoria_id) === String(categoriaSeleccionada);
    });

    if (filtradas.length === 0) {
        selectorSubcategoria.disabled = true;
        selectorSubcategoria.innerHTML =
            '<option value="">No hay subcategorías disponibles</option>';
        return;
    }

    selectorSubcategoria.disabled = false;

    selectorSubcategoria.innerHTML =
        '<option value="">Seleccionar subcategoría</option>';

    filtradas.forEach(function (subcategoria) {

        const opcion = document.createElement("option");

        opcion.value = subcategoria.id;
        opcion.textContent = subcategoria.nombre;

        selectorSubcategoria.appendChild(opcion);
    });
});
</script>

</body>
</html>
