<?php
session_start();

// 1. Verificar si está logueado
if (!isset($_SESSION['usuario'])) {
    header("Location: ../auth/login.php");
    exit();
}

// 2. Verificar si es Administrador
if ($_SESSION['rol'] !== 'Admin') {
    header("Location: ../index.php?error=acceso_denegado");
    exit();
}

// 3. Conexión a la base de datos
include("../config/conexion.php");

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header("Location: listar.php");
    exit();
}

$error = null;

// 4. Procesar la actualización (el stock NO se edita aquí: cambia solo con entradas y salidas)
if (isset($_POST['actualizar'])) {
    $v = [
        'nombre'       => trim($_POST['nombre'] ?? ''),
        'codigo'       => trim($_POST['codigo'] ?? ''),
        'precio'       => trim($_POST['precio'] ?? ''),
        'stock_minimo' => trim($_POST['stock_minimo'] ?? ''),
        'proveedor_id' => trim($_POST['proveedor_id'] ?? ''),
    ];
    $precio = (float) $v['precio'];
    $minimo = (int) $v['stock_minimo'];
    $prov   = ($v['proveedor_id'] !== '') ? (int) $v['proveedor_id'] : null;

    if ($v['nombre'] === '' || $v['codigo'] === '' || $precio < 0 || $minimo < 0) {
        $error = "Revisa los datos: nombre y código son obligatorios; precio y stock mínimo no pueden ser negativos.";
    } else {
        try {
            $stmt = $conn->prepare("UPDATE productos SET nombre=?, codigo=?, precio=?, stock_minimo=?, proveedor_id=? WHERE id=?");
            $stmt->bind_param("ssdiii", $v['nombre'], $v['codigo'], $precio, $minimo, $prov, $id);
            $stmt->execute();
            header("Location: listar.php");
            exit();
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() == 1062)      $error = "Ya existe otro producto con ese código.";
            elseif ($e->getCode() == 1452)  $error = "El proveedor seleccionado no existe.";
            else                            $error = "Error al actualizar el producto.";
        }
    }
} else {
    // 5. Datos actuales para rellenar el formulario
    $stmt = $conn->prepare("SELECT nombre, codigo, precio, stock_minimo, proveedor_id FROM productos WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $fila = $stmt->get_result()->fetch_assoc();
    if (!$fila) {
        header("Location: listar.php");
        exit();
    }
    $v = array_map(fn($x) => (string)($x ?? ''), $fila);
}

$proveedores = $conn->query("SELECT id, nombre FROM proveedores ORDER BY nombre");
include("../includes/header.php");
$titulo = "Editar Producto";
$boton  = "Actualizar producto";
$pide_stock = false;
include("_form.php");
include("../includes/footer.php");
