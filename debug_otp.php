<?php
// ARCHIVO DE DIAGNÓSTICO TEMPORAL — eliminar después de pruebas

$usuario = 'oquispe';
$otp     = $_GET['otp'] ?? '029233'; // pasa el OTP por la URL: debug_otp.php?otp=123456

$url = sprintf(
    'http://localhost/multiotp/windows/multiotp.php?user=%s&otp=%s',
    urlencode($usuario),
    urlencode($otp)
);

echo "<h3>URL consultada:</h3><code>$url</code><hr>";

// Verificar si allow_url_fopen está habilitado
echo "<h3>allow_url_fopen:</h3>";
echo ini_get('allow_url_fopen') ? '<span style="color:green">Habilitado</span>' : '<span style="color:red">DESHABILITADO — ese es el problema</span>';
echo "<hr>";

// Intentar obtener la respuesta
$respuesta = @file_get_contents($url);

echo "<h3>Respuesta cruda de multiOTP:</h3>";
if ($respuesta === false) {
    echo '<span style="color:red">ERROR: file_get_contents falló. Puede ser allow_url_fopen deshabilitado o el servidor no responde.</span>';
} else {
    echo "<pre>" . htmlspecialchars(var_export($respuesta, true)) . "</pre>";
    echo "<strong>trim() aplicado:</strong> <code>" . htmlspecialchars(trim($respuesta)) . "</code><br>";
    echo "<strong>¿Es igual a '0'?</strong> " . (trim($respuesta) === '0' ? '<span style="color:green">SÍ</span>' : '<span style="color:red">NO</span>');
}
