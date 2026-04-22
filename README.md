# Autenticación de Dos Factores (2FA) con TOTP y multiOTP

**Curso:** Seguridad de Redes  
**Fecha:** 22 de abril de 2026  
**Alumno:** oquispe

---

## Conceptos clave

### OTP — One-Time Password
Una **contraseña de un solo uso**: es válida únicamente una vez y durante un período corto de tiempo (30 segundos). Aunque un atacante la intercepte, ya no le sirve porque expira inmediatamente.

### TOTP — Time-based One-Time Password
Es el estándar más extendido de OTP (RFC 6238). Funciona así:

- El servidor y el teléfono comparten una **clave secreta** (intercambiada al escanear el QR).
- Ambos calculan independientemente el mismo código de 6 dígitos usando:
  - La clave secreta compartida
  - La hora actual (en intervalos de 30 segundos)
- Si coinciden → autenticación exitosa.

Es el mecanismo que usa **Google Authenticator**, Microsoft Authenticator, Authy, etc.

### 2FA — Autenticación de Dos Factores
Combina dos tipos de credenciales distintas:

| Factor | Tipo | Ejemplo |
|--------|------|---------|
| 1° | Algo que **sabes** | Usuario + contraseña |
| 2° | Algo que **tienes** | Teléfono con Google Authenticator |

Si un atacante roba la contraseña, **no puede entrar** sin el teléfono físico.

### multiOTP
Librería open source que implementa TOTP en un servidor local. Expone un ejecutable (`multiotp.exe`) y un endpoint HTTP para validar códigos OTP contra usuarios registrados.

---

## Objetivo

Implementar un sistema de login PHP con **autenticación de dos factores (2FA)** usando:

- Credenciales tradicionales (usuario + contraseña)
- Código TOTP generado por Google Authenticator
- Servidor multiOTP corriendo en XAMPP como validador

---

## Pasos realizados

### Paso 1 — Configurar multiOTP en XAMPP

Se descargó la carpeta `multiotp` provista por el docente y se colocó en:
```
C:\xampp\htdocs\multiotp\
```

Se accedió al panel de administración:
```
http://localhost/multiotp/
```

El panel muestra información del servidor:
```
multiOTP 5.10.2.2 — 2026-04-03
Apache/2.4.58 (Win64) OpenSSL/3.1.3 PHP/8.2.12
```

---

### Paso 2 — Crear el usuario en multiOTP

Desde el panel web de administración:
```
http://localhost/multiotp/windows/multiotp.server.php
```

Sección (`[-] Add a new user`):

| Campo | Valor |
|-------|-------|
| Username | `oquispe` |
| Token type | `TOTP` |
| Select a token | `software` |

Se hizo clic en **"Add this user"**. El usuario aparece en la lista inferior del panel.

---

### Paso 3 — Vincular Google Authenticator mediante QR

Al hacer clic en **"Print"** junto al usuario `oquispe`, multiOTP generó una hoja con:

- La clave secreta TOTP del usuario
- Un **código QR** que codifica esa clave

Se escaneó el QR con **Google Authenticator** en el teléfono. A partir de ese momento, la app genera códigos de 6 dígitos sincronizados con el servidor cada 30 segundos.

---

### Paso 4 — Verificar el OTP manualmente

Para confirmar que la integración funciona, se probó el endpoint de validación directamente en el navegador:

```
http://localhost/multiotp/windows/multiotp.php?user=oquispe&otp=016058
```

**Respuesta:** `0` → OTP correcto, autenticación exitosa.

Códigos de respuesta de multiOTP:

| Código | Significado |
|--------|-------------|
| `0` | OTP correcto — autenticación exitosa |
| `7` | Usuario no encontrado |
| `25` | OTP incorrecto o expirado |
| `26` | OTP ya fue usado anteriormente |

---

### Paso 5 — Crear el sistema de login PHP

