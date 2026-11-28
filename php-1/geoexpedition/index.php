<?php
$base_url = "";
require_once 'base/conectar.php';
require_once 'plantillas/catalogos_base.php';

// Consulta de métricas generales de la tabla expediciones
$sql_stats = "SELECT
                COUNT(*) AS total_rutas,
                COALESCE(SUM(cupos_max), 0) AS total_cupos,
                COALESCE(MAX(altitud_msnm), 0) AS max_altitud
              FROM expediciones";
$res_stats = mysqli_query($conexion, $sql_stats);
$stats = mysqli_fetch_assoc($res_stats);

// Próximas rutas destacadas en formato de lista horizontal
$sql_destacadas = "SELECT * FROM expediciones ORDER BY altitud_msnm DESC LIMIT 3";
$res_destacadas = mysqli_query($conexion, $sql_destacadas);

include 'plantillas/apertura.php';
?>

<div class="panel-box" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
    <div>
        <span class="tag">Bitácora de Montaña</span>
        <h2 style="margin: 0.35rem 0 0.25rem;">Planificación de Expediciones y Cupos</h2>
        <p style="margin: 0; color: var(--text-muted);">Consulta altitudes, filtra rutas por dificultad o registra un grupo para la próxima salida.</p>
    </div>
    <div style="display: flex; gap: 0.6rem; flex-wrap: wrap;">
        <a href="inscripcion.php" class="btn btn-terracota">Inscribir Grupo</a>
        <a href="gestion/panel.php" class="btn">Administrar Rutas</a>
    </div>
</div>

<div class="metrics-strip">
    <div class="metric-card">
        <div class="metric-label">Rutas Registradas</div>
        <div class="metric-value"><?php echo (int)$stats['total_rutas']; ?></div>
    </div>
    <div class="metric-card destacado">
        <div class="metric-label">Altitud Máxima</div>
        <div class="metric-value"><?php echo number_format((int)$stats['max_altitud']); ?> msnm</div>
    </div>
    <div class="metric-card">
        <div class="metric-label">Cupos Totales Habilitados</div>
        <div class="metric-value"><?php echo (int)$stats['total_cupos']; ?></div>
    </div>
</div>

<div class="panel-box">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
        <h3 style="margin: 0;">Rutas de Mayor Altitud</h3>
        <a href="rutas.php" style="color: var(--accent-forest); font-weight: 600; text-decoration: none;">Ver todas las rutas &rarr;</a>
    </div>

    <?php if ($res_destacadas && mysqli_num_rows($res_destacadas) > 0): ?>
        <?php while ($ruta = mysqli_fetch_assoc($res_destacadas)): ?>
            <?php
            $cupos = (int)$ruta['cupos_max'];
            $porcentaje_barra = min(100, (int)round(($cupos / 25) * 100));
            ?>
            <div class="route-row">
                <div>
                    <span class="tag"><?php echo htmlspecialchars($ruta['codigo_ruta']); ?> · <?php echo htmlspecialchars($ruta['dificultad']); ?></span>
                    <h4 style="margin: 0.3rem 0 0.15rem;"><?php echo htmlspecialchars($ruta['titulo']); ?></h4>
                    <small style="color: var(--text-muted);">
                        Región: <?php echo htmlspecialchars($ruta['region']); ?> · Altitud: <?php echo number_format((int)$ruta['altitud_msnm']); ?> msnm
                    </small>
                </div>

                <div>
                    <small style="color: var(--text-muted);">Capacidad base: <strong><?php echo $cupos; ?> cupos</strong></small>
                    <div class="progress-track">
                        <div class="progress-fill" style="width: <?php echo $porcentaje_barra; ?>%;"></div>
                    </div>
                </div>

                <div style="text-align: right;">
                    <div style="font-size: 1.15rem; font-weight: 800; color: var(--accent-forest);">
                        $<?php echo number_format((float)$ruta['precio_persona'], 2); ?> <small style="font-weight: 400; color: var(--text-muted);">/ persona</small>
                    </div>
                    <a href="inscripcion.php?ruta_id=<?php echo (int)$ruta['id']; ?>" class="btn" style="margin-top: 0.4rem;">Reservar Cupos</a>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p style="color: var(--text-muted);">Aún no hay expediciones cargadas en la base de datos.</p>
    <?php endif; ?>
</div>

<?php include 'plantillas/cierre.php'; ?>