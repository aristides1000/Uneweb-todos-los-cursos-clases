<?php
$base_url = "../";
require_once '../base/conectar.php';
require_once '../plantillas/catalogos_base.php';

$mensaje_exito = "";
$mensaje_error = "";

// Detectar si se solicita editar una expedición vía $_GET
$editar_id = isset($_GET['editar_id']) ? (int)$_GET['editar_id'] : 0;
$ruta_edicion = null;

if ($editar_id > 0) {
    $sql_edit = "SELECT * FROM expediciones WHERE id = $editar_id";
    $res_edit = mysqli_query($conexion, $sql_edit);
    $ruta_edicion = mysqli_fetch_assoc($res_edit);
}

// Procesar creación (INSERT) o actualización (UPDATE) vía $_POST
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id_form        = isset($_POST['id_registro']) ? (int)$_POST['id_registro'] : 0;
    $codigo_ruta    = strtoupper(trim($_POST['codigo_ruta'] ?? ''));
    $titulo         = trim($_POST['titulo'] ?? '');
    $region         = trim($_POST['region'] ?? '');
    $dificultad     = trim($_POST['dificultad'] ?? '');
    $altitud_msnm   = isset($_POST['altitud_msnm']) ? (int)$_POST['altitud_msnm'] : -1;
    $precio_persona = isset($_POST['precio_persona']) ? (float)$_POST['precio_persona'] : -1;
    $cupos_max      = isset($_POST['cupos_max']) ? (int)$_POST['cupos_max'] : 0;
    $estado_salida  = trim($_POST['estado_salida'] ?? 'Abierta');

    if (
        $codigo_ruta === '' ||
        $titulo === '' ||
        !in_array($region, $regiones_ruta) ||
        !in_array($dificultad, $niveles_dificultad) ||
        !in_array($estado_salida, $estados_salida) ||
        $altitud_msnm < 0 ||
        $precio_persona < 0 ||
        $cupos_max <= 0
    ) {
        $mensaje_error = "Revisa los campos: código, título, región, dificultad, estado, altitud (>= 0), precio (>= 0) y cupos (> 0) son obligatorios.";
    } else {
        $codigo_sql = mysqli_real_escape_string($conexion, $codigo_ruta);
        $titulo_sql = mysqli_real_escape_string($conexion, $titulo);
        $region_sql = mysqli_real_escape_string($conexion, $region);
        $dif_sql    = mysqli_real_escape_string($conexion, $dificultad);
        $estado_sql = mysqli_real_escape_string($conexion, $estado_salida);

        // Verificar si ya existe el código de ruta (en otro registro si estamos editando)
        $sql_duplicado = "SELECT id FROM expediciones WHERE codigo_ruta = '$codigo_sql'";
        if ($id_form > 0) {
            $sql_duplicado .= " AND id != $id_form";
        }
        $res_duplicado = mysqli_query($conexion, $sql_duplicado);

        if ($res_duplicado && mysqli_num_rows($res_duplicado) > 0) {
            $mensaje_error = "Ya existe una expedición registrada con el código \"$codigo_ruta\". Usa otro código único.";
        } else {
            try {
                if ($id_form > 0) {
                    $sql_guardar = "UPDATE expediciones
                                    SET codigo_ruta = '$codigo_sql',
                                        titulo = '$titulo_sql',
                                        region = '$region_sql',
                                        dificultad = '$dif_sql',
                                        altitud_msnm = $altitud_msnm,
                                        precio_persona = $precio_persona,
                                        cupos_max = $cupos_max,
                                        estado_salida = '$estado_sql'
                                    WHERE id = $id_form";

                    mysqli_query($conexion, $sql_guardar);
                    $mensaje_exito = "Expedición actualizada correctamente.";
                    $editar_id = 0;
                    $ruta_edicion = null;
                } else {
                    $sql_guardar = "INSERT INTO expediciones
                                    (codigo_ruta, titulo, region, dificultad, altitud_msnm, precio_persona, cupos_max, estado_salida)
                                    VALUES
                                    ('$codigo_sql', '$titulo_sql', '$region_sql', '$dif_sql', $altitud_msnm, $precio_persona, $cupos_max, '$estado_sql')";

                    mysqli_query($conexion, $sql_guardar);
                    $mensaje_exito = "Nueva expedición registrada en el catálogo.";
                }
            } catch (mysqli_sql_exception $e) {
                if ($e->getCode() === 1062) {
                    $mensaje_error = "El código de ruta \"$codigo_ruta\" ya está en uso en la base de datos.";
                } else {
                    $mensaje_error = "Error en la base de datos: " . $e->getMessage();
                }
            }
        }
    }

    // Si hubo error y estábamos editando, conservar los datos ingresados en el formulario
    if ($mensaje_error !== '' && $id_form > 0) {
        $editar_id = $id_form;
        $ruta_edicion = [
            "id"             => $id_form,
            "codigo_ruta"    => $codigo_ruta,
            "titulo"         => $titulo,
            "region"         => $region,
            "dificultad"     => $dificultad,
            "altitud_msnm"   => $altitud_msnm,
            "precio_persona" => $precio_persona,
            "cupos_max"      => $cupos_max,
            "estado_salida"  => $estado_salida
        ];
    }
}

