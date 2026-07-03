<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
verificar_sesion(['admin','director','secretario']);

if (!isset($_GET['id'])) exit;
$id = intval($_GET['id']);

// Solo se muestran las especialidades que ya posee
$especialidades = $conn->query("
    SELECT e.id, e.nombre_especialidad, cat.nombre_categoria
    FROM logros_especialidad le
    JOIN especialidades e ON le.especialidad_id = e.id
    JOIN categorias_especialidades cat ON e.categoria_id = cat.id
    WHERE le.miembro_id = $id
    ORDER BY cat.nombre_categoria, e.nombre_especialidad
");
?>

<form id="formEspecialidades">
    <input type="hidden" name="miembro_id" value="<?= $id ?>">
    <?php if ($especialidades->num_rows > 0): ?>
        <p class="text-muted">Desmarca las especialidades que deseas quitar.</p>
        <?php while ($esp = $especialidades->fetch_assoc()): ?>
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="especialidades[]" value="<?= $esp['id'] ?>" id="esp_<?= $esp['id'] ?>" checked>
                <label class="form-check-label" for="esp_<?= $esp['id'] ?>">
                    <?= $esp['nombre_especialidad'] ?> <small class="text-muted">(<?= $esp['nombre_categoria'] ?>)</small>
                </label>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p class="text-muted">Este miembro no tiene especialidades registradas.</p>
    <?php endif; ?>
    <button type="submit" class="btn btn-success w-100 mt-3 rounded-pill">
        <i class="bi bi-save me-2"></i> Guardar Especialidades
    </button>
</form>

<script>
document.getElementById('formEspecialidades').addEventListener('submit', function(e) {
    e.preventDefault();
    var formData = new FormData(this);
    fetch('actualizar_especialidades.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            alert('Especialidades actualizadas.');
            var offcanvas = bootstrap.Offcanvas.getInstance(document.getElementById('offcanvasEspecialidades'));
            offcanvas.hide();
        } else {
            alert('Error: ' + data.message);
        }
    });
});
</script>