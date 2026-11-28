<?php
$base_url = "";
require_once 'base/conectar.php';
require_once 'plantillas/catalogos_base.php';

// Obtener todas las rutas para el selector
$sql_rutas = "SELECT id, codigo_ruta, titulo, region, dificultad, altitud_msnm, precio_persona, cupos_max, estado_salida
              FROM expediciones
              ORDER BY titulo ASC";
$res_rutas = mysqli_query($conexion, $sql_rutas);

$expediciones_disponibles = [];
while ($fila_ruta = mysqli_fetch_assoc($res_rutas)) {
    $expediciones_disponibles[(int)$fila_ruta['id']] = $fila_ruta;
}

// Preseleccionar ruta si viene por $_GET o desde $_POST
$ruta_seleccionada_id = isset($_GET['ruta_id']) ? (int)$_GET['ruta_id'] : 0;
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $ruta_seleccionada_id = isset($_POST['ruta_id']) ? (int)$_POST['ruta_id'] : 0;
}

$errores = [];
$resumen_inscripcion = null;
$correo_enviado = false;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nombre_lider = trim($_POST['nombre_lider'] ?? '');
    $correo_lider = trim($_POST['correo_lider'] ?? '');
    $participantes = isset($_POST['participantes']) ? (int)$_POST['participantes'] : 0;
    $incluir_equipo = isset($_POST['incluir_equipo']) ? true : false;
    $observaciones = trim($_POST['observaciones'] ?? '');

    $ruta_elegida = $expediciones_disponibles[$ruta_seleccionada_id] ?? null;

    if ($nombre_lider === '') {
        $errores[] = "Debes indicar el nombre del responsable o líder del grupo.";
    }

    if ($correo_lider === '' || !filter_var($correo_lider, FILTER_VALIDATE_EMAIL)) {
        $errores[] = "Ingresa un correo electrónico válido para confirmar la inscripción.";
    }

    if (!$ruta_elegida) {
        $errores[] = "Selecciona una ruta válida de la lista.";
    }

    if ($participantes <= 0) {
        $errores[] = "La cantidad de excursionistas debe ser al menos 1.";
    } elseif ($ruta_elegida && $participantes > (int)$ruta_elegida['cupos_max']) {
        $errores[] = "El grupo supera la capacidad base de la ruta (" . (int)$ruta_elegida['cupos_max'] . " cupos).";
    }

    if ($ruta_elegida && $ruta_elegida['estado_salida'] === 'Cerrada') {
        $errores[] = "Esta expedición se encuentra cerrada para nuevas inscripciones.";
    }

    if (empty($errores) && $ruta_elegida) {
        $tarifa_base = (float)$ruta_elegida['precio_persona'];
        $subtotal_personas = $tarifa_base * $participantes;

        // Recargo opcional por alquiler de equipo de montaña
        $tarifa_equipo_persona = (float)$reglas_expedicion['recargo_equipo_persona'];
        $costo_equipo = $incluir_equipo ? ($tarifa_equipo_persona * $participantes) : 0.00;

        // Descuento automático para grupos iguales o mayores al mínimo configurado
        $min_grupo = (int)$reglas_expedicion['minimo_grupo_descuento'];
        $porc_descuento = (int)$reglas_expedicion['porcentaje_descuento_grupo'];

        if ($participantes >= $min_grupo) {
            $monto_descuento = $subtotal_personas * ($porc_descuento / 100);
        } else {
            $monto_descuento = 0.00;
        }

        $total_estimado = ($subtotal_personas + $costo_equipo) - $monto_descuento;

        $resumen_inscripcion = [
            "codigo_ruta"        => $ruta_elegida['codigo_ruta'],
            "titulo_ruta"        => $ruta_elegida['titulo'],
            "region"             => $ruta_elegida['region'],
            "altitud_msnm"       => (int)$ruta_elegida['altitud_msnm'],
            "nombre_lider"       => $nombre_lider,
            "correo_lider"       => $correo_lider,
            "participantes"      => $participantes,
            "incluir_equipo"     => $incluir_equipo,
            "subtotal_personas"  => $subtotal_personas,
            "costo_equipo"       => $costo_equipo,
            "monto_descuento"    => $monto_descuento,
            "total_estimado"     => $total_estimado,
            "observaciones"      => $observaciones
        ];

        // Preparar y enviar ficha al buzón de correo de coordinación
        $destino_correo = $reglas_expedicion['correo_coordinacion'];
        $asunto = "Nueva Inscripción GeoExpedition: " . $ruta_elegida['codigo_ruta'] . " - " . $nombre_lider;

        $cuerpo_mensaje = "SOLICITUD DE INSCRIPCIÓN - GEOEXPEDITION\n";
        $cuerpo_mensaje .= "------------------------------------------\n";
        $cuerpo_mensaje .= "Ruta: " . $ruta_elegida['codigo_ruta'] . " | " . $ruta_elegida['titulo'] . "\n";
        $cuerpo_mensaje .= "Región y Altitud: " . $ruta_elegida['region'] . " (" . (int)$ruta_elegida['altitud_msnm'] . " msnm)\n";
        $cuerpo_mensaje .= "Responsable del grupo: " . $nombre_lider . " <" . $correo_lider . ">\n";
        $cuerpo_mensaje .= "Cantidad de excursionistas: " . $participantes . "\n";
        $cuerpo_mensaje .= "Alquiler de equipo de montaña: " . ($incluir_equipo ? "Sí" : "No") . "\n";
        $cuerpo_mensaje .= "Subtotal personas: $" . number_format($subtotal_personas, 2) . "\n";
        $cuerpo_mensaje .= "Costo equipo: $" . number_format($costo_equipo, 2) . "\n";
        $cuerpo_mensaje .= "Descuento grupal: -$" . number_format($monto_descuento, 2) . "\n";
        $cuerpo_mensaje .= "TOTAL ESTIMADO: $" . number_format($total_estimado, 2) . "\n";
        $cuerpo_mensaje .= "Observaciones: " . ($observaciones !== '' ? $observaciones : "Ninguna") . "\n";

        $cabeceras = "From: noreply@geoexpedition.local\r\n" .
                     "Reply-To: " . $correo_lider . "\r\n" .
                     "Content-Type: text/plain; charset=UTF-8";

        $correo_enviado = @mail($destino_correo, $asunto, $cuerpo_mensaje, $cabeceras);
    }
}

