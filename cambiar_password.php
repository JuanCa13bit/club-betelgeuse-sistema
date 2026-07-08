<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
verificar_sesion(['admin','director','secretario','tesorero']);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

$usuario_id = $_SESSION['usuario_id'];
$actual = $_POST['password_actual'] ?? '';
$nueva = $_POST['password_nueva'] ?? '';
$confirmacion = $_POST['password_confirmacion'] ?? '';

if (empty($actual) || empty($nueva) || empty($confirmacion)) {
    echo json_encode(['success' => false, 'message' => 'Todos los campos son obligatorios']);
    exit;
}

if ($nueva !== $confirmacion) {
    echo json_encode(['success' => false, 'message' => 'La nueva contraseña y su confirmación no coinciden']);
    exit;
}

if (strlen($nueva) < 6) {
    echo json_encode(['success' => false, 'message' => 'La nueva contraseña debe tener al menos 6 caracteres']);
    exit;
}

// Verificar contraseña actual
$stmt = $conn->prepare("SELECT password_hash FROM usuarios WHERE id = ?");
$stmt->bind_param("i", $usuario_id);
$stmt->execute();
$hash = $stmt->get_result()->fetch_assoc()['password_hash'];

if (!password_verify($actual, $hash)) {
    echo json_encode(['success' => false, 'message' => 'La contraseña actual es incorrecta']);
    exit;
}

// Actualizar
$nuevo_hash = password_hash($nueva, PASSWORD_DEFAULT);
$stmt = $conn->prepare("UPDATE usuarios SET password_hash = ? WHERE id = ?");
$stmt->bind_param("si", $nuevo_hash, $usuario_id);
$stmt->execute();

echo json_encode(['success' => true, 'message' => 'Contraseña actualizada correctamente']);