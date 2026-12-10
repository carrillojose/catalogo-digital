
<?php
session_start();
require_once "../conexion.php";

function volverConMensaje($mensaje) {
    $_SESSION["mensaje"] = $mensaje;
    header("Location: agregar_producto.php");
    exit;
}

if (empty($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST" ||
    !hash_equals($_SESSION["csrf_token"] ?? "", $_POST["csrf_token"] ?? "")) {
    volverConMensaje("La solicitud no es válida. Inténtalo nuevamente.");
}

$nombre = trim($_POST["nombre"] ?? "");
$categoriaId = filter_var($_POST["categoria_id"] ?? null, FILTER_VALIDATE_INT);
$descripcion = trim($_POST["descripcion"] ?? "");
$material = trim($_POST["material"] ?? "");
$tamano = trim($_POST["tamano"] ?? "");
$precioUnidad = filter_var($_POST["precio_unidad"] ?? null, FILTER_VALIDATE_FLOAT);
$precioMayor = filter_var($_POST["precio_mayor"] ?? null, FILTER_VALIDATE_FLOAT);
$agotado = isset($_POST["agotado"]) ? 1 : 0;

if ($nombre === "" || !$categoriaId ||
    $precioUnidad === false || $precioMayor === false ||
    $precioUnidad <= 0 || $precioMayor <= 0) {
    volverConMensaje("Completa correctamente los campos obligatorios y los precios.");
}

$stmt = $conexion->prepare("
    SELECT COUNT(*) FROM categorias
    WHERE id = ? AND estado = 1
");
$stmt->execute([$categoriaId]);

if (!$stmt->fetchColumn()) {
    volverConMensaje("La categoría seleccionada no está disponible.");
}

if (!isset($_FILES["imagen_principal"]) ||
    $_FILES["imagen_principal"]["error"] !== UPLOAD_ERR_OK) {
    volverConMensaje("Debes seleccionar una fotografía principal válida.");
}

$adicionales = $_FILES["fotos_adicionales"] ?? null;
$archivosAdicionales = [];

if ($adicionales && !empty($adicionales["name"])) {
    foreach ($adicionales["name"] as $i => $nombreFoto) {
        if ($nombreFoto === "") {
            continue;
        }

        $archivosAdicionales[] = [
            "name" => $nombreFoto,
            "type" => $adicionales["type"][$i],
            "tmp_name" => $adicionales["tmp_name"][$i],
            "error" => $adicionales["error"][$i],
            "size" => $adicionales["size"][$i]
        ];
    }
}

if (count($archivosAdicionales) > 3) {
    volverConMensaje("Solo puedes subir tres fotografías adicionales.");
}

$directorio = "../uploads/productos/";

if (!is_dir($directorio) && !mkdir($directorio, 0755, true)) {
    volverConMensaje("No se pudo crear la carpeta de fotografías.");
}

$finfo = new finfo(FILEINFO_MIME_TYPE);

function guardarImagen($archivo, $directorio, $finfo) {
    if ($archivo["error"] !== UPLOAD_ERR_OK ||
        $archivo["size"] > 5 * 1024 * 1024 ||
        !is_uploaded_file($archivo["tmp_name"])) {
        throw new RuntimeException("Una fotografía supera el límite de 5 MB o no se pudo subir.");
    }

    $mime = $finfo->file($archivo["tmp_name"]);

    $extensiones = [
        "image/jpeg" => "jpg",
        "image/png" => "png",
        "image/webp" => "webp"
    ];

    if (!isset($extensiones[$mime]) ||
        getimagesize($archivo["tmp_name"]) === false) {
        throw new RuntimeException("Formato de imagen no permitido. Usa JPG, PNG o WEBP.");
    }

    $nombreNuevo = bin2hex(random_bytes(16)) . "." . $extensiones[$mime];

    if (!move_uploaded_file(
        $archivo["tmp_name"],
        $directorio . $nombreNuevo
    )) {
        throw new RuntimeException("No se pudo guardar una fotografía.");
    }

    return $nombreNuevo;
}

$imagenesGuardadas = [];

try {

    $imagenPrincipal = guardarImagen(
        $_FILES["imagen_principal"],
        $directorio,
        $finfo
    );

    $imagenesGuardadas[] = $imagenPrincipal;

    foreach ($archivosAdicionales as $archivo) {
        $nombreImagen = guardarImagen($archivo, $directorio, $finfo);
        $imagenesGuardadas[] = $nombreImagen;
    }

    $conexion->beginTransaction();

    $stmt = $conexion->prepare("
        INSERT INTO productos
        (categoria_id, nombre, descripcion, material, tamano,
         precio_unidad, precio_mayor, imagen_principal, agotado, estado)
        VALUES
        (:categoria, :nombre, :descripcion, :material, :tamano,
         :unidad, :mayor, :imagen, :agotado, 1)
    ");

    $stmt->execute([
        ":categoria" => $categoriaId,
        ":nombre" => $nombre,
        ":descripcion" => $descripcion,
        ":material" => $material,
        ":tamano" => $tamano,
        ":unidad" => $precioUnidad,
        ":mayor" => $precioMayor,
        ":imagen" => $imagenPrincipal,
        ":agotado" => $agotado
    ]);

    $productoId = $conexion->lastInsertId();

    $stmtFoto = $conexion->prepare("
        INSERT INTO producto_fotos (producto_id, imagen)
        VALUES (?, ?)
    ");

    foreach (array_slice($imagenesGuardadas, 1) as $foto) {
        $stmtFoto->execute([$productoId, $foto]);
    }

    $conexion->commit();

    $_SESSION["mensaje"] = "Producto registrado correctamente.";
    header("Location: productos.php");
    exit;

} catch (Throwable $e) {

    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }

    foreach ($imagenesGuardadas as $imagen) {
        if (is_file($directorio . $imagen)) {
            unlink($directorio . $imagen);
        }
    }

    volverConMensaje("No se pudo guardar el producto: " . $e->getMessage());
}
