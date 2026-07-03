<?php
require_once 'includes/config.php';
if (!isset($_GET['miembro_id']) || !isset($_GET['categoria'])) exit;
$miembro_id = intval($_GET['miembro_id']);
$categoria_id = intval($_GET['categoria']);

$where_cat = $categoria_id > 0 ? "AND e.categoria_id = $categoria_id" : "";
$especialidades = $conn->query("SELECT e.id, e.nombre_especialidad, cat.nombre_categoria FROM especialidades e JOIN categorias_especialidades cat ON e.categoria_id = cat.id WHERE 1 $where_cat ORDER BY cat.nombre_categoria, e.nombre_especialidad");

// Especialidades que ya tiene
$tiene = [];
$res = $conn->query("SELECT especialidad_id FROM logros_especialidad WHERE miembro_id = $miembro_id");
while ($r = $res->fetch_assoc()) $tiene[] = $r['especialidad_id'];

while ($esp = $especialidades->fetch_assoc()):
    $checked = in_array($esp['id'], $tiene) ? 'checked' : '';
?>
<div class="form-check">
    <input class="form-check-input" type="checkbox" name="especialidad_<?= $esp['id'] ?>" value="<?= $esp['id'] ?>" id="esp_<?= $esp['id'] ?>" <?= $checked ?>>
    <label class="form-check-label" for="esp_<?= $esp['id'] ?>">
        <?= $esp['nombre_especialidad'] ?> <small class="text-muted">(<?= $esp['nombre_categoria'] ?>)</small>
    </label>
</div>
<?php endwhile; ?>