<?php
require_once("../config.php");

if ($_POST['metodo'] === 'Update') {
    $citaId = $conn->real_escape_string($_POST['citaId']);
    $fechaInicio = $conn->real_escape_string($_POST['fechaInicio']);
    $fechaFinal = $conn->real_escape_string($_POST['fechaFinal']);
    $razon = $conn->real_escape_string($_POST['razon']);
    $usuarioIdDestino = $conn->real_escape_string($_POST['usuarioIdDestino']);
    $usuarioIdOrigen = $conn->real_escape_string($_POST['usuarioIdOrigen']);
    $validacion = $conn->real_escape_string($_POST['validacion']);

    $sql = "UPDATE citas 
            SET fechaInicio='$fechaInicio', 
                fechaFinal='$fechaFinal', 
                razon='$razon',
                usuarioIdDestino='$usuarioIdDestino', 
                usuarioIdOrigen='$usuarioIdOrigen', 
                validacion='$validacion'
            WHERE citaId='$citaId'";

    if ($conn->query($sql) === TRUE) {
        echo json_encode(array('Validacion' => 'Exitoso'));
    } else {
        echo json_encode(array('Validacion' => 'Error', 'Detalle' => $conn->error));
    }
}

if ($_GET['metodo'] === 'getAll') {
    $sql = "SELECT c.citaId, CONCAT(u.nombre,' ', u.apellido) AS destinatario, c.fechaInicio, 
            c.fechaFinal, c.razon, c.usuarioIdDestino, c.usuarioIdOrigen, c.validacion 
            FROM citas c 
            INNER JOIN usuarios u ON u.usuarioid = c.usuarioIdDestino 
            ORDER BY c.fechaInicio DESC";
    $result = $conn->query($sql);

    if ($result) {
        $citas = array();
        while ($row = $result->fetch_assoc()) {
            $citas[] = $row;
        }
        echo json_encode(array('Validacion' => 'Exitoso', 'data' => $citas));
    } else {
        echo json_encode(array('Validacion' => 'No se han encontrado resultados.', 'Detalle' => $conn->error));
    }
}

if ($_GET['metodo'] === 'getId') {
    $citaId = $conn->real_escape_string($_GET['citaId']);

    $sql = "SELECT citaId, fechaInicio, fechaFinal, razon, usuarioIdDestino, usuarioIdOrigen, validacion 
            FROM citas WHERE citaId='$citaId'";
    $result = $conn->query($sql);

    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        echo json_encode(array('Validacion' => 'Exitoso', 'data' => $row));
    } else {
        echo json_encode(array('Validacion' => 'No se ha encontrado la cita.'));
    }
}

?>
