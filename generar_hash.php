<?php
$nueva_contraseña = 'Betelgeuse2026!'; // Cambia esto por la contraseña que quieras
echo password_hash($nueva_contraseña, PASSWORD_BCRYPT);
?>