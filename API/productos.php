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

// Lee y valida el cuerpo JSON.
// Obligatorios: nombre, precio. Opcionales: stock, stock_minimo, proveedor_id (null = sin proveedor)
function leerDatos() {
    $d = json_decode(file_get_contents("php://input"), true);
    if (!is_array($d)) {
        responder(400, ["error" => "Cuerpo JSON inválido"]);
    }
    $nombre = trim($d['nombre'] ?? '');
    $precio = $d['precio'] ?? null;
    $stock  = $d['stock'] ?? 0;
    if ($nombre === '' || !is_numeric($precio) || $precio < 0 || !is_numeric($stock) || $stock < 0) {
        responder(400, ["error" => "Datos inválidos: nombre, precio y stock deben ser correctos"]);
    }
    $r = [
        'nombre' => $nombre,
        'codigo' => trim($d['codigo'] ?? ''),
        'precio' => (float) $precio,
        'stock'  => (int) $stock,
    ];
    if (array_key_exists('stock_minimo', $d)) {
        if (!is_numeric($d['stock_minimo']) || $d['stock_minimo'] < 0) {
            responder(400, ["error" => "stock_minimo debe ser un número mayor o igual a 0"]);
        }
        $r['stock_minimo'] = (int) $d['stock_minimo'];
    }
    if (array_key_exists('proveedor_id', $d)) {
        if ($d['proveedor_id'] !== null && (!is_numeric($d['proveedor_id']) || $d['proveedor_id'] <= 0)) {
            responder(400, ["error" => "proveedor_id debe ser un id válido o null"]);
        }
        $r['proveedor_id'] = ($d['proveedor_id'] === null) ? null : (int) $d['proveedor_id'];
    }
    return $r;
}

try {
    switch ($metodo) {
        case 'GET': // CONSULTAR (?id=N un producto, ?bajo=1 solo stock bajo)
            $base = "SELECT p.*, pr.nombre AS proveedor
                       FROM productos p LEFT JOIN proveedores pr ON pr.id = p.proveedor_id";
            if ($id) {
                $stmt = $conn->prepare($base . " WHERE p.id = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $fila = $stmt->get_result()->fetch_assoc();
                if (!$fila) responder(404, ["error" => "Producto no encontrado"]);
                responder(200, $fila);
            }
            $filtro = (isset($_GET['bajo']) && $_GET['bajo'] === '1') ? " WHERE p.stock < p.stock_minimo" : "";
            $res = $conn->query($base . $filtro . " ORDER BY p.id");
            responder(200, $res->fetch_all(MYSQLI_ASSOC));
            break;

        case 'POST': // REGISTRAR
            $d = leerDatos();
            if ($d['codigo'] === '') responder(400, ["error" => "El código es obligatorio"]);
            $minimo = $d['stock_minimo'] ?? 5;
            $prov   = $d['proveedor_id'] ?? null;
            $stmt = $conn->prepare("INSERT INTO productos (nombre, codigo, precio, stock, stock_minimo, proveedor_id) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssdiii", $d['nombre'], $d['codigo'], $d['precio'], $d['stock'], $minimo, $prov);
            $stmt->execute();
            responder(201, ["msj" => "Producto creado", "id" => $conn->insert_id]);
            break;

        case 'PUT': // ACTUALIZAR (stock_minimo y proveedor_id solo se tocan si vienen en el JSON)
            if (!$id) responder(400, ["error" => "Falta el parámetro id"]);
            $d = leerDatos();
            $sets = ["nombre = ?", "precio = ?", "stock = ?"];
            $tipos = "sdi";
            $vals = [$d['nombre'], $d['precio'], $d['stock']];
            if (array_key_exists('stock_minimo', $d)) { $sets[] = "stock_minimo = ?"; $tipos .= "i"; $vals[] = $d['stock_minimo']; }
            if (array_key_exists('proveedor_id', $d)) { $sets[] = "proveedor_id = ?"; $tipos .= "i"; $vals[] = $d['proveedor_id']; }
            $tipos .= "i"; $vals[] = $id;
            $stmt = $conn->prepare("UPDATE productos SET " . implode(", ", $sets) . " WHERE id = ?");
            $stmt->bind_param($tipos, ...$vals);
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
    if ($e->getCode() == 1062) responder(409, ["error" => "Ya existe un producto con ese código"]);
    if ($e->getCode() == 1452) responder(400, ["error" => "El proveedor indicado no existe"]);
    responder(500, ["error" => "Error interno del servidor"]);
}
