<?php
session_start();

// Regenerar ID de sesión en cada inicio para prevenir ataques de fijación de sesión
session_regenerate_id(true);

// Solo permitir solicitudes POST; cualquier otro método redirige al login
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// -----------------------------------------------------------------------
// PASO 1: Recoger y limpiar los datos enviados por el formulario
// -----------------------------------------------------------------------
$usuario  = trim($_POST['usuario']  ?? '');
$password = trim($_POST['password'] ?? '');
$otp      = trim($_POST['otp']      ?? ''); // Código de 6 dígitos de Google Authenticator

// Validar que ningún campo venga vacío
if ($usuario === '' || $password === '' || $otp === '') {
    header('Location: index.php?error=campos');
    exit;
}

// Validar que el OTP solo contenga dígitos y tenga exactamente 6 caracteres
if (!ctype_digit($otp) || strlen($otp) !== 6) {
    header('Location: index.php?error=otp');
    exit;
}

// -----------------------------------------------------------------------
// PASO 2: Tabla de usuarios del sistema
// Las contraseñas se guardan como hash bcrypt (nunca en texto plano).
// Para generar un hash: password_hash('mi_clave', PASSWORD_BCRYPT)
// -----------------------------------------------------------------------
$usuarios = [
    // Usuario del ejercicio de clase — vinculado a Google Authenticator
    'oquispe' => [
        'hash'   => password_hash('oquispe123', PASSWORD_BCRYPT),
        'nombre' => 'O. Quispe',
        'rol'    => 'usuario',
    ],
    // Usuario administrador de ejemplo
    'admin' => [
        'hash'   => password_hash('admin123', PASSWORD_BCRYPT),
        'nombre' => 'Administrador',
        'rol'    => 'admin',
    ],
];

// -----------------------------------------------------------------------
// PASO 3: Verificar que el usuario exista y la contraseña sea correcta
// password_verify() compara el texto plano contra el hash almacenado
// -----------------------------------------------------------------------
if (!isset($usuarios[$usuario]) || !password_verify($password, $usuarios[$usuario]['hash'])) {
    // Credenciales incorrectas — redirigir con mensaje de error
    header('Location: index.php?error=credenciales');
    exit;
}

// -----------------------------------------------------------------------
// PASO 4: Validar el código OTP contra el servidor multiOTP
//
// multiOTP expone un endpoint HTTP que recibe el usuario y el OTP.
// Devuelve "0" si el código es válido, o un número de error si no lo es.
// Códigos relevantes:
//   0  → OTP correcto
//   25 → OTP incorrecto o expirado
//   26 → OTP ya fue usado anteriormente
//   7  → Usuario no encontrado en multiOTP
// -----------------------------------------------------------------------
$multiOtpUrl = sprintf(
    'http://localhost/multiotp/windows/multiotp.php?user=%s&otp=%s',
    urlencode($usuario),  // Codificar el usuario para evitar inyección en la URL
    urlencode($otp)       // Codificar el OTP de igual forma
);

// Llamar al servidor multiOTP mediante HTTP GET
// file_get_contents actúa como cliente HTTP simple
$respuesta = file_get_contents($multiOtpUrl);

// strip_tags() elimina el </br> que multiOTP antepone a la respuesta,
// luego trim() quita espacios y saltos de línea sobrantes
if (trim(strip_tags($respuesta)) !== '0') {
    // El OTP no es válido (expirado, incorrecto o ya usado)
    header('Location: index.php?error=otp');
    exit;
}

// -----------------------------------------------------------------------
// PASO 5: Ambos factores son correctos — iniciar sesión
// Factor 1: contraseña ✓
// Factor 2: OTP de Google Authenticator ✓
// -----------------------------------------------------------------------
$_SESSION['autenticado'] = true;
$_SESSION['usuario']     = $usuario;
$_SESSION['nombre']      = $usuarios[$usuario]['nombre'];
$_SESSION['rol']         = $usuarios[$usuario]['rol'];

// Redirigir al panel principal
header('Location: dashboard.php');
exit;
