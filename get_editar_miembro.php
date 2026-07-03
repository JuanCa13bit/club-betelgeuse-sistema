<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
verificar_sesion(['admin','director','secretario']);

if (!isset($_GET['id'])) exit;
$id = intval($_GET['id']);

// Obtener datos completos
$miembro = $conn->query("
    SELECT m.*, u.nombre, u.apellido, u.dni, u.celular, u.celular_emergencia,
           u.fecha_nacimiento, u.bautizado, u.tipo_sangre, u.alergias, u.foto,
           un.id AS unidad_id, un.nombre AS unidad_nombre,
           cr.nombre AS clase_actual_nombre
    FROM miembros m
    JOIN usuarios u ON m.usuario_id = u.id
    LEFT JOIN miembro_unidad mu ON m.id = mu.miembro_id
    LEFT JOIN unidades un ON mu.unidad_id = un.id
    LEFT JOIN clases_regulares cr ON m.clase_actual_id = cr.id
    WHERE m.id = $id
")->fetch_assoc();
if (!$miembro) exit;

// Unidades disponibles (solo para líderes)
$unidades = $conn->query("SELECT id, nombre FROM unidades ORDER BY genero, edad_min");
// Clases para líderes (selección de clase que lidera)
$clases = $conn->query("SELECT id, nombre FROM clases_regulares ORDER BY edad_requerida");

// Para líderes: obtener la clase que lidera actualmente
$clase_lider_actual = null;
if ($miembro['tipo'] == 'lider') {
    $res = $conn->query("SELECT cr.id, cr.nombre FROM lider_clase lc JOIN clases_regulares cr ON lc.clase_regular_id = cr.id WHERE lc.miembro_id = $id");
    $clase_lider_actual = $res->fetch_assoc();
}

$tipos_sangre = ['A+','A-','B+','B-','AB+','AB-','O+','O-'];
?>

<form id="formEditarMiembro" enctype="multipart/form-data">
    <input type="hidden" name="miembro_id" value="<?= $miembro['id'] ?>">
    <input type="hidden" name="tipo" value="<?= $miembro['tipo'] ?>">
    <div class="row">
        <div class="col-md-6">
            <h5 class="fw-bold mb-3"><i class="bi bi-person-lines-fill me-2"></i>Datos Personales</h5>
            <div class="mb-2">
                <label class="form-label fw-semibold small text-secondary">Nombre *</label>
                <input type="text" name="nombre" class="form-control" value="<?= htmlspecialchars($miembro['nombre']) ?>" required>
            </div>
            <div class="mb-2">
                <label class="form-label fw-semibold small text-secondary">Apellido *</label>
                <input type="text" name="apellido" class="form-control" value="<?= htmlspecialchars($miembro['apellido']) ?>" required>
            </div>
            <div class="mb-2">
                <label class="form-label fw-semibold small text-secondary">DNI *</label>
                <input type="text" name="dni" class="form-control" value="<?= $miembro['dni'] ?>" required>
            </div>
            <div class="mb-2">
                <label class="form-label fw-semibold small text-secondary">Celular</label>
                <input type="text" name="celular" class="form-control" value="<?= $miembro['celular'] ?>">
            </div>
            <div class="mb-2">
                <label class="form-label fw-semibold small text-secondary">Celular Emergencia</label>
                <input type="text" name="celular_emergencia" class="form-control" value="<?= $miembro['celular_emergencia'] ?>">
            </div>
            <div class="mb-2">
                <label class="form-label fw-semibold small text-secondary">Fecha de Nacimiento *</label>
                <input type="date" name="fecha_nacimiento" class="form-control" value="<?= $miembro['fecha_nacimiento'] ?>" required>
            </div>
            <div class="mb-2">
                <label class="form-label fw-semibold small text-secondary">Tipo de Sangre</label>
                <select name="tipo_sangre" class="form-select">
                    <option value="">Seleccionar</option>
                    <?php foreach ($tipos_sangre as $ts): ?>
                        <option value="<?= $ts ?>" <?= $miembro['tipo_sangre'] == $ts ? 'selected' : '' ?>><?= $ts ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-2">
                <label class="form-label fw-semibold small text-secondary">Alergias</label>
                <input type="text" name="alergias" class="form-control" value="<?= $miembro['alergias'] ?>">
            </div>
            <div class="form-check mt-2">
                <input type="checkbox" name="bautizado" class="form-check-input" id="bautizado" value="1" <?= $miembro['bautizado'] ? 'checked' : '' ?>>
                <label class="form-check-label fw-semibold" for="bautizado">Bautizado</label>
            </div>
        </div>
        <div class="col-md-6">
            <h5 class="fw-bold mb-3"><i class="bi bi-geo-alt-fill me-2"></i>Asignación</h5>
            <?php if ($miembro['tipo'] == 'conquistador'): ?>
                <!-- Conquistador: solo mostrar información de clase y unidad actual (no editable) -->
                <div class="mb-3">
                    <label class="form-label fw-semibold small text-secondary">Unidad Actual</label>
                    <input type="text" class="form-control" value="<?= $miembro['unidad_nombre'] ?? 'Sin unidad' ?>" disabled>
                    <small class="text-muted">La unidad se asigna automáticamente según la edad y género.</small>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small text-secondary">Clase Actual</label>
                    <input type="text" class="form-control" value="<?= $miembro['clase_actual_nombre'] ?? 'Sin asignar' ?>" disabled>
                    <small class="text-muted">Se recalculará al guardar si cambia la fecha de nacimiento.</small>
                </div>
            <?php else: ?>
                <!-- Líder: puede seleccionar unidad y clase que lidera -->
                <div class="mb-3">
                    <label class="form-label fw-semibold small text-secondary">Unidad</label>
                    <select name="unidad_id" class="form-select">
                        <option value="">Sin unidad</option>
                        <?php while ($u = $unidades->fetch_assoc()): ?>
                            <option value="<?= $u['id'] ?>" <?= $miembro['unidad_id'] == $u['id'] ? 'selected' : '' ?>><?= $u['nombre'] ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small text-secondary">Clase que lidera</label>
                    <select name="clase_lider_id" class="form-select">
                        <option value="">Ninguna</option>
                        <?php while ($c = $clases->fetch_assoc()): ?>
                            <option value="<?= $c['id'] ?>" <?= ($clase_lider_actual && $clase_lider_actual['id'] == $c['id']) ? 'selected' : '' ?>><?= $c['nombre'] ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
            <?php endif; ?>
            <div class="mb-3">
                <label class="form-label fw-semibold small text-secondary">Foto actual</label><br>
                <?php if ($miembro['foto']): ?>
                    <img src="<?= $miembro['foto'] ?>" style="max-width: 100px; border-radius: 12px;" alt="Foto"><br>
                <?php else: ?>
                    <span class="text-muted">Sin foto</span><br>
                <?php endif; ?>
                <label class="form-label fw-semibold small text-secondary mt-2">Cambiar foto</label>
                <input type="file" name="foto" class="form-control" accept="image/*">
                <small class="text-muted">JPG, PNG o WebP. Máx 2 MB.</small>
            </div>
        </div>
    </div>
    <hr>
    <div class="d-flex justify-content-between mt-3">
        <button type="button" class="btn btn-outline-secondary rounded-pill" onclick="abrirClases(<?= $miembro['id'] ?>)">
            <i class="bi bi-book"></i> Clases
        </button>
        <button type="button" class="btn btn-outline-primary rounded-pill" onclick="abrirEspecialidades(<?= $miembro['id'] ?>)">
            <i class="bi bi-star"></i> Especialidades
        </button>
        <button type="submit" class="btn btn-primary rounded-pill">
            <i class="bi bi-check-circle me-2"></i> Guardar Cambios
        </button>
    </div>
</form>