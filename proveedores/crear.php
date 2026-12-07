<?php
session_start();
if (!isset($_SESSION['usuario'])) { header("Location: ../auth/login.php"); exit(); }
if ($_SESSION['rol'] !== 'Admin') { header("Location: ../index.php?error=acceso_denegado"); exit(); }

include("../config/conexion.php");
include("../includes/validar.php");

$error = null;
$v = ['nombre' => '', 'nit' => '', 'telefono' => '', 'correo' => '', 'direccion' => ''];

if (isset($_POST['guardar'])) {
    [$d, $error] = validar_proveedor($_POST);
    $v = array_map(fn($x) => $x ?? '', $d); // conserva lo escrito si hay error

    if ($error === null) {
        try {
            $stmt = $conn->prepare("INSERT INTO proveedores (nombre, nit, telefono, correo, direccion) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $d['nombre'], $d['nit'], $d['telefono'], $d['correo'], $d['direccion']);
            $stmt->execute();
            header("Location: listar.php?msg=creado");
            exit();
        } catch (mysqli_sql_exception $e) {
            // 1062 = NIT duplicado (columna UNIQUE)
            $error = ($e->getCode() == 1062) ? "Ya existe un proveedor con ese NIT." : "Error al guardar el proveedor.";
        }
    }
}

include("../includes/header.php");
$titulo = "Nuevo Proveedor";
$boton  = "Guardar proveedor";
include("_form.php");
include("../includes/footer.php");
