<?php
session_start();
if (!isset($_SESSION['usuario'])) { header("Location: ../auth/login.php"); exit(); }
if ($_SESSION['rol'] !== 'Admin') { header("Location: ../index.php?error=acceso_denegado"); exit(); }

// Solo por POST: un enlace GET podría dispararse sin querer (por ejemplo desde otra página)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header("Location: listar.php"); exit(); }

include("../config/conexion.php");

$id = (int)($_POST['id'] ?? 0);
if ($id > 0) {
    // ON DELETE SET NULL: los productos del proveedor quedan "Sin asignar"
    $stmt = $conn->prepare("DELETE FROM proveedores WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
}
header("Location: listar.php?msg=eliminado");
exit();
