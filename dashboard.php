<?php
session_start();

if (empty($_SESSION['autenticado'])) {
    header('Location: index.php');
    exit;
}

$nombre = htmlspecialchars($_SESSION['nombre'], ENT_QUOTES, 'UTF-8');
$rol    = htmlspecialchars($_SESSION['rol'],    ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f3f4f6;
            min-height: 100vh;
        }

        header {
            background: linear-gradient(135deg, #10b981, #059669);
            color: #fff;
            padding: 16px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }

        header h1 { font-size: 1.3rem; }

        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 0.9rem;
        }

        .badge {
            background: rgba(255,255,255,0.25);
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.78rem;
            text-transform: capitalize;
        }

        .btn-logout {
            background: rgba(255,255,255,0.2);
            color: #fff;
            border: 1px solid rgba(255,255,255,0.4);
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.875rem;
            text-decoration: none;
            transition: background 0.2s;
        }

        .btn-logout:hover { background: rgba(255,255,255,0.35); }

        main {
            max-width: 900px;
            margin: 48px auto;
            padding: 0 16px;
        }

        .welcome-card {
            background: #fff;
            border-radius: 12px;
            padding: 36px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            text-align: center;
        }

        .welcome-card h2 {
            font-size: 1.8rem;
            color: #333;
            margin-bottom: 10px;
        }

        .welcome-card p {
            color: #777;
            font-size: 1rem;
        }
    </style>
</head>
<body>

<header>
    <h1>Mi Aplicación</h1>
    <div class="user-info">
        <span>Hola, <strong><?= $nombre ?></strong></span>
        <span class="badge"><?= $rol ?></span>
        <a href="logout.php" class="btn-logout">Cerrar sesión</a>
    </div>
</header>

<main>
    <div class="welcome-card">
        <h2>¡Bienvenido, <?= $nombre ?>!</h2>
        <p>Has iniciado sesión correctamente. Este es tu panel de control.</p>
    </div>
</main>

</body>
</html>
