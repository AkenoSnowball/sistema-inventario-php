<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: auth/login.php");
    exit();
}

include("config/conexion.php");
include("includes/header.php");  // TRAE EL DISEÑO DE header

// --- CONSULTAS PARA REPORTES ---

// 1. Calcular el Valor Total del Inventario
$res_valor = $conn->query("SELECT SUM(precio * stock) AS total_monetario FROM productos");
$datos_valor = $res_valor->fetch_assoc();
$total_dinero = $datos_valor['total_monetario'] ?? 0;

// 2. Contar total de productos distintos
$res_prod = $conn->query("SELECT COUNT(*) AS total_items FROM productos");
$datos_prod = $res_prod->fetch_assoc();
$total_items = $datos_prod['total_items'] ?? 0;

// 3. Productos con stock bajo (por debajo de su stock mínimo)
$res_critico = $conn->query("SELECT COUNT(*) AS critico FROM productos WHERE stock < stock_minimo");
$datos_critico = $res_critico->fetch_assoc();
$total_critico = $datos_critico['critico'] ?? 0;

// 4. Detalle de las alertas (los 5 más urgentes) con su proveedor para reponer
$alertas = $conn->query(
    "SELECT p.nombre, p.codigo, p.stock, p.stock_minimo, pr.nombre AS proveedor, pr.telefono
       FROM productos p
       LEFT JOIN proveedores pr ON pr.id = p.proveedor_id
      WHERE p.stock < p.stock_minimo
      ORDER BY (p.stock - p.stock_minimo) ASC, p.nombre
      LIMIT 5"
);
?>

<div class="container mt-4">
    <div class="row mb-5">
        <div class="col-12">
            <h2 class="display-6">Resumen de Inventario</h2>
            <p class="text-muted">Estado financiero y operativo en tiempo real.</p>
        </div>
        
        <div class="col-md-4">
            <div class="card bg-primary text-white shadow">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-uppercase mb-1">Capital Invertido</h6>
                            <h2 class="mb-0">$<?= number_format($total_dinero, 2) ?></h2>
                        </div>
                        <i class="bi bi-currency-dollar fs-1"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card bg-info text-white shadow">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-uppercase mb-1">Productos Registrados</h6>
                            <h2 class="mb-0"><?= $total_items ?></h2>
                        </div>
                        <i class="bi bi-box-seam fs-1"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card <?= ($total_critico > 0) ? 'bg-danger' : 'bg-success' ?> text-white shadow">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-uppercase mb-1">Stock Bajo (bajo su mínimo)</h6>
                            <h2 class="mb-0"><?= $total_critico ?></h2>
                        </div>
                        <i class="bi bi-exclamation-triangle fs-1"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if ($total_critico > 0): ?>
    <div class="card border-danger shadow-sm mb-5">
        <div class="card-header bg-danger text-white d-flex justify-content-between align-items-center">
            <span><i class="bi bi-exclamation-triangle"></i> Alertas de bajo inventario</span>
            <a href="productos/listar.php?filtro=bajo" class="btn btn-sm btn-light">Ver todos (<?= (int)$total_critico ?>)</a>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Producto</th><th>Stock</th><th>Mínimo</th><th>Proveedor para reponer</th></tr></thead>
                <tbody>
                <?php while ($a = $alertas->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($a['nombre']) ?></strong> <span class="badge bg-light text-dark border"><?= htmlspecialchars($a['codigo']) ?></span></td>
                        <td><span class="badge <?= ((int)$a['stock'] === 0) ? 'bg-dark' : 'bg-danger' ?>"><?= (int)$a['stock'] ?></span></td>
                        <td><?= (int)$a['stock_minimo'] ?></td>
                        <td><?= $a['proveedor'] ? htmlspecialchars($a['proveedor']) . ($a['telefono'] ? ' · ' . htmlspecialchars($a['telefono']) : '') : '<span class="text-muted">Sin asignar</span>' ?></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <div class="row g-4 text-center">
        <h3>Accesos Rápidos</h3>
        <div class="col-md-3">
                <a href="productos/listar.php" class="btn btn-outline-primary w-100 py-3">
                <i class="bi bi-list-ul"></i> Gestionar Productos
            </a>
        </div>
        <div class="col-md-3">
            <a href="proveedores/listar.php" class="btn btn-outline-secondary w-100 py-3">
                <i class="bi bi-truck"></i> Proveedores
            </a>
        </div>
        <div class="col-md-3">
            <a href="movimientos/entrada.php" class="btn btn-outline-success w-100 py-3">
                <i class="bi bi-plus-lg"></i> Registrar Entrada
            </a>
        </div>
        <div class="col-md-3">
            <a href="movimientos/salida.php" class="btn btn-outline-warning w-100 py-3">
                <i class="bi bi-dash-lg"></i> Registrar Salida
            </a>
        </div>
    </div>
</div>

<?php include("includes/footer.php"); ?>  