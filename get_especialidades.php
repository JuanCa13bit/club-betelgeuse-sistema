<?php
require_once 'includes/config.php';

$categoria_id = isset($_GET['categoria']) ? intval($_GET['categoria']) : 0;
$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$excluir = isset($_GET['excluir']) ? json_decode($_GET['excluir'], true) : [];
if (!is_array($excluir)) $excluir = [];

$sql = "SELECT e.id, e.nombre_especialidad, c.nombre_categoria 
        FROM especialidades e 
        JOIN categorias_especialidades c ON e.categoria_id = c.id 
        WHERE 1=1";

$params = [];
$types = '';

if ($categoria_id > 0) {
    $sql .= " AND e.categoria_id = ?";
    $params[] = $categoria_id;
    $types .= 'i';
}

if (!empty($q)) {
    $sql .= " AND e.nombre_especialidad LIKE ?";
    $params[] = "%$q%";
    $types .= 's';
}

if (!empty($excluir)) {
    $placeholders = implode(',', array_fill(0, count($excluir), '?'));
    $sql .= " AND e.id NOT IN ($placeholders)";
    foreach ($excluir as $id) {
        $params[] = intval($id);
        $types .= 'i';
    }
}

$sql .= " ORDER BY c.nombre_categoria, e.nombre_especialidad";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$especialidades = [];
while ($row = $result->fetch_assoc()) {
    $especialidades[] = $row;
}

header('Content-Type: application/json; charset=utf-8');
echo json_encode($especialidades);