include 'plantillas/apertura.php';
?>

<div class="panel-box">
    <h2 style="margin-top: 0;">Inscripción Grupal y Cálculo de Expedición</h2>
    <p style="color: var(--text-muted); margin-bottom: 0;">
        Completa los datos del grupo para calcular el costo total (incluyendo descuento desde <?php echo (int)$reglas_expedicion['minimo_grupo_descuento']; ?> excursionistas y equipo opcional) y enviar la ficha al buzón de coordinación.
    </p>
</div>

<?php if (!empty($errores)): ?>
    <div class="panel-box" style="border-color: #fca5a5; background: #fef2f2; color: #991b1b;">
        <strong>Revisa los siguientes puntos:</strong>
        <ul style="margin: 0.4rem 0 0; padding-left: 1.2rem;">
            <?php foreach ($errores as $err): ?>
                <li><?php echo htmlspecialchars($err); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if ($resumen_inscripcion): ?>
    <div class="panel-box" style="border-color: #86efac; background: #f0fdf4;">
        <h3 style="margin-top: 0; color: #14532d;">Ficha de Inscripción Generada</h3>
        <p style="margin-top: 0;">
            <strong>Ruta:</strong> <?php echo htmlspecialchars($resumen_inscripcion['codigo_ruta']); ?> — <?php echo htmlspecialchars($resumen_inscripcion['titulo_ruta']); ?><br>
            <strong>Líder del grupo:</strong> <?php echo htmlspecialchars($resumen_inscripcion['nombre_lider']); ?> (<?php echo htmlspecialchars($resumen_inscripcion['correo_lider']); ?>)<br>
            <strong>Excursionistas:</strong> <?php echo (int)$resumen_inscripcion['participantes']; ?> ·
            <strong>Equipo de montaña:</strong> <?php echo $resumen_inscripcion['incluir_equipo'] ? 'Incluido' : 'No solicitado'; ?>
        </p>

        <hr style="border: none; border-top: 1px solid #bbf7d0; margin: 0.8rem 0;">

        <p style="margin: 0.25rem 0;">Subtotal por personas: <strong>$<?php echo number_format($resumen_inscripcion['subtotal_personas'], 2); ?></strong></p>
        <p style="margin: 0.25rem 0;">Alquiler de equipo: <strong>$<?php echo number_format($resumen_inscripcion['costo_equipo'], 2); ?></strong></p>
        <p style="margin: 0.25rem 0;">Descuento grupal: <strong>-$<?php echo number_format($resumen_inscripcion['monto_descuento'], 2); ?></strong></p>
        <p style="margin: 0.5rem 0 0; font-size: 1.15rem; color: #14532d;">
            <strong>Total estimado: $<?php echo number_format($resumen_inscripcion['total_estimado'], 2); ?></strong>
        </p>

        <p style="margin-top: 0.9rem; font-size: 0.9rem;">
            <?php if ($correo_enviado): ?>
                <span style="color: #15803d; font-weight: 700;">Correo enviado al buzón <?php echo htmlspecialchars($reglas_expedicion['correo_coordinacion']); ?>.</span>
            <?php else: ?>
                <span style="color: #b45309; font-weight: 700;">Resumen procesado en PHP.</span> Si estás en entorno local sin servidor SMTP activo (como Mailpit/Sendmail), verifica la configuración de <code>mail()</code> en <code>php.ini</code>.
            <?php endif; ?>
        </p>
    </div>
