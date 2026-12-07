<?php
session_start();
// 1. Verificación de sesión
if (!isset($_SESSION['usuario'])) { 
    header("Location: ../auth/login.php"); 
    exit(); 
}

include("../config/conexion.php");

// 2. Lógica para registrar la salida
if (isset($_POST['registrar'])) {
    $producto_id = (int)($_POST['producto_id'] ?? 0);
    $cantidad    = (int)($_POST['cantidad'] ?? 0);
    $user_id     = $_SESSION['user_id']; // Capturamos quién hace la salida

    if ($producto_id <= 0 || $cantidad <= 0) {
        $error = "Selecciona un producto y una cantidad mayor que cero.";
    } else {
        $conn->begin_transaction();
        try {
            // Descuenta solo si alcanza el stock (evita stock negativo aunque haya dos salidas a la vez)
            $upd = $conn->prepare("UPDATE productos SET stock = stock - ? WHERE id = ? AND stock >= ?");
            $upd->bind_param("iii", $cantidad, $producto_id, $cantidad);
            $upd->execute();

            if ($upd->affected_rows === 0) {
                $conn->rollback();
                $chk = $conn->prepare("SELECT stock FROM productos WHERE id = ?");
                $chk->bind_param("i", $producto_id);
                $chk->execute();
                $fila = $chk->get_result()->fetch_assoc();
                $error = $fila ? "¡Error! Stock insuficiente. Solo quedan " . $fila['stock'] . " unidades."
                               : "El producto seleccionado no existe.";
            } else {
                // Registrar el movimiento de salida (con el usuario que lo hizo)
                $ins = $conn->prepare("INSERT INTO movimientos (producto_id, usuario_id, tipo, cantidad) VALUES (?, ?, 'salida', ?)");
                $ins->bind_param("iii", $producto_id, $user_id, $cantidad);
                $ins->execute();
                $conn->commit();

                // ¿Quedó por debajo de su stock mínimo? -> alerta
                $st = $conn->prepare("SELECT nombre, stock, stock_minimo FROM productos WHERE id = ?");
                $st->bind_param("i", $producto_id);
                $st->execute();
                $p = $st->get_result()->fetch_assoc();
                if ($p['stock'] < $p['stock_minimo']) {
                    header("Location: ../productos/listar.php?msg=stock_bajo&p=" . urlencode($p['nombre']));
                } else {
                    header("Location: ../productos/listar.php?msg=salida_ok");
                }
                exit();
            }
        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            $error = "No se pudo registrar la salida.";
        }
    }
}

// 3. Obtener productos para el select
$productos = $conn->query("SELECT * FROM productos");

include("../includes/header.php");
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow">
            <!-- Header en Rojo para diferenciar que es una SALIDA -->
            <div class="card-header bg-danger text-white">
                <h4 class="mb-0"><i class="bi bi-arrow-up-circle"></i> Registrar Salida</h4>
            </div>
            <div class="card-body">
                
                <!-- Alerta de error si el stock no alcanza -->
                <?php if (isset($error)): ?>
                    <div class="alert alert-warning alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle-fill"></i> <?= $error ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Seleccionar Producto</label>
                        <select name="producto_id" class="form-select" required>
                            <option value="">Seleccione un producto...</option>
                            <?php while ($p = $productos->fetch_assoc()) { ?>
                                <option value="<?= $p['id'] ?>">
                                    <?= htmlspecialchars($p['nombre']) ?> (Disponible: <?= $p['stock'] ?>)
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Cantidad a retirar</label>
                        <input type="number" name="cantidad" class="form-control" min="1" placeholder="Ej: 5" required>
                    </div>
                    <div class="d-grid gap-2">
                        <button name="registrar" class="btn btn-danger">
                            <i class="bi bi-dash-circle"></i> Confirmar Salida
                        </button>
                        <a href="../productos/listar.php" class="btn btn-light border">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include("../includes/footer.php"); ?>
