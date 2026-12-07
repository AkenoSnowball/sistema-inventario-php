<?php /* Formulario compartido por crear.php y editar.php.
         Variables: $titulo, $boton, $v, $error, $proveedores, $pide_stock */
$nombre_boton = $pide_stock ? 'guardar' : 'actualizar';
?>
<div class="row justify-content-center">
    <div class="col-md-7">
        <div class="card shadow">
            <div class="card-header bg-primary text-white"><h4 class="mb-0"><i class="bi bi-box-seam"></i> <?= htmlspecialchars($titulo) ?></h4></div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <form method="POST">
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label class="form-label">Nombre *</label>
                            <input type="text" name="nombre" class="form-control" maxlength="100" required value="<?= htmlspecialchars($v['nombre']) ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Código *</label>
                            <input type="text" name="codigo" class="form-control" maxlength="50" required value="<?= htmlspecialchars($v['codigo']) ?>">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Precio *</label>
                            <input type="number" step="0.01" min="0" name="precio" class="form-control" required value="<?= htmlspecialchars($v['precio']) ?>">
                        </div>
                        <?php if ($pide_stock): ?>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Stock inicial</label>
                            <input type="number" min="0" name="stock" class="form-control" required value="<?= htmlspecialchars($v['stock']) ?>">
                        </div>
                        <?php endif; ?>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Stock mínimo (alerta)</label>
                            <input type="number" min="0" name="stock_minimo" class="form-control" required value="<?= htmlspecialchars($v['stock_minimo']) ?>">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Proveedor</label>
                        <select name="proveedor_id" class="form-select">
                            <option value="">Sin asignar</option>
                            <?php while ($pr = $proveedores->fetch_assoc()): ?>
                                <option value="<?= (int)$pr['id'] ?>" <?= ((string)$pr['id'] === (string)$v['proveedor_id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($pr['nombre']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="d-grid gap-2">
                        <button name="<?= $nombre_boton ?>" class="btn btn-primary"><?= htmlspecialchars($boton) ?></button>
                        <a href="listar.php" class="btn btn-light border">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
