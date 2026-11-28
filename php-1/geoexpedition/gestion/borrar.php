<?php
require_once '../base/conectar.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id > 0) {
    $sql_borrar = "DELETE FROM expediciones WHERE id = $id";
    mysqli_query($conexion, $sql_borrar);
}

header("Location: panel.php");
exit;