<?php

include(__DIR__ . "/models/host/Qwen3/Qwen3.php");
include(__DIR__ . "/models/host/Groq/Groq.php");
include(__DIR__ . "/models/local/Mistral/Mistral.php");
include(__DIR__ . "/db/query.php");

header('Content-Type: application/json');

$mensaje = $_POST['mensaje'] ?? '';
session_start();

if (isset($_GET['reset']) && $_GET['reset'] == '1') {
    session_unset();
    session_destroy();
    exit(json_encode(['mensaje' => 'Memoria reiniciada correctamente.', 'etapa' => 'Identificacion', 'estado'=>'curso']));
}

if (!isset($_SESSION['memoria'])) {
    $_SESSION['memoria'] = "MEMORIA DE LA CONVERSACION ENTRE USUARIO Y ASISTENTE VIRTUAL:\n\n";
}

$memoria = $_SESSION['memoria'];

$etapas = ['Identificacion','Razon','FechaInicio','FechaFinal','Confirmacion'];
foreach($etapas as $e){
    if(!isset($_SESSION['etapa_'.$e])){
        $_SESSION['etapa_'.$e] = false;
    }
}

$promptGenerales = file_get_contents(__DIR__ . '/prompts/prompt_generales.prompt');
$promptIdentificacion = file_get_contents(__DIR__ . '/prompts/Identificacion/prompt_identificacion.prompt');
$promptNoIdentificacion = file_get_contents(__DIR__ . '/prompts/Identificacion/prompt_no_identificacion.prompt');
$promptSql = file_get_contents(__DIR__ . '/prompts/Identificacion/prompt_sql.prompt');
$promptTablasDb = file_get_contents(__DIR__ . '/prompts/Identificacion/prompt_tablas_db.prompt');
$promptRestrinciones = file_get_contents(__DIR__ . '/prompts/prompt_restrinciones.prompt');
$promptRazon = file_get_contents(__DIR__ . '/prompts/Razon/prompt_razon.prompt');
$promptRazonInvalida = file_get_contents(__DIR__ . '/prompts/Razon/prompt_razon_invalida.prompt');

$promptFechaInicio = file_get_contents(__DIR__ . '/prompts/FechaInicio/prompt_fecha_inicio.prompt');
$promptFechaFinal = file_get_contents(__DIR__ . '/prompts/FechaFinal/prompt_fecha_fin.prompt');
$promptFechaIncompleta = file_get_contents(__DIR__ . '/prompts/FechaInicio/prompt_fecha_incompleta.prompt');
$promptSqlConfirmacion = file_get_contents(__DIR__ . '/prompts/Confirmacion/prompt_sql_confirmacion.prompt');


function verificarEtapa($mensaje){
    $resultado = ['mensaje'=>'','etapa'=>'','estado'=>'curso'];

    if($_SESSION['etapa_Identificacion'] == false){
        $resultado = etapaIdentificacion($mensaje);
    } elseif($_SESSION['etapa_Razon'] == false){
        $resultado = etapaRazon($mensaje);
    } elseif($_SESSION['etapa_FechaInicio'] == false){
        $resultado = etapaFechaInicio($mensaje);
    } elseif($_SESSION['etapa_FechaFinal'] == false){
        $resultado = etapaFechaFinal($mensaje);
    } elseif($_SESSION['etapa_Confirmacion'] == false){
        $resultado = etapaConfirmacion($mensaje);
    } else {
        $resultado = ['mensaje'=>'Proceso completado.','etapa'=>'Completado','estado'=>'completado'];
    }

    return $resultado;
}

