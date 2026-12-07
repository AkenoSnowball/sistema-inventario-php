<?php
session_start();
// 1. Protección de ruta: Si no hay sesión, al login
if (!isset($_SESSION['usuario'])) { 
    header("Location: ../auth/login.php"); 
    exit(); 
}

include("../config/conexion.php");
$es_admin = ($_SESSION['rol'] === 'Admin');

// 2. Mensajes (lista blanca; el nombre del producto se imprime siempre escapado)
$aviso = null; $tipo_aviso = 'success';
$msg = $_GET['msg'] ?? '';
if ($msg === 'entrada_ok')      { $aviso = 'Entrada registrada correctamente.'; }
elseif ($msg === 'salida_ok')   { $aviso = 'Salida registrada correctamente.'; }
elseif ($msg === 'stock_bajo')  {
    $aviso = 'Salida registrada. ¡Atención! "' . ($_GET['p'] ?? 'El producto') . '" quedó por debajo de su stock mínimo.';
    $tipo_aviso = 'warning';
}

// 3. Filtro "solo stock bajo" y conteo para la alerta
$solo_bajo = (($_GET['filtro'] ?? '') === 'bajo');
$total_bajo = (int)$conn->query("SELECT COUNT(*) AS n FROM productos WHERE stock < stock_minimo")->fetch_assoc()['n'];

$sql = "SELECT p.*, pr.nombre AS proveedor
          FROM productos p
          LEFT JOIN proveedores pr ON pr.id = p.proveedor_id"
     . ($solo_bajo ? " WHERE p.stock < p.stock_minimo" : "")
     . " ORDER BY p.id";
$resultado = $conn->query($sql);

include("../includes/header.php"); 
?>

<!-- 4. Navegación superior (Prueba) -->
<div class="mb-3">
    <a href="../movimientos/entrada.php" class="btn btn-sm btn-link">Entrada</a> |
    <a href="../movimientos/salida.php" class="btn btn-sm btn-link">Salida</a>
</div>

<?php if ($aviso): ?>
    <div class="alert alert-<?= $tipo_aviso ?> alert-dismissible fade show">
        <?= htmlspecialchars($aviso) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($total_bajo > 0 && !$solo_bajo): ?>
    <div class="alert alert-warning d-flex justify-content-between align-items-center">
        <span><i class="bi bi-exclamation-triangle"></i> <strong><?= $total_bajo ?></strong> producto(s) por debajo de su stock mínimo.</span>
        <a href="listar.php?filtro=bajo" class="btn btn-sm btn-warning">Ver solo stock bajo</a>
    </div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-box-seam"></i> Inventario de Productos<?= $solo_bajo ? ' <small class="text-danger">(stock bajo)</small>' : '' ?></h2>
    <div>
        <?php if ($solo_bajo): ?><a href="listar.php" class="btn btn-outline-secondary">Ver todos</a><?php endif; ?>
        <?php if ($es_admin): ?>
            <a href="crear.php" class="btn btn-primary"><i class="bi bi-plus-circle"></i> Nuevo Producto</a>
        <?php endif; ?>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Código</th>
                        <th>Precio</th>
                        <th>Stock</th>
                        <th>Mínimo</th>
                        <th>Proveedor</th>
                        <?php if ($es_admin): ?><th class="text-center">Acciones</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($resultado->num_rows === 0): ?>
                        <tr><td colspan="<?= $es_admin ? 8 : 7 ?>" class="text-center text-muted py-4">No hay productos para mostrar.</td></tr>
                    <?php endif; ?>
                    <?php while ($p = $resultado->fetch_assoc()) { ?>
                    <tr>
                        <td><?= (int)$p['id'] ?></td>
                        <td><strong><?= htmlspecialchars($p['nombre']) ?></strong></td>
                        <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($p['codigo']) ?></span></td>
                        <td>$<?= number_format($p['precio'], 2) ?></td>
                        <td>
                            <?php if ((int)$p['stock'] === 0): ?>
                                <span class="badge bg-dark">Agotado</span>
                            <?php elseif ($p['stock'] < $p['stock_minimo']): ?>
                                <span class="badge bg-danger">Bajo: <?= (int)$p['stock'] ?></span>
                            <?php else: ?>
                                <span class="badge bg-success"><?= (int)$p['stock'] ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?= (int)$p['stock_minimo'] ?></td>
                        <td><?= $p['proveedor'] ? htmlspecialchars($p['proveedor']) : '<span class="text-muted">Sin asignar</span>' ?></td>
                        <?php if ($es_admin): ?>
                        <td class="text-center">
                            <a href="editar.php?id=<?= (int)$p['id'] ?>" class="btn btn-sm btn-outline-warning">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <a href="eliminar.php?id=<?= (int)$p['id'] ?>" 
                               class="btn btn-sm btn-outline-danger"
                               onclick="return confirm('¿Eliminar este producto?')">
                                <i class="bi bi-trash"></i>
                            </a>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="mt-4">
    <a href="../index.php" class="btn-outline-primary">Volver al Inicio</a>
</div>

<?php include("../includes/footer.php"); ?>
