<?php
if (!isset($base_url)) {
    $base_url = "";
}
$pagina_actual = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GeoExpedition — Rutas y Expediciones de Montaña</title>
    <style>
        :root {
            --bg-canvas: #f4f6f2;
            --bg-surface: #ffffff;
            --bg-subtle: #e9efe6;
            --sidebar-bg: #132a1e;
            --sidebar-hover: #1f4230;
            --sidebar-active: #c2410c;
            --text-main: #1c241e;
            --text-muted: #57655b;
            --accent-forest: #14532d;
            --accent-terracotta: #c2410c;
            --border-line: #d5dfd2;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            background: var(--bg-canvas);
            color: var(--text-main);
            line-height: 1.5;
        }

        .layout-shell {
            display: flex;
            min-height: 100vh;
        }

        /* Barra lateral izquierda */
        .sidebar {
            width: 255px;
            flex-shrink: 0;
            background: var(--sidebar-bg);
            color: #ecfdf5;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 1.5rem 1.1rem;
        }

        .brand-box {
            border-bottom: 1px solid rgba(255, 255, 255, 0.12);
            padding-bottom: 1.1rem;
            margin-bottom: 1.2rem;
        }

        .brand-tag {
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #fdba74;
            font-weight: 700;
        }

        .brand-title {
            margin: 0.25rem 0 0;
            font-size: 1.35rem;
            font-weight: 800;
            color: #ffffff;
        }

        .nav-vertical {
            display: flex;
            flex-direction: column;
            gap: 0.4rem;
        }

        .nav-vertical a {
            text-decoration: none;
            color: #d1fae5;
            padding: 0.65rem 0.85rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.94rem;
            transition: background 0.15s ease;
        }

        .nav-vertical a:hover {
            background: var(--sidebar-hover);
        }

        .nav-vertical a.activo {
            background: var(--sidebar-active);
            color: #ffffff;
        }

        .sidebar-note {
            margin-top: 2rem;
            padding: 0.85rem;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.06);
            font-size: 0.8rem;
            color: #bbf7d0;
        }

        /* Área principal a la derecha */
        .workspace {
            flex: 1;
            padding: 2rem 2.2rem;
            max-width: 1320px;
        }

        .panel-box {
            background: var(--bg-surface);
            border: 1px solid var(--border-line);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.4rem;
        }

        .metrics-strip {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 1rem;
            margin-bottom: 1.4rem;
        }

        .metric-card {
            background: var(--bg-surface);
            border: 1px solid var(--border-line);
            border-left: 4px solid var(--accent-forest);
            border-radius: 10px;
            padding: 1rem 1.15rem;
        }

        .metric-card.destacado {
            border-left-color: var(--accent-terracotta);
        }

        .metric-label {
            font-size: 0.8rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .metric-value {
            font-size: 1.55rem;
            font-weight: 800;
            margin-top: 0.2rem;
            color: var(--text-main);
        }

        /* Lista horizontal de rutas */
        .route-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1.2rem;
            padding: 1rem 1.15rem;
            border: 1px solid var(--border-line);
            border-radius: 10px;
            background: #fcfdfb;
            margin-bottom: 0.8rem;
            flex-wrap: wrap;
        }

        .progress-track {
            width: 180px;
            height: 8px;
            background: var(--bg-subtle);
            border-radius: 999px;
            overflow: hidden;
            margin-top: 0.35rem;
        }

        .progress-fill {
            height: 100%;
            background: var(--accent-forest);
        }

        label {
            display: block;
            margin-top: 0.75rem;
            margin-bottom: 0.3rem;
            font-weight: 600;
            font-size: 0.9rem;
        }

        input, select, textarea {
            width: 100%;
            padding: 0.58rem 0.72rem;
            border-radius: 7px;
            border: 1px solid #b8c7b6;
            background: #ffffff;
            color: var(--text-main);
            font-size: 0.95rem;
        }

        .btn {
            display: inline-block;
            padding: 0.55rem 0.95rem;
            border-radius: 7px;
            text-decoration: none;
            border: none;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.9rem;
            background: var(--accent-forest);
            color: #ffffff;
        }

        .btn-terracota {
            background: var(--accent-terracotta);
        }

        .btn-neutro {
            background: #4b5563;
        }

        .btn-alerta {
            background: #b45309;
        }

        .btn-peligro {
            background: #b91c1c;
        }

        .tag {
            display: inline-block;
            padding: 0.2rem 0.55rem;
            border-radius: 6px;
            font-size: 0.78rem;
            font-weight: 700;
            background: var(--bg-subtle);
            color: var(--accent-forest);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
            font-size: 0.9rem;
        }

        th, td {
            padding: 0.65rem 0.7rem;
            border-bottom: 1px solid var(--border-line);
            text-align: left;
        }

        th {
            background: var(--bg-subtle);
            color: var(--text-main);
        }

        @media (max-width: 860px) {
            .layout-shell {
                flex-direction: column;
            }
            .sidebar {
                width: 100%;
            }
            .workspace {
                padding: 1.2rem;
            }
        }
    </style>
</head>
<body>
<div class="layout-shell">
    <aside class="sidebar">
        <div>
            <div class="brand-box">
                <div class="brand-tag">Montañismo &amp; Rutas</div>
                <h1 class="brand-title">GeoExpedition</h1>
            </div>
            <nav class="nav-vertical">
                <a href="<?php echo $base_url; ?>index.php" class="<?php echo ($pagina_actual === 'index.php') ? 'activo' : ''; ?>">Tablero de Cumbre</a>
                <a href="<?php echo $base_url; ?>rutas.php" class="<?php echo ($pagina_actual === 'rutas.php') ? 'activo' : ''; ?>">Explorador de Rutas</a>
                <a href="<?php echo $base_url; ?>inscripcion.php" class="<?php echo ($pagina_actual === 'inscripcion.php') ? 'activo' : ''; ?>">Inscripción Grupal</a>
                <a href="<?php echo $base_url; ?>gestion/panel.php" class="<?php echo ($pagina_actual === 'panel.php') ? 'activo' : ''; ?>">Gestión de Rutas</a>
            </nav>
        </div>

        <div class="sidebar-note">
            <strong>Base de operación:</strong><br>
            Control de altitudes, cupos disponibles y registro de grupos.
        </div>
    </aside>

    <main class="workspace">