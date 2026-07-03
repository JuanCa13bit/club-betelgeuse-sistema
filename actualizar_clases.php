<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
verificar_sesion(['admin','director','secretario']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['miembro_id'])) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

$miembro_id = intval($_POST['miembro_id']);
$reg = isset($_POST['regulares']) ? $_POST['regulares'] : [];
$av = isset($_POST['avanzadas']) ? $_POST['avanzadas'] : [];

// Regulares
$actuales_reg = [];
$res = $conn->query("SELECT clase_regular_id FROM logros_clase_regular WHERE miembro_id = $miembro_id");
while ($r = $res->fetch_assoc()) $actuales_reg[] = $r['clase_regular_id'];
$agregar_reg = array_diff($reg, $actuales_reg);
$eliminar_reg = array_diff($actuales_reg, $reg);
foreach ($agregar_reg as $rid) {
    $conn->query("INSERT IGNORE INTO logros_clase_regular (miembro_id, clase_regular_id, anio) VALUES ($miembro_id, $rid, YEAR(CURDATE()))");
}
foreach ($eliminar_reg as $rid) {
    $conn->query("DELETE FROM logros_clase_regular WHERE miembro_id = $miembro_id AND clase_regular_id = $rid");
}

// Avanzadas
$actuales_av = [];
$res = $conn->query("SELECT clase_avanzada_id FROM logros_clase_avanzada WHERE miembro_id = $miembro_id");
while ($r = $res->fetch_assoc()) $actuales_av[] = $r['clase_avanzada_id'];
$agregar_av = array_diff($av, $actuales_av);
$eliminar_av = array_diff($actuales_av, $av);
foreach ($agregar_av as $aid) {
    $conn->query("INSERT IGNORE INTO logros_clase_avanzada (miembro_id, clase_avanzada_id, anio) VALUES ($miembro_id, $aid, YEAR(CURDATE()))");
}
foreach ($eliminar_av as $aid) {
    $conn->query("DELETE FROM logros_clase_avanzada WHERE miembro_id = $miembro_id AND clase_avanzada_id = $aid");
}

echo json_encode(['success' => true, 'message' => 'Clases actualizadas.']);