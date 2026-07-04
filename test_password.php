<?php
$password_ingresada = 'tnsnjsBetelgeuse2017';
$hash_en_bd = '$2y$10$jUPtNVbOsoj4jsfpidev2.TvLe/tjBsnUbO1q5GemJyACzglwzOMa';

echo "Contraseña ingresada: " . $password_ingresada . "<br>";
echo "Hash en BD: " . $hash_en_bd . "<br><br>";

if (password_verify($password_ingresada, $hash_en_bd)) {
    echo "✅ ¡COINCIDEN! El hash es correcto.<br>";
} else {
    echo "❌ NO COINCIDEN. El hash está mal.<br>";
    
    // Generar un hash nuevo correcto
    $nuevo_hash = password_hash($password_ingresada, PASSWORD_DEFAULT);
    echo "Nuevo hash generado: " . $nuevo_hash . "<br>";
    echo "<br>Usa este SQL:<br>";
    echo "UPDATE usuarios SET password_hash = '" . $nuevo_hash . "' WHERE email = 'admin@club.org';";
}
?>