// Buscador de 1 campo por código de ruta usando $_GET
$buscar_codigo = isset($_GET['codigo']) ? strtoupper(trim($_GET['codigo'])) : '';

if ($buscar_codigo !== '') {
    $codigo_filtro = mysqli_real_escape_string($conexion, $buscar_codigo);
    $sql_listado = "SELECT * FROM expediciones WHERE codigo_ruta LIKE '%$codigo_filtro%' ORDER BY id DESC";
} else {
    $sql_listado = "SELECT * FROM expediciones ORDER BY id DESC";
}

$resultado_listado = mysqli_query($conexion, $sql_listado);

include '../plantillas/apertura.php';
?>

<div class="panel-box">
    <h2 style="margin: 0 0 0.25rem;">Panel de Gestión — Expediciones y Cupos</h2>
    <p style="margin: 0; color: var(--text-muted);">
        Vista dividida: registra o modifica rutas en la columna izquierda y consulta/filtra por código en la derecha.
    </p>
</div>

<?php if ($mensaje_exito !== ''): ?>
    <div class="panel-box" style="border-color: #86efac; background: #f0fdf4; color: #14532d;">
        <strong><?php echo htmlspecialchars($mensaje_exito); ?></strong>
    </div>
<?php endif; ?>

<?php if ($mensaje_error !== ''): ?>
    <div class="panel-box" style="border-color: #fca5a5; background: #fef2f2; color: #991b1b;">
        <strong><?php echo htmlspecialchars($mensaje_error); ?></strong>
    </div>
<?php endif; ?>

