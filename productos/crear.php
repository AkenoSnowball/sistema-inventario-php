<?php
session_start();

// 1. Verificar si está logueado
if (!isset($_SESSION['usuario'])) {
    header("Location: ../auth/login.php");
    exit();
}

// 2. Solo el Administrador puede crear productos (igual que editar y eliminar)
if ($_SESSION['rol'] !== 'Admin') {
    header("Location: ../index.php?error=acceso_denegado");
    exit();
}

include("../config/conexion.php");

$error = null;
$v = ['nombre' => '', 'codigo' => '', 'precio' => '', 'stock' => '0', 'stock_minimo' => '5', 'proveedor_id' => ''];

if (isset($_POST['guardar'])) {
    foreach ($v as $k => $_) { $v[$k] = trim($_POST[$k] ?? $v[$k]); }

    $precio = (float) $v['precio'];
    $stock  = (int) $v['stock'];
    $minimo = (int) $v['stock_minimo'];
    $prov   = ($v['proveedor_id'] !== '') ? (int) $v['proveedor_id'] : null; // NULL = sin proveedor

    if ($v['nombre'] === '' || $v['codigo'] === '' || $precio < 0 || $stock < 0 || $minimo < 0) {
        $error = "Revisa los datos: nombre y código son obligatorios; precio, stock y stock mínimo no pueden ser negativos.";
    } else {
        // Consultas preparadas + transacción
        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare("INSERT INTO productos (nombre, codigo, precio, stock, stock_minimo, proveedor_id) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssdiii", $v['nombre'], $v['codigo'], $precio, $stock, $minimo, $prov);
            $stmt->execute();
            $producto_id = $conn->insert_id;
            $stmt->close();

            // Si hay stock inicial, queda registrado como una entrada en el historial
            if ($stock > 0) {
                $user_id = $_SESSION['user_id'];
                $mov = $conn->prepare("INSERT INTO movimientos (producto_id, usuario_id, tipo, cantidad) VALUES (?, ?, 'entrada', ?)");
                $mov->bind_param("iii", $producto_id, $user_id, $stock);
                $mov->execute();
                $mov->close();
            }

            $conn->commit();
            header("Location: listar.php");
            exit();
        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            if ($e->getCode() == 1062)      $error = "Ya existe un producto con ese código.";
            elseif ($e->getCode() == 1452)  $error = "El proveedor seleccionado no existe.";
            else                            $error = "Error al guardar producto.";
        }
    }
}

$proveedores = $conn->query("SELECT id, nombre FROM proveedores ORDER BY nombre");
include("../includes/header.php");
$titulo = "Nuevo Producto";
$boton  = "Guardar producto";
$pide_stock = true; // en 'crear' sí se pide el stock inicial
include("_form.php");
include("../includes/footer.php");
