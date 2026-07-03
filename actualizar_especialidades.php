<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
verificar_sesion(['admin','director','secretario']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['miembro_id'])) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

$miembro_id = intval($_POST['miembro_id']);
$seleccionadas = isset($_POST['especialidades']) ? $_POST['especialidades'] : [];

// Obtener las actuales
$actuales = [];
$res = $conn->query("SELECT especialidad_id FROM logros_especialidad WHERE miembro_id = $miembro_id");
while ($r = $res->fetch_assoc()) $actuales[] = $r['especialidad_id'];

// Eliminar las que no están en $seleccionadas
$eliminar = array_diff($actuales, $seleccionadas);
foreach ($eliminar as $esp_id) {
    $conn->query("DELETE FROM logros_especialidad WHERE miembro_id = $miembro_id AND especialidad_id = $esp_id");
}

echo json_encode(['success' => true, 'message' => 'Especialidades actualizadas.']);