<!-- Vista dividida en 2 columnas -->
<div style="display: grid; grid-template-columns: minmax(300px, 380px) 1fr; gap: 1.4rem; align-items: start;">

    <!-- Columna izquierda: Formulario Crear / Editar -->
    <div class="panel-box">
        <h3 style="margin-top: 0;">
            <?php echo $ruta_edicion ? "Editar Ruta #" . (int)$ruta_edicion['id'] : "Registrar Nueva Ruta"; ?>
        </h3>

        <form method="POST" action="panel.php<?php echo $ruta_edicion ? '?editar_id=' . (int)$ruta_edicion['id'] : ''; ?>">
            <input type="hidden" name="id_registro" value="<?php echo $ruta_edicion ? (int)$ruta_edicion['id'] : 0; ?>">

            <label for="codigo_ruta">Código de ruta (Ej: EXP-105)</label>
            <input type="text" name="codigo_ruta" id="codigo_ruta" value="<?php echo htmlspecialchars($ruta_edicion['codigo_ruta'] ?? ''); ?>" required>

            <label for="titulo">Nombre de la expedición</label>
            <input type="text" name="titulo" id="titulo" value="<?php echo htmlspecialchars($ruta_edicion['titulo'] ?? ''); ?>" required>

            <label for="region">Región</label>
            <select name="region" id="region" required>
                <option value="">-- Selecciona región --</option>
                <?php foreach ($regiones_ruta as $reg): ?>
                    <option value="<?php echo htmlspecialchars($reg); ?>" <?php echo (($ruta_edicion['region'] ?? '') === $reg) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($reg); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="dificultad">Dificultad</label>
            <select name="dificultad" id="dificultad" required>
                <option value="">-- Selecciona dificultad --</option>
                <?php foreach ($niveles_dificultad as $dif): ?>
                    <option value="<?php echo htmlspecialchars($dif); ?>" <?php echo (($ruta_edicion['dificultad'] ?? '') === $dif) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($dif); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="altitud_msnm">Altitud máxima (msnm)</label>
            <input type="number" name="altitud_msnm" id="altitud_msnm" min="0" value="<?php echo isset($ruta_edicion['altitud_msnm']) ? (int)$ruta_edicion['altitud_msnm'] : 1500; ?>" required>

            <label for="precio_persona">Precio por persona ($)</label>
            <input type="number" name="precio_persona" id="precio_persona" step="0.01" min="0" value="<?php echo isset($ruta_edicion['precio_persona']) ? htmlspecialchars($ruta_edicion['precio_persona']) : '25.00'; ?>" required>

            <label for="cupos_max">Cupos máximos</label>
            <input type="number" name="cupos_max" id="cupos_max" min="1" value="<?php echo isset($ruta_edicion['cupos_max']) ? (int)$ruta_edicion['cupos_max'] : 12; ?>" required>

            <label for="estado_salida">Estado de salida</label>
            <select name="estado_salida" id="estado_salida" required>
                <?php foreach ($estados_salida as $est): ?>
                    <option value="<?php echo htmlspecialchars($est); ?>" <?php echo (($ruta_edicion['estado_salida'] ?? 'Abierta') === $est) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($est); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <div style="margin-top: 1.1rem; display: flex; gap: 0.5rem; flex-wrap: wrap;">
                <button type="submit" class="btn <?php echo $ruta_edicion ? 'btn-alerta' : ''; ?>">
                    <?php echo $ruta_edicion ? "Actualizar Ruta" : "Guardar Ruta"; ?>
                </button>
                <?php if ($ruta_edicion): ?>
                    <a href="panel.php" class="btn btn-neutro">Cancelar Edición</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Columna derecha: Buscador de 1 campo + Tabla de expediciones -->
    <div class="panel-box">
        <h3 style="margin-top: 0;">Listado y Buscador por Código (1 campo)</h3>

        <form method="GET" action="panel.php" style="display: flex; gap: 0.6rem; align-items: end; flex-wrap: wrap;">
            <div style="flex: 1; min-width: 180px;">
                <label for="codigo">Buscar por código de ruta</label>
                <input type="text" name="codigo" id="codigo" placeholder="Ej: EXP-101" value="<?php echo htmlspecialchars($buscar_codigo); ?>">
            </div>
            <button type="submit" class="btn">Buscar</button>
            <a href="panel.php" class="btn btn-neutro">Ver Todas</a>
        </form>

        <?php if ($resultado_listado && mysqli_num_rows($resultado_listado) > 0): ?>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Expedición</th>
                            <th>Dificultad</th>
                            <th>Altitud</th>
                            <th>Tarifa</th>
                            <th>Cupos</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($fila = mysqli_fetch_assoc($resultado_listado)): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($fila['codigo_ruta']); ?></strong></td>
                                <td>
                                    <?php echo htmlspecialchars($fila['titulo']); ?><br>
                                    <small style="color: var(--text-muted);"><?php echo htmlspecialchars($fila['region']); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($fila['dificultad']); ?></td>
                                <td><?php echo number_format((int)$fila['altitud_msnm']); ?> m</td>
                                <td>$<?php echo number_format((float)$fila['precio_persona'], 2); ?></td>
                                <td><?php echo (int)$fila['cupos_max']; ?></td>
                                <td><span class="tag"><?php echo htmlspecialchars($fila['estado_salida']); ?></span></td>
                                <td style="white-space: nowrap;">
                                    <a href="panel.php?editar_id=<?php echo (int)$fila['id']; ?>" class="btn btn-alerta">Editar</a>
                                    <a href="borrar.php?id=<?php echo (int)$fila['id']; ?>" class="btn btn-peligro" onclick="return confirm('¿Deseas eliminar esta expedición?');">Borrar</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p style="margin-top: 1.2rem; color: var(--text-muted);">No hay expediciones que coincidan con el criterio.</p>
        <?php endif; ?>
    </div>

</div>

<?php include '../plantillas/cierre.php'; ?>