function etapaIdentificacion($mensaje) {
    global $memoria, $promptGenerales, $promptIdentificacion, $promptNoIdentificacion, $promptRestrinciones, $promptSql, $promptTablasDb;

    if (!isset($_SESSION['queriesFallidos'])) {
        $_SESSION['queriesFallidos'] = [];
    }

    if (stripos($mensaje, 'usuarioId:') !== false) {
        $_SESSION['identificado'] = true;
        $_SESSION['etapa_Identificacion'] = true;
        $_SESSION['memoria'] .= "Usuario: $mensaje\nAsistente: Persona identificada correctamente.\n\n";
        return [
            'mensaje' => 'Perfecto, ya identifiqué con quién deseas agendar la reunión. Me puedes indicar el motivo de tu cita o reunión.',
            'etapa' => 'Razon',
            'estado' => 'curso'
        ];
    }

    if (isset($_SESSION['identificado']) && $_SESSION['identificado'] === true) {
        return [
            'mensaje' => 'La persona ya fue identificada anteriormente. Me puedes indicar el motivo de tu cita o reunión.',
            'etapa' => 'Razon',
            'estado' => 'curso'
        ];
    }

    $respuestaIdentificacion = Groq($promptGenerales . $promptIdentificacion . $_SESSION['memoria'] . "Usuario: $mensaje");

    if (trim($respuestaIdentificacion) === "Encontrado") {
        $intentos = 0;
        $maxIntentos = 10;
        $exito = false;
        $ultimoResultDB = null;

        while ($intentos < $maxIntentos && !$exito) {
            $respuestaQuery = Groq($promptGenerales . $promptSql . $promptTablasDb . $_SESSION['memoria'] . "Usuario: $mensaje");

            if (trim($respuestaQuery) === "NOQUERY" || in_array($respuestaQuery, $_SESSION['queriesFallidos'])) {
                $intentos++;
                $_SESSION['memoria'] .= "Intento $intentos: NOQUERY o query repetido\n";
                $_SESSION['queriesFallidos'][] = $respuestaQuery;
                continue; 
            }

            if (stripos($respuestaQuery, "SELECT") !== false) {
                $resultDB = query($respuestaQuery);
                $ultimoResultDB = $resultDB;
                $resultArray = json_decode($resultDB, true);

                if (($resultArray['resultado'] ?? '') === "SIN_RESULTADOS") {
                    $_SESSION['memoria'] .= "Intento $intentos: SIN_RESULTADOS para query: $respuestaQuery\n";
                    $_SESSION['queriesFallidos'][] = $respuestaQuery;
                    $intentos++;
                    continue;
                } else if (($resultArray['resultado'] ?? '') === "CONSULTA_INVALIDA") {
                    $_SESSION['memoria'] .= "Intento $intentos: CONSULTA_INVALIDA para query: $respuestaQuery\n";
                    $_SESSION['queriesFallidos'][] = $respuestaQuery;
                    $intentos++;
                    continue;
                } else {
                    $exito = true;
                    $_SESSION['memoria'] .= "Usuario: $mensaje\nAsistente: $resultDB\n\n";               
                    return [
                        'mensaje' => $resultDB,
                        'etapa' => 'Identificacion',
                        'estado' => 'curso'
                    ];
                }
            } else {
                $intentos++;
                $_SESSION['memoria'] .= "Intento $intentos: Query no reconocido por la IA: $respuestaQuery\n";
                $_SESSION['queriesFallidos'][] = $respuestaQuery;
            }
        }

        $preguntaAsistente = Groq(
            $promptGenerales .
            "Memoria de conversación:\n" . $_SESSION['memoria'] .
            "\nUsuario ingresó: $mensaje\n" .
            "No se logró identificar a la persona. Por favor, formula una pregunta breve y clara al usuario para obtener información adicional que nos ayude a identificarla, como si el dato ingresado es un nombre, un apellido, un correo o algún otro dato que permita identificarlo."
        );

        return [
            'mensaje' => $preguntaAsistente,
            'etapa' => 'Identificacion',
            'estado' => 'curso'
        ];

    } else if (trim($respuestaIdentificacion) === "NoEncontrado") {
        $respuestaComun = Groq(
            $promptGenerales .
            $promptRestrinciones .
            $promptNoIdentificacion .
            "\nMemoria:\n" . $_SESSION['memoria'] .
            "\nUsuario: $mensaje"
        );

        $_SESSION['memoria'] .= "Usuario: $mensaje\nAsistente: $respuestaComun\n\n";

        return [
            'mensaje' => $respuestaComun,
            'etapa' => 'Identificacion',
            'estado' => 'curso'
        ];
    } else {
        $preguntaAsistente = Groq(
            $promptGenerales .
            $promptRestrinciones .
            $promptNoIdentificacion .
            "Memoria de conversación:\n" . $_SESSION['memoria'] .
            "\nUsuario ingresó: $mensaje\n" .
            "No se logró interpretar correctamente la solicitud. Formula una pregunta breve al usuario para obtener información que nos permita identificar a la persona correctamente."
        );

        return [
            'mensaje' => $preguntaAsistente,
            'etapa' => 'Identificacion',
            'estado' => 'curso'
        ];
    }
}


