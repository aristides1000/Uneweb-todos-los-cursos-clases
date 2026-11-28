<?php
$host = "localhost";
$usuario = "root";
$clave = "";
$bd = "geoexpedition_db";

$conexion = mysqli_connect($host, $usuario, $clave, $bd);

if (!$conexion) {
    die("Error de conexión a MySQL: " . mysqli_connect_error());
}

mysqli_set_charset($conexion, "utf8mb4");