Se crearon los siguientes archivos en `C:\xampp\htdocs\project_login\`:

| Archivo | Función |
|---------|---------|
| `index.php` | Formulario de login (usuario + contraseña + OTP) |
| `login.php` | Procesa credenciales y valida el OTP contra multiOTP |
| `dashboard.php` | Panel principal al que accede el usuario autenticado |
| `logout.php` | Destruye la sesión y redirige al login |

---

### Paso 6 — Integrar validación OTP en el login

En `login.php` se añadió la lógica de consulta a multiOTP:

```php
// Construir la URL del validador
$multiOtpUrl = sprintf(
    'http://localhost/multiotp/windows/multiotp.php?user=%s&otp=%s',
    urlencode($usuario),
    urlencode($otp)
);

// Llamar al servidor multiOTP
$respuesta = file_get_contents($multiOtpUrl);

// strip_tags() elimina el </br> que multiOTP añade a la respuesta
if (trim(strip_tags($respuesta)) !== '0') {
    header('Location: index.php?error=otp');
    exit;
}
```

**Problema encontrado:** multiOTP devolvía `</br>0` en lugar de solo `0` (código de debug del docente). Se resolvió con `strip_tags()` antes de comparar.

---

## Credenciales del sistema

| Usuario | Contraseña | OTP |
|---------|-----------|-----|
| `oquispe` | `oquispe123` | Código de 6 dígitos de Google Authenticator (cambia cada 30 seg) |
| `admin` | `admin123` | *(sin 2FA en este ejercicio)* |

---

## Resultado final

Sistema de login funcional con **autenticación de dos factores**:

1. El usuario ingresa su usuario, contraseña y código OTP del teléfono.
2. El servidor verifica la contraseña con `password_verify()` (hash bcrypt).
3. Si es correcta, consulta a multiOTP para validar el OTP.
4. Solo si **ambos factores** son válidos se crea la sesión y se accede al dashboard.

---

## Flujo completo del sistema

```mermaid
flowchart TD
    A([Usuario abre el navegador]) --> B[index.php\nFormulario de login]
    B --> C{POST:\nusuario + contraseña + OTP}

    C --> D[login.php]

    D --> E{¿Campos vacíos\no OTP inválido?}
    E -- Sí --> F[Redirige: ?error=campos]
    F --> B

    E -- No --> G{¿Contraseña\ncorrecta?\npassword_verify}
    G -- No --> H[Redirige: ?error=credenciales]
    H --> B

    G -- Sí --> I[Consulta HTTP GET\nmultiotp.php?user=oquispe&otp=XXXXXX]

    I --> J[multiotp.php\nshell_exec multiotp.exe]
    J --> K[(multiotp.exe\nVerifica TOTP\ncontra clave secreta)]

    K --> L{Respuesta\n= 0?}
    L -- No --> M[Redirige: ?error=otp]
    M --> B

    L -- Sí --> N[Sesión iniciada\n$_SESSION autenticado = true]
    N --> O([dashboard.php\nPanel principal])

    O --> P[logout.php\nsession_destroy]
    P --> B
```

---

## Estructura de archivos

```
C:\xampp\htdocs\
│
├── project_login\
│   ├── index.php       ← Formulario de login con campo OTP
│   ├── login.php       ← Lógica de autenticación 2FA
│   ├── dashboard.php   ← Panel post-login
│   ├── logout.php      ← Cierre de sesión
│   └── README.md       ← Este archivo
│
└── multiotp\
    └── windows\
        ├── multiotp.exe        ← Ejecutable TOTP
        └── multiotp.php        ← Endpoint HTTP validador
```

---

## Seguridad aplicada

| Medida | Dónde |
|--------|-------|
| Hash bcrypt con `password_hash` / `password_verify` | `login.php` |
| Regeneración de ID de sesión (`session_regenerate_id`) | `login.php` |
| Sanitización de salida con `htmlspecialchars` | `index.php`, `dashboard.php` |
| Codificación de parámetros URL con `urlencode` | `login.php` |
| Protección de rutas (redirección si no hay sesión) | `dashboard.php` |
| OTP de un solo uso con expiración de 30 segundos | TOTP / multiOTP |