function etapaRazon($mensaje){
    global $promptGenerales, $promptRazon, $promptRazonInvalida;

    $respuestaRazon = Groq(
        $promptGenerales .
        $promptRazon .
        "\nMemoria de conversación:\n" . $_SESSION['memoria'] .
        "\nUsuario: $mensaje"
    );

    if (trim($respuestaRazon) == "SINRAZON" || strpos($respuestaRazon, '?')) {
        $_SESSION['memoria'] .= "Usuario: $mensaje\nAsistente: El usuario no proporcionó una razón válida.\n\n";

        $respuestaVariable = Groq(
            $promptGenerales .
            $promptRazonInvalida .
            "\nMemoria de conversación:\n" . $_SESSION['memoria'] .
            "\nUsuario: $mensaje"
        );

        return [
            'mensaje' => trim($respuestaVariable),
            'etapa' => 'Razon',
            'estado' => 'curso'
        ];
    }
    else {
        $_SESSION['memoria'] .= "Usuario: $mensaje\nAsistente: $respuestaRazon\n\n";
        $_SESSION['etapa_Razon'] = true;

        return [
            'mensaje' => $respuestaRazon,
            'etapa' => 'FechaInicio',
            'estado' => 'curso'
        ];
    }
}


function etapaFechaInicio($mensaje){
    global $promptGenerales, $promptFechaInicio, $promptFechaIncompleta;

    $fechaActual = date('Y-m-d H:i:s');
    $respuestaFecha = Groq(
        $promptGenerales .
        $promptFechaInicio .
        "\nFecha y hora actual del sistema: $fechaActual\n" .
        "\nMemoria de conversación:\n" . $_SESSION['memoria'] .
        "\nUsuario: $mensaje"
    );

    if (trim($respuestaFecha) == "SINFECHA" || strpos($respuestaFecha, '?')) {
        $_SESSION['memoria'] .= "Usuario: $mensaje\nAsistente: El usuario no proporcionó una fecha válida o clara.\n\n";

        $respuestaVariable = Groq(
            $promptGenerales .
            $promptFechaIncompleta .
            "\nFecha actual del sistema: $fechaActual\n" .
            "\nMemoria de conversación:\n" . $_SESSION['memoria'] .
            "\nUsuario: $mensaje"
        );

        return [
            'mensaje' => trim($respuestaVariable),
            'etapa' => 'FechaInicio',
            'estado' => 'curso'
        ];
    }
    else {
        $_SESSION['memoria'] .= "Usuario: $mensaje\nAsistente: $respuestaFecha\n\n";
        $_SESSION['etapa_FechaInicio'] = true;

        return [
            'mensaje' => $respuestaFecha,
            'etapa' => 'FechaFinal',
            'estado' => 'curso'
        ];
    }
}

function etapaFechaFinal($mensaje){
    global $promptGenerales, $promptFechaFinal, $promptFechaIncompleta;

    $fechaActual = date('Y-m-d H:i:s');
    $respuestaFecha = Groq(
        $promptGenerales .
        $promptFechaFinal .
        "\nFecha y hora actual del sistema: $fechaActual\n" .
        "\nMemoria de conversación:\n" . $_SESSION['memoria'] .
        "\nUsuario: $mensaje"
    );

    if (trim($respuestaFecha) == "SINFECHA" || strpos($respuestaFecha, '?')) {
        $_SESSION['memoria'] .= "Usuario: $mensaje\nAsistente: El usuario no proporcionó una fecha final válida o clara.\n\n";

        $respuestaVariable = Groq(
            $promptGenerales .
            $promptFechaIncompleta .
            "\nFecha actual del sistema: $fechaActual\n" .
            "\nMemoria de conversación:\n" . $_SESSION['memoria'] .
            "\nUsuario: $mensaje"
        );

        return [
            'mensaje' => trim($respuestaVariable),
            'etapa' => 'FechaFinal',
            'estado' => 'curso'
        ];
    }
    else {
        $_SESSION['memoria'] .= "Usuario: $mensaje\nAsistente: $respuestaFecha\n\n";
        $_SESSION['etapa_FechaFinal'] = true;

        return [
            'mensaje' => $respuestaFecha,
            'etapa' => 'Confirmacion',
            'estado' => 'curso'
        ];
    }
}


