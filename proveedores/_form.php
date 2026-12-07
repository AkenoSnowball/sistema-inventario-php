<?php /* Formulario compartido por crear.php y editar.php. Variables: $titulo, $boton, $v, $error */ ?>
<div class="row justify-content-center">
    <div class="col-md-7">
        <div class="card shadow">
            <div class="card-header bg-primary text-white"><h4 class="mb-0"><i class="bi bi-truck"></i> <?= htmlspecialchars($titulo) ?></h4></div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <form method="POST">
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label class="form-label">Nombre del proveedor *</label>
                            <input type="text" name="nombre" class="form-control" maxlength="100" required value="<?= htmlspecialchars($v['nombre']) ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">NIT *</label>
                            <input type="text" name="nit" class="form-control" maxlength="30" required value="<?= htmlspecialchars($v['nit']) ?>">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-5 mb-3">
                            <label class="form-label">Teléfono</label>
                            <input type="text" name="telefono" class="form-control" maxlength="30" value="<?= htmlspecialchars($v['telefono']) ?>">
                        </div>
                        <div class="col-md-7 mb-3">
                            <label class="form-label">Correo electrónico</label>
                            <input type="email" name="correo" class="form-control" maxlength="100" value="<?= htmlspecialchars($v['correo']) ?>">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Dirección</label>
                        <input type="text" name="direccion" class="form-control" maxlength="150" value="<?= htmlspecialchars($v['direccion']) ?>">
                    </div>
                    <div class="d-grid gap-2">
                        <button name="guardar" class="btn btn-primary"><?= htmlspecialchars($boton) ?></button>
                        <a href="listar.php" class="btn btn-light border">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