<?php endif; ?>

<div class="panel-box">
    <form method="POST" action="inscripcion.php">
        <label for="ruta_id">Expedición / Ruta</label>
        <select name="ruta_id" id="ruta_id" required>
            <option value="">-- Selecciona una expedición --</option>
            <?php foreach ($expediciones_disponibles as $exp): ?>
                <?php $es_sel = ($ruta_seleccionada_id === (int)$exp['id']) ? 'selected' : ''; ?>
                <option value="<?php echo (int)$exp['id']; ?>" <?php echo $es_sel; ?>>
                    <?php echo htmlspecialchars($exp['codigo_ruta'] . " - " . $exp['titulo'] . " ($" . number_format((float)$exp['precio_persona'], 2) . "/pers · " . (int)$exp['cupos_max'] . " cupos · " . $exp['estado_salida'] . ")"); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="nombre_lider">Nombre del responsable o líder del grupo</label>
        <input type="text" name="nombre_lider" id="nombre_lider" value="<?php echo htmlspecialchars($_POST['nombre_lider'] ?? ''); ?>" required>

        <label for="correo_lider">Correo electrónico de contacto</label>
        <input type="email" name="correo_lider" id="correo_lider" value="<?php echo htmlspecialchars($_POST['correo_lider'] ?? ''); ?>" required>

        <label for="participantes">Cantidad de excursionistas</label>
        <input type="number" name="participantes" id="participantes" min="1" value="<?php echo isset($_POST['participantes']) ? (int)$_POST['participantes'] : 1; ?>" required>

        <div style="margin-top: 0.85rem; display: flex; align-items: center; gap: 0.5rem;">
            <input type="checkbox" name="incluir_equipo" id="incluir_equipo" value="1" <?php echo isset($_POST['incluir_equipo']) ? 'checked' : ''; ?> style="width: auto;">
            <label for="incluir_equipo" style="margin: 0; font-weight: 500;">
                Incluir kit de equipo de montaña (+$<?php echo number_format((float)$reglas_expedicion['recargo_equipo_persona'], 2); ?> por persona)
            </label>
        </div>

        <label for="observaciones">Observaciones médicas, condición física o punto de encuentro</label>
        <textarea name="observaciones" id="observaciones" rows="3"><?php echo htmlspecialchars($_POST['observaciones'] ?? ''); ?></textarea>

        <div style="margin-top: 1.1rem; display: flex; gap: 0.6rem;">
            <button type="submit" class="btn btn-terracota">Calcular y Enviar Ficha</button>
            <a href="rutas.php" class="btn btn-neutro">Volver a Rutas</a>
        </div>
    </form>
</div>

<?php include 'plantillas/cierre.php'; ?>