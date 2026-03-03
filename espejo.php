<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reloj Espejo</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 500px; margin: 40px auto; padding: 0 20px; }
        label  { display: block; margin-bottom: 6px; font-weight: bold; }
        input  { padding: 6px 10px; font-size: 1rem; margin-right: 8px; }
        button { padding: 6px 14px; font-size: 1rem; cursor: pointer; }
        .resultado { margin-top: 20px; background: #f0f4ff; padding: 14px; border-radius: 6px; }
        .error     { color: red; }
        pre { background: #f5f5f5; padding: 12px; border-radius: 4px; }
    </style>
</head>
<body>

<h2>Reloj Espejo</h2>

<!--
    FORMULARIO
    ----------
    Envia el tiempo ingresado al mismo archivo (action="") usando el metodo GET.
    El campo se llama "tiempo" y espera el formato HH:MM.
-->
<form method="get" action="">
    <label for="tiempo">Ingresa un tiempo (formato HH:MM):</label>
    <input
        type="text"
        id="tiempo"
        name="tiempo"
        placeholder="Ej: 10:00"
        maxlength="5"
    />
    <button type="submit">Calcular espejo</button>
</form>

<?php
// ============================================================
//  FUNCION: calcularEspejo($tiempo)
// ============================================================
//
//  Que hace?
//  ----------
//  Recibe una hora en formato "HH:MM" y devuelve su "reflejo"
//  en un reloj analogico, como si lo vieras en un espejo.
//
//  Como funciona la logica?
//  -------------------------
//  Imagina la esfera de un reloj analogico de 12 horas.
//  Si reflejas una hora horizontalmente, la formula es:
//
//    - Si los minutos son  0  =>  hora_espejo = (12 - hora)  % 12
//    - Si los minutos son > 0 =>  hora_espejo = (11 - hora)  % 12
//                                 min_espejo  =  60 - minutos
//
//  Ejemplo:
//    10:10  =>  hora_espejo = (11 - 10) % 12 = 1
//               min_espejo  =   60 - 10  = 50
//               Resultado   =  01:50
//
//  Parametro: $tiempo  =>  string con formato "HH:MM"
//  Retorno:   string   =>  tiempo espejo en formato "HH:MM"
// ============================================================
function calcularEspejo($tiempo)
{
    // 1. Separar la cadena "HH:MM" en dos partes usando ":" como delimitador.
    //    explode() devuelve un arreglo: [ "HH", "MM" ]
    $partes = explode(":", $tiempo);

    // 2. Convertir cada parte a entero para poder hacer aritmetica.
    //    intval() elimina ceros a la izquierda (ej: "09" -> 9).
    $hora    = intval($partes[0]);  // Ejemplo: "10" -> 10
    $minutos = intval($partes[1]); // Ejemplo: "30" -> 30

    // 3. Aplicar la formula del espejo segun si hay minutos o no.
    if ($minutos === 0) {
        // Caso especial: la manecilla de minutos apunta al 12.
        // La formula exacta es 12 - hora.
        // El % 12 convierte "12" en "0" para representar las 12:00 como 00:00.
        $horaEspejo    = (12 - $hora) % 12;
        $minutosEspejo = 0;
    } else {
        // Caso general: hay minutos distintos de cero.
        // Usamos 11 porque los minutos "corrieron" un poco mas alla del marcador.
        $horaEspejo    = (11 - $hora) % 12;
        $minutosEspejo = 60 - $minutos;
    }

    // 4. Formatear el resultado a dos digitos con sprintf.
    //    "%02d" significa: entero con al menos 2 digitos, rellenando con cero a la izquierda.
    //    Ejemplo: 1 -> "01",  9 -> "09",  10 -> "10"
    return sprintf("%02d:%02d", $horaEspejo, $minutosEspejo);
}


// ============================================================
//  SECCION PRINCIPAL: lectura del formulario y validacion
// ============================================================

// Leer el valor enviado por el formulario.
// isset()  -> verifica que la clave 'tiempo' exista en $_REQUEST.
// trim()   -> elimina espacios en blanco al inicio y al final.
// Si no se envio nada, $tiempoIngresado queda como cadena vacia.
$tiempoIngresado = isset($_REQUEST['tiempo']) ? trim($_REQUEST['tiempo']) : '';


// --- CASO A: El usuario envio un valor ---
if ($tiempoIngresado !== '') {

    // Validacion 1: Formato con expresion regular.
    // El patron  /^\d{1,2}:\d{2}$/  significa:
    //   ^        -> inicio de la cadena
    //   \d{1,2}  -> 1 o 2 digitos (la hora)
    //   :        -> dos puntos literales
    //   \d{2}    -> exactamente 2 digitos (los minutos)
    //   $        -> fin de la cadena
    // Ejemplos validos  : "9:05", "10:30", "00:00"
    // Ejemplos invalidos: "abc", "25:99", "1:5"
    $formatoValido = preg_match('/^\d{1,2}:\d{2}$/', $tiempoIngresado);

    if ($formatoValido) {

        // Separar hora y minutos nuevamente para validar los rangos numericos.
        list($horaVal, $minVal) = explode(":", $tiempoIngresado);
        $horaVal = intval($horaVal);
        $minVal  = intval($minVal);

        // Validacion 2: Rango logico.
        // Horas validas: 0-23  |  Minutos validos: 0-59
        $rangoValido = ($horaVal >= 0 && $horaVal <= 23)
                    && ($minVal  >= 0 && $minVal  <= 59);

        if ($rangoValido) {

            // Todo correcto: calculamos el espejo y mostramos el resultado.
            $tiempoEspejo = calcularEspejo($tiempoIngresado);

            // htmlspecialchars() convierte caracteres especiales (< > & " ')
            // a sus entidades HTML para evitar ataques XSS.
            echo '<div class="resultado">';
            echo '<p>Tiempo ingresado : <strong>' . htmlspecialchars($tiempoIngresado) . '</strong></p>';
            echo '<p>Tiempo espejo    : <strong>' . htmlspecialchars($tiempoEspejo)    . '</strong></p>';
            echo '</div>';

        } else {
            // Los numeros estan fuera de rango (ej: hora 25 o minutos 99).
            echo '<p class="error">Hora o minutos fuera de rango. Usa 0-23 para horas y 0-59 para minutos.</p>';
        }

    } else {
        // El texto no tiene el formato esperado (falta ":", letras, etc.).
        echo '<p class="error">Formato invalido. Escribe la hora como HH:MM (ejemplo: 09:30).</p>';
    }

// --- CASO B: No se envio ningun valor -- mostrar ejemplos predefinidos ---
} else {

    echo '<p>Ejemplos calculados automaticamente:</p>';

    // Arreglo con varios tiempos de prueba para demostrar la funcion.
    $ejemplos = ["10:00", "03:40", "00:00", "01:45", "12:30"];

    echo '<pre>';
    foreach ($ejemplos as $ejemplo) {
        // Calculamos el espejo de cada ejemplo y mostramos la relacion.
        $espejo = calcularEspejo($ejemplo);
        echo $ejemplo . "  ->  " . $espejo . "\n";
    }
    echo '</pre>';
}
?>

</body>
</html>
