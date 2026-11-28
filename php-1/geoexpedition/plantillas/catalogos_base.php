<?php
// Arreglo indexado: niveles de dificultad de las rutas
$niveles_dificultad = [
    "Baja",
    "Media",
    "Alta",
    "Extrema"
];

// Arreglo indexado: regiones montañosas de ejemplo
$regiones_ruta = [
    "Cordillera de la Costa",
    "Andes Venezolanos",
    "Macizo Guayanés",
    "Sierra de Perijá"
];

// Arreglo indexado: estados operativos de una expedición
$estados_salida = [
    "Abierta",
    "Cupos Limitados",
    "Cerrada"
];

// Arreglo asociativo: reglas y tarifas de cálculo para inscripciones grupales
$reglas_expedicion = [
    "recargo_equipo_persona"     => 12.00, // Carpa ligera + bastones + linterna frontal por excursionista
    "minimo_grupo_descuento"     => 4,     // A partir de 4 excursionistas aplica descuento grupal
    "porcentaje_descuento_grupo" => 10,    // 10% de descuento sobre el subtotal de personas
    "correo_coordinacion"        => "guias@geoexpedition.local"
];