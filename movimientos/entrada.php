<?php
session_start();
include("../config/conexion.php");
// 1. Verificación de sesión
if (!isset($_SESSION['usuario'])) { 
    header("Location: ../auth/login.php"); 
    exit(); 
}

// 2. Lógica para registrar la entrada (Procesar el formulario)
if (isset($_POST['registrar'])) {
    $producto_id = (int)($_POST['producto_id'] ?? 0);
    $cantidad    = (int)($_POST['cantidad'] ?? 0);
    $user_id     = $_SESSION['user_id']; // Capturamos quién hace la entrada

    if ($producto_id <= 0 || $cantidad <= 0) {
        $error = "Selecciona un producto y una cantidad mayor que cero.";
    } else {
        $conn->begin_transaction();
        try {
            // Registrar movimiento (la llave foránea valida que el producto exista)
            $stmt1 = $conn->prepare("INSERT INTO movimientos (producto_id, usuario_id, tipo, cantidad) VALUES (?, ?, 'entrada', ?)");
            $stmt1->bind_param("iii", $producto_id, $user_id, $cantidad);
            $stmt1->execute();

            // Aumentar stock en la tabla productos
            $stmt2 = $conn->prepare("UPDATE productos SET stock = stock + ? WHERE id = ?");
            $stmt2->bind_param("ii", $cantidad, $producto_id);
            $stmt2->execute();

            $conn->commit();
            header("Location: ../productos/listar.php?msg=entrada_ok");
            exit();
        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            $error = "No se pudo registrar la entrada.";
        }
    }
}

// 3. Obtener productos para el menú desplegable
$productos = $conn->query("SELECT * FROM productos");

include("../includes/header.php");
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow">
            <div class="card-header bg-success text-white">
                <h4 class="mb-0"><i class="bi bi-arrow-down-circle"></i> Registrar Entrada</h4>
            </div>
            <div class="card-body">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Seleccionar Producto</label>
                        <select name="producto_id" class="form-select" required>
                            <option value="">Seleccione un producto...</option>
                            <?php while ($p = $productos->fetch_assoc()) { ?>
                                <option value="<?= $p['id'] ?>">
                                    <?= htmlspecialchars($p['nombre']) ?> (Stock actual: <?= $p['stock'] ?>)
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Cantidad a ingresar</label>
                        <input type="number" name="cantidad" class="form-control" min="1" placeholder="Ej: 10" required>
                    </div>
                    <div class="d-grid gap-2">
                        <button name="registrar" class="btn btn-success">
                            <i class="bi bi-check-circle"></i> Guardar Entrada
                        </button>
                        <a href="../productos/listar.php" class="btn btn-light border">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include("../includes/footer.php"); ?>
