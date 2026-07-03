<?php
require_once 'includes/config.php';

// Parámetros
$categoria_id = isset($_GET['categoria']) ? intval($_GET['categoria']) : 0;
$excluir_ids = [];

// Decodificar lista de exclusiones (opcional)
if (isset($_GET['excluir'])) {
    $excluir = json_decode($_GET['excluir'], true);
    if (is_array($excluir)) {
        // Asegurar que todos sean enteros
        foreach ($excluir as $id) {
            $id = intval($id);
            if ($id > 0) $excluir_ids[] = $id;
        }
    }
}

// Construir consulta
$sql = "SELECT id, nombre_especialidad FROM especialidades WHERE categoria_id = ?";
if (!empty($excluir_ids)) {
    $placeholders = implode(',', array_fill(0, count($excluir_ids), '?'));
    $sql .= " AND id NOT IN ($placeholders)";
}
$sql .= " ORDER BY nombre_especialidad";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Error en la consulta']);
    exit;
}

// Vincular parámetros
if (!empty($excluir_ids)) {
    $types = str_repeat('i', count($excluir_ids) + 1);
    $params = array_merge([$categoria_id], $excluir_ids);
    // bind_param con spread operator
    $stmt->bind_param($types, ...$params);
} else {
    $stmt->bind_param("i", $categoria_id);
}

$stmt->execute();
$result = $stmt->get_result();

$especialidades = [];
while ($row = $result->fetch_assoc()) {
    $especialidades[] = $row;
}

header('Content-Type: application/json; charset=utf-8');
echo json_encode($especialidades);