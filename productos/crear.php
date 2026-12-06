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

if (isset($_POST['guardar'])) {
    $nombre = trim($_POST['nombre']);
    $codigo = trim($_POST['codigo']);
    $precio = (float) $_POST['precio'];
    $stock  = (int) ($_POST['stock'] ?? 0);

    if ($nombre === '' || $codigo === '' || $precio < 0 || $stock < 0) {
        $error = "Revisa los datos: nombre y código son obligatorios; precio y stock no pueden ser negativos.";
    } else {
        // Consulta preparada: evita inyección SQL
        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare("INSERT INTO productos (nombre, codigo, precio, stock) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssdi", $nombre, $codigo, $precio, $stock);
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
            // 1062 = código duplicado (la columna codigo es UNIQUE)
            $error = ($e->getCode() == 1062)
                ? "Ya existe un producto con ese código."
                : "Error al guardar producto.";
        }
    }
}
?>

<h2>Registrar producto</h2>

<?php if (isset($error)) echo htmlspecialchars($error); ?>

<form method="POST">
    Nombre:<br>
    <input type="text" name="nombre" maxlength="100" required><br><br>

    Código:<br>
    <input type="text" name="codigo" maxlength="50" required><br><br>

    Precio:<br>
    <input type="number" step="0.01" min="0" name="precio" required><br><br>

    Stock inicial:<br>
    <input type="number" min="0" name="stock" value="0" required><br><br>

    <button name="guardar">Guardar</button>
</form>

<a href="listar.php">Volver</a>
