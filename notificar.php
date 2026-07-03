<?php
require_once 'includes/config.php';
require_once 'includes/PHPMailer/src/Exception.php';
require_once 'includes/PHPMailer/src/PHPMailer.php';
require_once 'includes/PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// --- CONFIGURACIÓN: cambia esto ---
$gmail_user = 'clubbetelgeuse2017@gmail.com';
$gmail_pass = 'sgvy jpaj blqg ircw'; // <-- PON LA CLAVE REAL AQUÍ
// ---------------------------------

$modo = $_GET['modo'] ?? 'diario';
$forzar = isset($_GET['forzar']);
$hoy = date('Y-m-d');

if (!in_array($modo, ['diario', 'semanal', 'mensual'])) {
    die("Modo no válido.");
}

// Control de duplicados
$check = $conn->query("SELECT COUNT(*) as total FROM notificacion_envios WHERE fecha_envio = '$hoy' AND modo = '$modo'");
if ($check->fetch_assoc()['total'] > 0 && !$forzar) {
    die("Notificaciones de modo '$modo' ya enviadas hoy.");
}
if ($forzar) {
    $conn->query("DELETE FROM notificacion_envios WHERE fecha_envio = '$hoy' AND modo = '$modo'");
}

// Rango de fechas y asunto
switch ($modo) {
    case 'diario':
        $inicio = $hoy; $fin = $hoy;
        $asunto = '📅 Notificaciones del día ' . date('d/m/Y');
        break;
    case 'semanal':
        $inicio = date('Y-m-d', strtotime('next monday'));
        $fin = date('Y-m-d', strtotime('next sunday'));
        $asunto = '📅 Resumen Semanal del ' . date('d/m', strtotime($inicio)) . ' al ' . date('d/m', strtotime($fin));
        break;
    case 'mensual':
        $inicio = date('Y-m-01', strtotime('first day of next month'));
        $fin = date('Y-m-t', strtotime('first day of next month'));
        $nombre_mes = date('F', strtotime($inicio));
        $asunto = '📅 Actividades de ' . $nombre_mes . ' ' . date('Y', strtotime($inicio));
        break;
}

// Obtener eventos y cumpleaños
$cumpleanios = $conn->query("
    SELECT nombre, apellido, DATE_FORMAT(fecha_nacimiento, '%d/%m') AS fecha,
           TIMESTAMPDIFF(YEAR, fecha_nacimiento, CURDATE()) - (DATE_FORMAT(CURDATE(), '%m%d') < DATE_FORMAT(fecha_nacimiento, '%m%d')) AS edad
    FROM usuarios
    WHERE DATE_FORMAT(fecha_nacimiento, '%m-%d') BETWEEN 
          DATE_FORMAT('$inicio', '%m-%d') AND DATE_FORMAT('$fin', '%m-%d')
    ORDER BY DATE_FORMAT(fecha_nacimiento, '%m-%d')
");

$eventos = $conn->query("
    SELECT titulo, descripcion, fecha, hora
    FROM eventos_calendario
    WHERE fecha BETWEEN '$inicio' AND '$fin'
    ORDER BY fecha, hora
");

$hay_noticias = ($cumpleanios->num_rows > 0 || $eventos->num_rows > 0);
if ($modo == 'diario' && !$hay_noticias) {
    die("No hay eventos ni cumpleaños hoy.");
}

// Construir mensaje HTML
$mensaje = "<html><head><meta charset='UTF-8'><style>
    body{font-family:Arial;color:#333}
    .header{background:#0d1b3e;color:white;padding:20px;text-align:center;border-radius:10px}
    .section{margin:20px 0;padding:15px;background:#f8f9fa;border-radius:10px}
    .section h3{color:#0d1b3e}
    .item{padding:8px 0;border-bottom:1px solid #eee}
    .footer{text-align:center;color:#999;font-size:12px;margin-top:20px}
</style></head><body>
<div class='header'><h2>⭐ Club Betelgeuse</h2><p>$asunto</p></div>";

if ($cumpleanios->num_rows > 0) {
    $mensaje .= "<div class='section'><h3>🎂 Cumpleaños</h3>";
    while ($c = $cumpleanios->fetch_assoc()) {
        $mensaje .= "<div class='item'><strong>{$c['nombre']} {$c['apellido']}</strong> - {$c['fecha']} (" . ($c['edad']+1) . " años)</div>";
    }
    $mensaje .= "</div>";
}

if ($eventos->num_rows > 0) {
    $mensaje .= "<div class='section'><h3>📅 Eventos</h3>";
    while ($e = $eventos->fetch_assoc()) {
        $f = date('d/m', strtotime($e['fecha']));
        $h = $e['hora'] ? substr($e['hora'], 0, 5) : '';
        $mensaje .= "<div class='item'><strong>$f</strong> - {$e['titulo']} $h";
        if ($e['descripcion']) $mensaje .= "<br><small>{$e['descripcion']}</small>";
        $mensaje .= "</div>";
    }
    $mensaje .= "</div>";
}

if (!$hay_noticias) {
    $mensaje .= "<div class='section'><h3>😊 Sin actividades programadas</h3><p>No hay eventos ni cumpleaños en este período.</p></div>";
}

$mensaje .= "<div class='footer'>Club Betelgeuse © " . date('Y') . "</div></body></html>";

// Enviar correos
$destinatarios = $conn->query("SELECT id, email, nombre FROM notificacion_destinatarios WHERE activo = 1");
echo "Destinatarios encontrados: " . $destinatarios->num_rows . "<br>";
$enviados = 0; $errores = 0;

while ($d = $destinatarios->fetch_assoc()) {
    echo "Enviando a: " . $d['email'] . "... ";
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = $gmail_user;
        $mail->Password = $gmail_pass;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        $mail->CharSet = 'UTF-8';
        $mail->setFrom($gmail_user, 'Club Betelgeuse');
        $mail->addAddress($d['email'], $d['nombre']);
        $mail->isHTML(true);
        $mail->Subject = $asunto;
        $mail->Body = $mensaje;
        $mail->send();
        $conn->query("INSERT IGNORE INTO notificacion_envios (destinatario_id, fecha_envio, modo) VALUES ({$d['id']}, '$hoy', '$modo')");
        $enviados++;
        echo "✅<br>";
    } catch (Exception $e) {
        $errores++;
        echo "❌ (" . $mail->ErrorInfo . ")<br>";
    }
}

echo "<br>✅ Modo: $modo | Enviados: $enviados | Errores: $errores";
