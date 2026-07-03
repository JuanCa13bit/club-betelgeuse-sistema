<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
verificar_sesion(['admin','director','secretario']);

if (!isset($_GET['id'])) exit;
$id = intval($_GET['id']);

// Todas las clases regulares y avanzadas
$clases_reg = $conn->query("SELECT id, nombre FROM clases_regulares ORDER BY edad_requerida");
$clases_av = $conn->query("SELECT ca.id, ca.nombre, cr.nombre AS clase_base FROM clases_avanzadas ca JOIN clases_regulares cr ON ca.clase_regular_id = cr.id ORDER BY ca.edad_min");

// Las que ya tiene
$tiene_reg = [];
$res = $conn->query("SELECT clase_regular_id FROM logros_clase_regular WHERE miembro_id = $id");
while ($r = $res->fetch_assoc()) $tiene_reg[] = $r['clase_regular_id'];

$tiene_av = [];
$res = $conn->query("SELECT clase_avanzada_id FROM logros_clase_avanzada WHERE miembro_id = $id");
while ($r = $res->fetch_assoc()) $tiene_av[] = $r['clase_avanzada_id'];
?>

<form id="formClases">
    <input type="hidden" name="miembro_id" value="<?= $id ?>">
    <h6 class="fw-bold">Clases Regulares</h6>
    <?php while ($c = $clases_reg->fetch_assoc()): ?>
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="regulares[]" value="<?= $c['id'] ?>" <?= in_array($c['id'], $tiene_reg) ? 'checked' : '' ?>>
            <label class="form-check-label"><?= $c['nombre'] ?></label>
        </div>
    <?php endwhile; ?>

    <h6 class="fw-bold mt-4">Clases Avanzadas</h6>
    <?php while ($a = $clases_av->fetch_assoc()): ?>
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="avanzadas[]" value="<?= $a['id'] ?>" <?= in_array($a['id'], $tiene_av) ? 'checked' : '' ?>>
            <label class="form-check-label"><?= $a['nombre'] ?> (<?= $a['clase_base'] ?>)</label>
        </div>
    <?php endwhile; ?>

    <button type="submit" class="btn btn-success w-100 mt-3 rounded-pill">
        <i class="bi bi-save me-2"></i> Guardar Clases
    </button>
</form>

<script>
document.getElementById('formClases').addEventListener('submit', function(e) {
    e.preventDefault();
    var formData = new FormData(this);
    fetch('actualizar_clases.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            alert('Clases actualizadas.');
            var offcanvas = bootstrap.Offcanvas.getInstance(document.getElementById('offcanvasClases'));
            offcanvas.hide();
        } else {
            alert('Error: ' + data.message);
        }
    });
});
</script>