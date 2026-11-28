<?php
$base_url = "";
require_once 'base/conectar.php';
require_once 'plantillas/catalogos_base.php';

// Captura de filtros por $_GET (dificultad y palabra clave en título o región)
$filtro_dificultad = isset($_GET['dificultad']) ? trim($_GET['dificultad']) : '';
$buscar_texto      = isset($_GET['q']) ? trim($_GET['q']) : '';

$condiciones = [];

if ($filtro_dificultad !== '' && in_array($filtro_dificultad, $niveles_dificultad)) {
    $dif_segura = mysqli_real_escape_string($conexion, $filtro_dificultad);
    $condiciones[] = "dificultad = '$dif_segura'";
}

if ($buscar_texto !== '') {
    $texto_seguro = mysqli_real_escape_string($conexion, $buscar_texto);
    $condiciones[] = "(titulo LIKE '%$texto_seguro%' OR region LIKE '%$texto_seguro%' OR codigo_ruta LIKE '%$texto_seguro%')";
}

$sql = "SELECT * FROM expediciones";
if (count($condiciones) > 0) {
    $sql .= " WHERE " . implode(" AND ", $condiciones);
}
$sql .= " ORDER BY id DESC";

$resultado = mysqli_query($conexion, $sql);

include 'plantillas/apertura.php';
?>

<div class="panel-box">
    <h2 style="margin-top: 0;">Explorador de Rutas de Montaña</h2>
    <p style="color: var(--text-muted); margin-bottom: 1rem;">
        Filtra las salidas disponibles por nivel de exigencia o busca por nombre, región o código.
    </p>

    <form method="GET" action="rutas.php" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 0.9rem; align-items: end;">
        <div>
            <label for="dificultad">Nivel de dificultad</label>
            <select name="dificultad" id="dificultad">
                <option value="">Todas las dificultades</option>
                <?php foreach ($niveles_dificultad as $nivel): ?>
                    <option value="<?php echo htmlspecialchars($nivel); ?>" <?php echo ($filtro_dificultad === $nivel) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($nivel); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label for="q">Palabra clave (título, región o código)</label>
            <input type="text" name="q" id="q" placeholder="Ej: Naiguatá o Andes" value="<?php echo htmlspecialchars($buscar_texto); ?>">
        </div>

        <div style="display: flex; gap: 0.5rem;">
            <button type="submit" class="btn">Filtrar</button>
            <a href="rutas.php" class="btn btn-neutro">Limpiar</a>
        </div>
    </form>
</div>

<div class="panel-box">
    <?php if ($resultado && mysqli_num_rows($resultado) > 0): ?>
        <?php while ($ruta = mysqli_fetch_assoc($resultado)): ?>
            <?php
            // Estructura switch para definir color y recomendación según dificultad
            switch ($ruta['dificultad']) {
                case 'Baja':
                    $color_dif = '#15803d';
                    $nota_dif  = 'Apta para principiantes con condición física base.';
                    break;
                case 'Media':
                    $color_dif = '#0369a1';
                    $nota_dif  = 'Requiere paso constante y calzado de trekking.';
                    break;
                case 'Alta':
                    $color_dif = '#b45309';
                    $nota_dif  = 'Exige buena resistencia aeróbica y aclimatación.';
                    break;
                case 'Extrema':
                    $color_dif = '#b91c1c';
                    $nota_dif  = 'Alta montaña / exposición: experiencia previa recomendada.';
                    break;
                default:
                    $color_dif = '#4b5563';
                    $nota_dif  = 'Consulta detalles con el guía.';
                    break;
            }

            $cupos = (int)$ruta['cupos_max'];
            $porcentaje_barra = min(100, (int)round(($cupos / 25) * 100));
            ?>
            <div class="route-row">
                <div style="max-width: 520px;">
                    <span class="tag" style="background: <?php echo $color_dif; ?>; color: #fff;">
                        <?php echo htmlspecialchars($ruta['dificultad']); ?>
                    </span>
                    <span class="tag"><?php echo htmlspecialchars($ruta['codigo_ruta']); ?></span>
                    <span class="tag"><?php echo htmlspecialchars($ruta['estado_salida']); ?></span>

                    <h3 style="margin: 0.4rem 0 0.2rem;"><?php echo htmlspecialchars($ruta['titulo']); ?></h3>
                    <div style="font-size: 0.9rem; color: var(--text-muted);">
                        <strong>Región:</strong> <?php echo htmlspecialchars($ruta['region']); ?> ·
                        <strong>Altitud:</strong> <?php echo number_format((int)$ruta['altitud_msnm']); ?> msnm
                    </div>
                    <small style="color: var(--text-muted);"><?php echo htmlspecialchars($nota_dif); ?></small>
                </div>

                <div>
                    <small style="color: var(--text-muted);">Cupos habilitados: <strong><?php echo $cupos; ?></strong></small>
                    <div class="progress-track">
                        <div class="progress-fill" style="width: <?php echo $porcentaje_barra; ?>%;"></div>
                    </div>
                </div>

                <div style="text-align: right;">
                    <div style="font-size: 1.2rem; font-weight: 800; color: var(--accent-forest);">
                        $<?php echo number_format((float)$ruta['precio_persona'], 2); ?>
                        <small style="font-weight: 400; color: var(--text-muted);">/ persona</small>
                    </div>
                    <?php if ($ruta['estado_salida'] !== 'Cerrada' && $cupos > 0): ?>
                        <a href="inscripcion.php?ruta_id=<?php echo (int)$ruta['id']; ?>" class="btn btn-terracota" style="margin-top: 0.45rem;">
                            Inscribir Grupo
                        </a>
                    <?php else: ?>
                        <span class="tag" style="margin-top: 0.45rem; background: #fee2e2; color: #991b1b;">Sin cupos / Cerrada</span>
                    <?php endif; ?>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p style="color: var(--text-muted); margin: 0;">No se encontraron rutas con los filtros seleccionados.</p>
    <?php endif; ?>
</div>

<?php include 'plantillas/cierre.php'; ?>