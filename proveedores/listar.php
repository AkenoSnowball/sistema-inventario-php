<?php
session_start();
if (!isset($_SESSION['usuario'])) { header("Location: ../auth/login.php"); exit(); }

include("../config/conexion.php");
$es_admin = ($_SESSION['rol'] === 'Admin');

// Mensajes permitidos (lista blanca: nunca se imprime texto recibido por URL)
$mensajes = [
    'creado'    => 'Proveedor registrado correctamente.',
    'editado'   => 'Proveedor actualizado correctamente.',
    'eliminado' => 'Proveedor eliminado. Sus productos quedaron como "Sin asignar".',
];
$msg = $mensajes[$_GET['msg'] ?? ''] ?? null;

// Búsqueda opcional por nombre o NIT (consulta preparada)
$q = trim($_GET['q'] ?? '');
$like = '%' . $q . '%';
$stmt = $conn->prepare(
    "SELECT pr.*, COUNT(p.id) AS total_productos
       FROM proveedores pr
       LEFT JOIN productos p ON p.proveedor_id = pr.id
      WHERE pr.nombre LIKE ? OR pr.nit LIKE ?
      GROUP BY pr.id
      ORDER BY pr.nombre"
);
$stmt->bind_param("ss", $like, $like);
$stmt->execute();
$proveedores = $stmt->get_result();

include("../includes/header.php");
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-truck"></i> Proveedores</h2>
    <?php if ($es_admin): ?>
        <a href="crear.php" class="btn btn-primary"><i class="bi bi-plus-circle"></i> Nuevo Proveedor</a>
    <?php endif; ?>
</div>

<?php if ($msg): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?= htmlspecialchars($msg) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-6">
        <input type="text" name="q" class="form-control" placeholder="Buscar por nombre o NIT" value="<?= htmlspecialchars($q) ?>">
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-secondary"><i class="bi bi-search"></i> Buscar</button>
        <?php if ($q !== ''): ?><a href="listar.php" class="btn btn-link">Limpiar</a><?php endif; ?>
    </div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-dark">
                <tr>
                    <th>Nombre</th>
                    <th>NIT</th>
                    <th>Teléfono</th>
                    <th>Correo</th>
                    <th>Dirección</th>
                    <th class="text-center">Productos</th>
                    <?php if ($es_admin): ?><th class="text-center">Acciones</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if ($proveedores->num_rows === 0): ?>
                    <tr><td colspan="<?= $es_admin ? 7 : 6 ?>" class="text-center text-muted py-4">No hay proveedores para mostrar.</td></tr>
                <?php endif; ?>
                <?php while ($p = $proveedores->fetch_assoc()): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($p['nombre']) ?></strong></td>
                    <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($p['nit']) ?></span></td>
                    <td><?= htmlspecialchars($p['telefono'] ?? '—') ?></td>
                    <td><?= htmlspecialchars($p['correo'] ?? '—') ?></td>
                    <td><?= htmlspecialchars($p['direccion'] ?? '—') ?></td>
                    <td class="text-center"><span class="badge bg-info text-dark"><?= (int)$p['total_productos'] ?></span></td>
                    <?php if ($es_admin): ?>
                    <td class="text-center">
                        <a href="editar.php?id=<?= (int)$p['id'] ?>" class="btn btn-sm btn-outline-warning"><i class="bi bi-pencil"></i></a>
                        <!-- Eliminar por POST (no por enlace GET) -->
                        <form method="POST" action="eliminar.php" class="d-inline"
                              onsubmit="return confirm('¿Eliminar este proveedor? Sus productos quedarán sin proveedor asignado.')">
                            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include("../includes/footer.php"); ?>
