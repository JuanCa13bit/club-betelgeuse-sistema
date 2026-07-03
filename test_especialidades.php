<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once 'includes/config.php';

$categoria_id = isset($_GET['categoria']) ? intval($_GET['categoria']) : 0;
echo "Categoria ID: $categoria_id<br>";

// Verificar si la tabla existe
$check = $conn->query("SHOW TABLES LIKE 'especialidades'");
if ($check->num_rows == 0) {
    die("La tabla 'especialidades' no existe.");
}

$sql = "SELECT id, nombre_especialidad FROM especialidades WHERE categoria_id = $categoria_id ORDER BY nombre_especialidad";
echo "SQL: $sql<br>";

$result = $conn->query($sql);
if (!$result) {
    die("Error en consulta: " . $conn->error);
}

echo "Filas encontradas: " . $result->num_rows . "<br>";
while ($row = $result->fetch_assoc()) {
    echo htmlspecialchars($row['nombre_especialidad']) . "<br>";
}