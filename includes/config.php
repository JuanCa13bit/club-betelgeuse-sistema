<?php
session_start();
$host = 'localhost';
$user = 'root';
$pass = 'mysql';
$db   = 'club_betelgeuse';
$conn = new mysqli($host, $user, $pass, $db);
$conn->set_charset("utf8mb4");
$pista_admin = 'Snow';

function badge_clase($nombre_clase) {
    $colores = [
        'Amigo' => '#3b82f6', 'Compañero' => '#ef4444',
        'Explorador' => '#10b981', 'Pionero' => '#6b7280',
        'Excursionista' => '#8b5cf6', 'Guía' => '#f59e0b',
    ];
    $color = $colores[$nombre_clase] ?? '#6b7280';
    return '<span class="badge fw-semibold" style="background-color:'.$color.';color:white;font-size:0.8rem;">'.htmlspecialchars($nombre_clase).'</span>';
}