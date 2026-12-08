
<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cantidades'])) {

    foreach ($_POST['cantidades'] as $id => $cantidad) {

        $id = filter_var($id, FILTER_VALIDATE_INT);
        $cantidad = filter_var($cantidad, FILTER_VALIDATE_INT);

        if (!$id || $cantidad === false) {
            continue;
        }

        if ($cantidad <= 0) {

            unset($_SESSION['carrito'][$id]);

        } elseif (isset($_SESSION['carrito'][$id])) {

            $_SESSION['carrito'][$id]['cantidad'] = min($cantidad, 999);

        }

    }

}

header("Location: carrito.php");
exit;
