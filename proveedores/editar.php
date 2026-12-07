<?php
session_start();
if (!isset($_SESSION['usuario'])) { header("Location: ../auth/login.php"); exit(); }
if ($_SESSION['rol'] !== 'Admin') { header("Location: ../index.php?error=acceso_denegado"); exit(); }

include("../config/conexion.php");
include("../includes/validar.php");

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { header("Location: listar.php"); exit(); }

$error = null;

if (isset($_POST['guardar'])) {
    [$d, $error] = validar_proveedor($_POST);
    $v = array_map(fn($x) => $x ?? '', $d);

    if ($error === null) {
        try {
            $stmt = $conn->prepare("UPDATE proveedores SET nombre=?, nit=?, telefono=?, correo=?, direccion=? WHERE id=?");
            $stmt->bind_param("sssssi", $d['nombre'], $d['nit'], $d['telefono'], $d['correo'], $d['direccion'], $id);
            $stmt->execute();
            header("Location: listar.php?msg=editado");
            exit();
        } catch (mysqli_sql_exception $e) {
            $error = ($e->getCode() == 1062) ? "Ya existe otro proveedor con ese NIT." : "Error al actualizar el proveedor.";
        }
    }
} else {
    $stmt = $conn->prepare("SELECT nombre, nit, telefono, correo, direccion FROM proveedores WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $fila = $stmt->get_result()->fetch_assoc();
    if (!$fila) { header("Location: listar.php"); exit(); }
    $v = array_map(fn($x) => $x ?? '', $fila);
}

include("../includes/header.php");
$titulo = "Editar Proveedor";
$boton  = "Actualizar proveedor";
include("_form.php");
include("../includes/footer.php");
