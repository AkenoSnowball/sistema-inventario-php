<?php
session_start();
header("Content-Type: application/json; charset=utf-8");

// Respuesta JSON con código HTTP
function responder($codigo, $datos) {
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit();
}

// 1. La API exige sesión iniciada
if (!isset($_SESSION['usuario'])) {
    responder(401, ["error" => "No autenticado"]);
}

$metodo = $_SERVER['REQUEST_METHOD']; // GET, POST, PUT o DELETE

// 2. Solo el Administrador puede crear, modificar o eliminar
if ($metodo !== 'GET' && $_SESSION['rol'] !== 'Admin') {
    responder(403, ["error" => "Solo el administrador puede modificar productos"]);
}

include("../config/conexion.php");

$id = isset($_GET['id']) ? intval($_GET['id']) : null;

// Lee y valida el cuerpo JSON (nombre, codigo, precio, stock)
function leerDatos() {
    $d = json_decode(file_get_contents("php://input"), true);
    if (!is_array($d)) {
        responder(400, ["error" => "Cuerpo JSON inválido"]);
    }
    $nombre = trim($d['nombre'] ?? '');
    $codigo = trim($d['codigo'] ?? '');
    $precio = $d['precio'] ?? null;
    $stock  = $d['stock'] ?? 0;
    if ($nombre === '' || !is_numeric($precio) || $precio < 0 || !is_numeric($stock) || $stock < 0) {
        responder(400, ["error" => "Datos inválidos: nombre, precio y stock deben ser correctos"]);
    }
    return [$nombre, $codigo, (float) $precio, (int) $stock];
}

try {
    switch ($metodo) {
        case 'GET': // CONSULTAR
            if ($id) {
                $stmt = $conn->prepare("SELECT * FROM productos WHERE id = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $fila = $stmt->get_result()->fetch_assoc();
                if (!$fila) responder(404, ["error" => "Producto no encontrado"]);
                responder(200, $fila);
            }
            $res = $conn->query("SELECT * FROM productos");
            responder(200, $res->fetch_all(MYSQLI_ASSOC));
            break;

        case 'POST': // REGISTRAR
            [$nombre, $codigo, $precio, $stock] = leerDatos();
            if ($codigo === '') responder(400, ["error" => "El código es obligatorio"]);
            $stmt = $conn->prepare("INSERT INTO productos (nombre, codigo, precio, stock) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssdi", $nombre, $codigo, $precio, $stock);
            $stmt->execute();
            responder(201, ["msj" => "Producto creado", "id" => $conn->insert_id]);
            break;

        case 'PUT': // ACTUALIZAR
            if (!$id) responder(400, ["error" => "Falta el parámetro id"]);
            [$nombre, , $precio, $stock] = leerDatos();
            $stmt = $conn->prepare("UPDATE productos SET nombre = ?, precio = ?, stock = ? WHERE id = ?");
            $stmt->bind_param("sdii", $nombre, $precio, $stock, $id);
            $stmt->execute();
            // affected_rows = 0 puede significar "sin cambios"; se confirma que el producto exista
            $chk = $conn->prepare("SELECT id FROM productos WHERE id = ?");
            $chk->bind_param("i", $id);
            $chk->execute();
            if ($chk->get_result()->num_rows === 0) responder(404, ["error" => "Producto no encontrado"]);
            responder(200, ["msj" => "Producto actualizado"]);
            break;

        case 'DELETE': // ELIMINAR
            if (!$id) responder(400, ["error" => "Falta el parámetro id"]);
            $stmt = $conn->prepare("DELETE FROM productos WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            if ($stmt->affected_rows === 0) responder(404, ["error" => "Producto no encontrado"]);
            responder(200, ["msj" => "Producto eliminado"]);
            break;

        default:
            responder(405, ["error" => "Método no permitido"]);
    }
} catch (mysqli_sql_exception $e) {
    // 1062 = código de producto duplicado
    if ($e->getCode() == 1062) responder(409, ["error" => "Ya existe un producto con ese código"]);
    responder(500, ["error" => "Error interno del servidor"]);
}