function etapaConfirmacion($mensaje) {
    global $promptGenerales, $promptSqlConfirmacion, $conn;

    $contexto = "\nMemoria de conversación:\n" . $_SESSION['memoria'] . "\nUsuario: $mensaje";
    $fechaActual = date('Y-m-d H:i:s');
    $respuesta = '';

    $llamarGroq = function ($prompt) use ($contexto, $promptGenerales, $fechaActual) {
        $promptCompleto = $promptGenerales . $prompt . "\nFecha y hora actual del sistema: $fechaActual" . $contexto;
        $respuestaGroq = Groq($promptCompleto);
        
        if (empty(trim($respuestaGroq)) || stripos($respuestaGroq, 'error') !== false || stripos($respuestaGroq, 'exception') !== false) {
            error_log("Groq Error en etapaConfirmacion: " . $respuestaGroq);
            return "ERROR_IA";
        }
        return trim($respuestaGroq);
    };

    if (!isset($_SESSION['confirmacion_preguntada'])) {
        $_SESSION['confirmacion_preguntada'] = true;
        
        $promptConfirmacion = "Eres un asistente virtual que acaba de obtener todos los datos para una cita. El usuario ya confirmó la fecha de inicio, la fecha final y la razón. Analiza la memoria de conversación y genera una pregunta cortés y clara para que el usuario dé la confirmación final de que desea agendar la cita. Menciona brevemente la razón y las fechas clave. Responde únicamente con la pregunta.";
        $respuesta = $llamarGroq($promptConfirmacion);

        if ($respuesta === "ERROR_IA") {
            return [ 'mensaje' => 'Error al contactar al asistente. Por favor, intenta de nuevo.', 'etapa' => 'Confirmacion', 'estado' => 'error' ];
        }
        
        $_SESSION['memoria'] .= "Usuario: $mensaje\nAsistente: $respuesta\n\n";
        return [ 'mensaje' => $respuesta, 'etapa' => 'Confirmacion', 'estado' => 'curso' ];
    }

    $promptClasificacion = "Eres un clasificador binario. El usuario acaba de responder a la pregunta de confirmación final. Tu tarea es analizar si la respuesta del usuario es una **confirmación afirmativa** (ej: sí, adelante, perfecto, ok) o una **negación/cambio** (ej: no, espera, mejor cambio). Responde ÚNICAMENTE con la palabra 'AFIRMATIVO' o 'NEGATIVO'.";
    $respuestaDecision = $llamarGroq($promptClasificacion);


    if ($respuestaDecision === "ERROR_IA") {
        return [ 'mensaje' => 'Mensaje: ' . $respuestaDecision . 'Error al clasificar la respuesta. Por favor, reformula.', 'etapa' => 'Confirmacion', 'estado' => 'error' ];
    }
    
    if ($respuestaDecision === 'AFIRMATIVO') {
        $_SESSION['memoria'] .= "Usuario: $mensaje\nAsistente: Confirmación afirmativa. Generando INSERT SQL.\n\n";
        $respuestaQuery = $llamarGroq($promptSqlConfirmacion);

        if ($respuestaQuery === "ERROR_IA") {
            return [ 'mensaje' => 'Error al generar la consulta SQL. Verifica la conexión con la IA.', 'etapa' => 'Error', 'estado' => 'error' ];
        }

        $querySQL = $respuestaQuery;
        
        if (stripos($querySQL, "INSERT INTO") === 0) {
            try {
                $result = $conn->query($querySQL);
                
                if ($result === true) {
                    $_SESSION['etapa_Confirmacion'] = true;
                    return [ 'mensaje' => '¡Cita agendada exitosamente! Ya se ha programado en el sistema.', 'etapa' => 'Completado', 'estado' => 'completado' ];
                } else {
                    $error = $conn->error;
                    error_log("Error en INSERT: $error - Query: $querySQL");
                    return [ 'mensaje' => "Hubo un error al guardar la cita en la base de datos: $error. Por favor, intenta nuevamente.", 'etapa' => 'Error', 'estado' => 'error' ];
                }
            } catch (Exception $e) {
                error_log("Excepción en INSERT: " . $e->getMessage() . " - Query: $querySQL");
                return [ 'mensaje' => 'Error inesperado al procesar la cita: ' . $e->getMessage(), 'etapa' => 'Error', 'estado' => 'error' ];
            }
        } else {
            return [ 'mensaje' => "La IA generó un comando inválido: $querySQL. Por favor, inicia el proceso nuevamente.", 'etapa' => 'Error', 'estado' => 'error' ];
        }
    }
    $_SESSION['memoria'] .= "Usuario: $mensaje\nAsistente: Negación detectada. Reiniciando la etapa o pidiendo aclaración.\n\n";
    return [
        'mensaje' => 'Entendido, ¿qué dato deseas modificar? (Motivo, Fecha de Inicio, o Fecha Final).',
        'etapa' => 'Identificacion',
        'estado' => 'curso'
    ];
}

echo json_encode(verificarEtapa($mensaje));

?>
