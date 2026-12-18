<?php

namespace App\Helper;

use App\PuntoControl;
use App\PuntosRecorrido;
use App\Recorrido;
use Carbon\Carbon;
use MongoDB\BSON\ObjectID;
use MongoDB\BSON\UTCDateTime;
class FunctionsHelper
{
    /**
     * @param array|null $ctxSentido Contexto Ida/Regreso del despacho (ver contextoSentidoPuntosRecorrido):
     *                               ['retorno' => Carbon|null, 'inicio' => Carbon, 'fin' => Carbon].
     *                               Solo se usa en puntos con el check Ida o Regreso marcado.
     */
    public static function diferenciaPuntoRecorrido($pto_control, $unidad_id, $fecha_inicio, $fecha_fin, $index, $ctxSentido = null)
    {
        $sentidoMarca = self::sentidoMarcaPunto($pto_control, $index);
        if ($sentidoMarca !== '' && is_array($ctxSentido)) {
            return self::diferenciaPuntoRecorridoPorSentido($pto_control, $unidad_id, $sentidoMarca, $ctxSentido);
        }

        $fecha_inicio_str = Carbon::parse($fecha_inicio, 'America/Guayaquil')->format('Y-m-d\TH:i:s.vP');
        $fecha_fin_str    = Carbon::parse($fecha_fin, 'America/Guayaquil')->format('Y-m-d\TH:i:s.vP');
        $tiempoEsperado = Carbon::instance($pto_control['tiempo_esperado']->toDateTime())
        ->addHours(5) // este ajuste lo estás aplicando en tu código
        ->setTimezone('America/Guayaquil');
        // Buscar el punto recorrido que cumpla condiciones
       $tiempoEsperado_str = $tiempoEsperado->format('Y-m-d\TH:i:s.vP');

        // Construir condiciones comunes (aplicar tipo='E' cuando index != 0)
        $baseQuery = PuntosRecorrido::where('unidad_id', $unidad_id)
            ->where('pto_control_id', $pto_control['id']);
        if ($index != 0) {
            $baseQuery = $baseQuery->where('tipo', 'E');
        }

        //
        // 1) Buscar candidatos dentro del rango: el más cercano antes y el más cercano después
        //
        $antesEnRango = (clone $baseQuery)
            ->whereBetween('fecha', [$fecha_inicio_str, $fecha_fin_str])
            ->where('fecha', '<=', $tiempoEsperado_str)
            ->orderBy('fecha', 'desc')
            ->first();

        $despuesEnRango = (clone $baseQuery)
            ->whereBetween('fecha', [$fecha_inicio_str, $fecha_fin_str])
            ->where('fecha', '>=', $tiempoEsperado_str)
            ->orderBy('fecha', 'asc')
            ->first();

        // calcular diffs de candidatos en rango
        $candidatos = [];
        if ($antesEnRango) {
            $f = Carbon::parse($antesEnRango->fecha, 'America/Guayaquil');
            $candidatos[] = ['p' => $antesEnRango, 'diff' => abs($f->diffInSeconds($tiempoEsperado)), 'fecha' => $f, 'from' => 'before_in_range'];
        }
        if ($despuesEnRango) {
            $f = Carbon::parse($despuesEnRango->fecha, 'America/Guayaquil');
            $candidatos[] = ['p' => $despuesEnRango, 'diff' => abs($f->diffInSeconds($tiempoEsperado)), 'fecha' => $f, 'from' => 'after_in_range'];
        }

        //
        // 2) También obtener (si hace falta) candidatos fuera del rango: más cercano antes y más cercano después
        //    (esto nos sirve para cuando el verdadero más cercano está fuera del rango)
        //
        // Solo haremos estas consultas si no hay candidatos en rango o para comparar diffs.
        $antesGlobal = (clone $baseQuery)
            ->where('fecha', '<=', $tiempoEsperado_str)
            ->orderBy('fecha', 'desc')
            ->first();

        $despuesGlobal = (clone $baseQuery)
            ->where('fecha', '>=', $tiempoEsperado_str)
            ->orderBy('fecha', 'asc')
            ->first();

        if ($antesGlobal) {
            $f = Carbon::parse($antesGlobal->fecha, 'America/Guayaquil');
            $candidatos[] = ['p' => $antesGlobal, 'diff' => abs($f->diffInSeconds($tiempoEsperado)), 'fecha' => $f, 'from' => 'before_global'];
        }
        if ($despuesGlobal) {
            $f = Carbon::parse($despuesGlobal->fecha, 'America/Guayaquil');
            $candidatos[] = ['p' => $despuesGlobal, 'diff' => abs($f->diffInSeconds($tiempoEsperado)), 'fecha' => $f, 'from' => 'after_global'];
        }

        if (empty($candidatos)) {
            return null;
        }

        // Escoger el candidato con menor diff
        usort($candidatos, function ($a, $b) {
            return $a['diff'] <=> $b['diff'];
        });
        $best = $candidatos[0];

        $punto = $best['p'];
        $fechaRecorrido = $best['fecha']; // Carbon
        $diffSeconds = $best['diff'];
        return self::resultadoDiferenciaPunto($tiempoEsperado, $fechaRecorrido);
    }

    /**
     * Objeto de resultado de diferenciaPuntoRecorrido (marca, tiempo con signo, minutos, estado).
     */
    private static function resultadoDiferenciaPunto(Carbon $tiempoEsperado, Carbon $fechaRecorrido)
    {
        // Calcular diferencia en segundos
        $diferenciaSegundos =$tiempoEsperado->diffInSeconds($fechaRecorrido, false); // false = puede ser negativo
        // Determinar símbolo
        $simbolo = $diferenciaSegundos >= 0 ? 'p' : 'n';
        // Convertir segundos absolutos a H:i:s
        $tiempo = gmdate("H:i:s", abs($diferenciaSegundos));
        $diferenciaMinutos = abs($tiempoEsperado->diffInMinutes($fechaRecorrido, false));
        // Retornar objeto
        return (object) [
            'fecha'   => $fechaRecorrido,
            'tiempo'  => (($simbolo=='p')?'+':'-') ."". $tiempo,
            'minutos'   => $diferenciaMinutos,
            'estado' => $simbolo

        ];
    }

    // =====================================================================
    // Ida / Regreso por punto de control (campo "sentido_marca" de la ruta)
    //   'i' = la marca se toma en la IDA (antes del ingreso al punto de retorno)
    //   'r' = la marca se toma en el REGRESO (después del ingreso al punto de retorno)
    //   ''  = sin check: el punto se procesa como siempre
    // =====================================================================

    /**
     * Sentido en que se toma la marca del punto. No aplica al primer punto (salida)
     * ni al propio punto de retorno: en esos casos devuelve '' (proceso normal).
     */
    public static function sentidoMarcaPunto($punto, $posicion)
    {
        if ((int) $posicion === 0) {
            return '';
        }
        if (isset($punto['retorno']) && $punto['retorno'] == '1') {
            return '';
        }
        $sentido = isset($punto['sentido_marca']) ? (string) $punto['sentido_marca'] : '';
        return ($sentido === 'i' || $sentido === 'r') ? $sentido : '';
    }

    /**
     * Sentido de cada punto del despacho, indexado por posición.
     */
    public static function sentidosMarcaPuntos($puntos_control)
    {
        $sentidos = [];
        foreach (array_values((array) $puntos_control) as $posicion => $punto) {
            $sentidos[$posicion] = self::sentidoMarcaPunto($punto, $posicion);
        }
        return $sentidos;
    }

    /**
     * true si algún punto tiene marcado el check Ida o Regreso.
     */
    public static function tieneSentidoMarca($puntos_control)
    {
        foreach (self::sentidosMarcaPuntos($puntos_control) as $sentido) {
            if ($sentido !== '') {
                return true;
            }
        }
        return false;
    }

    /**
     * Punto marcado como "Punto de Retorno" en el despacho, o null.
     */
    private static function puntoRetorno($puntos_control)
    {
        foreach (array_values((array) $puntos_control) as $punto) {
            if (!empty($punto['retorno']) && $punto['retorno'] == '1') {
                return $punto;
            }
        }
        return null;
    }

    // ---------------------------------------------------------------------
    // Recorridos GPS (GTGEO) – despachos (end / end_v2) y despachos en línea.
    // Las fechas van en la escala de fecha_gps (tiempo_esperado + 10 h).
    // ---------------------------------------------------------------------

    private static function queryGTGEO($unidadID, $pdi, $calculo)
    {
        $query = Recorrido::where('tipo', 'GTGEO')
            ->where('unidad_id', new ObjectID((string) $unidadID))
            ->where('pdi', (int) $pdi);

        if ($calculo === 'E') {
            $query->where('entrada', 1);
        } else {
            $query->where('entrada', '!=', 1);
        }
        return $query;
    }

    /**
     * Registro más cercano al tiempo esperado (antes o después) dentro de la consulta dada.
     */
    private static function gtgeoMasCercano($query, UTCDateTime $tiempoEsperadoUTC)
    {
        $antes = (clone $query)
            ->where('fecha_gps', '<=', $tiempoEsperadoUTC)
            ->orderBy('fecha_gps', 'desc')
            ->first();

        $despues = (clone $query)
            ->where('fecha_gps', '>', $tiempoEsperadoUTC)
            ->orderBy('fecha_gps', 'asc')
            ->first();

        if ($antes && $despues) {
            $tEsperado = $tiempoEsperadoUTC->toDateTime()->getTimestamp();
            $dAntes = abs($tEsperado - $antes->fecha_gps->toDateTime()->getTimestamp());
            $dDesp  = abs($despues->fecha_gps->toDateTime()->getTimestamp() - $tEsperado);
            return ($dAntes <= $dDesp) ? $antes : $despues;
        }
        return $antes ?: $despues;
    }

    /**
     * Hora GPS real (fecha_gps) del ingreso de la unidad al punto de retorno dentro de
     * [$fini, $ffin]: el registro más cercano a la hora esperada del punto de retorno.
     * null si la ruta no tiene punto de retorno o la unidad no ingresó a él.
     */
    public static function horaRetornoGTGEO($puntos_control, $unidadID, UTCDateTime $fini, UTCDateTime $ffin)
    {
        $pRet = self::puntoRetorno($puntos_control);
        if (!$pRet) {
            return null;
        }
        $puntoControlRet = PuntoControl::find($pRet['id']);
        if (!$puntoControlRet) {
            return null;
        }

        $tEsperado = $pRet['tiempo_esperado']->toDateTime();
        $tEsperado->modify('+10 hours');

        $query = self::queryGTGEO($unidadID, $puntoControlRet->pdi, isset($pRet['calculo']) ? $pRet['calculo'] : 'E')
            ->where('fecha_gps', '>=', $fini)
            ->where('fecha_gps', '<=', $ffin);

        $gps = self::gtgeoMasCercano($query, new UTCDateTime($tEsperado->getTimestamp() * 1000));
        if (!$gps) {
            return null;
        }
        return new UTCDateTime($gps->fecha_gps->toDateTime()->getTimestamp() * 1000);
    }

    // Registros GTGEO del mismo punto separados por menos de esto son la misma pasada (el GPS
    // puede marcar entrada/salida varias veces seguidas en el borde de la geocerca).
    const PASADA_SEPARACION_SEGUNDOS = 180;

    // Pasada más alta que se puede elegir en el punto (campo "pasada_marca" de la ruta).
    const PASADA_MARCA_MAXIMA = 10;

    /**
     * Pasada (1ª, 2ª, ...) en que se toma la marca de un punto con Ida / Regreso (campo
     * "pasada_marca" del punto en la ruta). null = la más cercana a la hora esperada.
     */
    public static function pasadaMarcaPunto($punto)
    {
        $valor = isset($punto['pasada_marca']) ? trim((string) $punto['pasada_marca']) : '';
        if ($valor === '' || !ctype_digit($valor))
            return null;
        $valor = (int) $valor;
        return ($valor >= 1 && $valor <= self::PASADA_MARCA_MAXIMA) ? $valor : null;
    }

    /**
     * Primer registro de la pasada número $pasada (1 = primera) dentro de la consulta, en orden
     * de fecha. Registros a menos de PASADA_SEPARACION_SEGUNDOS del anterior son la misma pasada.
     * null si la unidad no pasó tantas veces.
     */
    private static function gtgeoPasada($query, $pasada)
    {
        $registros = (clone $query)->orderBy('fecha_gps', 'asc')->limit(500)->get();
        $numero = 0;
        $anterior = null;
        foreach ($registros as $registro) {
            $t = $registro->fecha_gps->toDateTime()->getTimestamp();
            if ($anterior === null || $t - $anterior > self::PASADA_SEPARACION_SEGUNDOS) {
                $numero++;
                if ($numero === (int) $pasada)
                    return $registro;
            }
            $anterior = $t;
        }
        return null;
    }

    /**
     * Busca el registro GTGEO de un punto con check Ida ('i') o Regreso ('r').
     *
     * - Con hora de retorno: Ida solo acepta registros ANTES del ingreso al punto de retorno,
     *   Regreso solo DESPUÉS. Dentro de ese tramo se toma la pasada $pasada (1ª, 2ª, ... contando
     *   desde el inicio del tramo; campo "pasada_marca" del punto) o, si es null, el registro más
     *   cercano a la hora esperada.
     * - Sin hora de retorno: Ida toma el primer ingreso del despacho y Regreso el último,
     *   siempre que sea distinto del primero (si solo hay un ingreso no se puede saber si fue
     *   de regreso, y no se toma el de la ida). Sin el tramo no se pueden contar pasadas.
     */
    public static function buscarGTGEOPorSentido($unidadID, $pdi, $calculo, $sentido, UTCDateTime $fini, UTCDateTime $tiempoEsperadoUTC, UTCDateTime $ffin, $retornoGPS = null, $pasada = null)
    {
        $query = self::queryGTGEO($unidadID, $pdi, $calculo);

        if ($retornoGPS) {
            if ($sentido === 'i') {
                $query->where('fecha_gps', '>=', $fini)->where('fecha_gps', '<', $retornoGPS);
            } else {
                $query->where('fecha_gps', '>', $retornoGPS)->where('fecha_gps', '<=', $ffin);
            }
            if ($pasada !== null)
                return self::gtgeoPasada($query, $pasada);
            return self::gtgeoMasCercano($query, $tiempoEsperadoUTC);
        }

        $query->where('fecha_gps', '>=', $fini)->where('fecha_gps', '<=', $ffin);
        $primero = (clone $query)->orderBy('fecha_gps', 'asc')->first();
        if ($sentido === 'i') {
            return $primero;
        }
        $ultimo = (clone $query)->orderBy('fecha_gps', 'desc')->first();
        if (!$primero || !$ultimo || (string) $primero->_id === (string) $ultimo->_id) {
            return null;
        }
        return $ultimo;
    }

    // ---------------------------------------------------------------------
    // Puntos recorrido (colección puntos_recorrido) – reporte en modo "algoritmo".
    // Fechas reales (tiempo_esperado + 5 h).
    // ---------------------------------------------------------------------

    private static function puntosRecorridoMasCercano($query, Carbon $tiempoEsperado)
    {
        $antes = (clone $query)->where('fecha', '<=', $tiempoEsperado)->orderBy('fecha', 'desc')->first();
        $despues = (clone $query)->where('fecha', '>', $tiempoEsperado)->orderBy('fecha', 'asc')->first();

        if ($antes && $despues) {
            $dAntes = abs(Carbon::instance($antes->fecha)->getTimestamp() - $tiempoEsperado->getTimestamp());
            $dDesp  = abs(Carbon::instance($despues->fecha)->getTimestamp() - $tiempoEsperado->getTimestamp());
            return ($dAntes <= $dDesp) ? $antes : $despues;
        }
        return $antes ?: $despues;
    }

    /**
     * Contexto Ida/Regreso de un despacho para diferenciaPuntoRecorrido. Se calcula una sola
     * vez por despacho. null si ningún punto tiene marcado Ida o Regreso.
     */
    public static function contextoSentidoPuntosRecorrido($despacho)
    {
        $puntos_control = $despacho->puntos_control;
        if (!self::tieneSentidoMarca($puntos_control)) {
            return null;
        }

        // Inicio real del despacho = fecha guardada + 5 h (se lee el valor crudo para no
        // depender de los addHours() que la vista aplica sobre $despacho->fecha)
        $fechaCruda = $despacho->getAttributes()['fecha'];
        $inicio = ($fechaCruda instanceof UTCDateTime)
            ? Carbon::instance($fechaCruda->toDateTime())->addHours(5)
            : Carbon::parse((string) $fechaCruda)->addHours(5);

        if (isset($despacho->fecha_culminacion['date'])) {
            $fin = Carbon::parse($despacho->fecha_culminacion['date'], 'America/Guayaquil');
        } else {
            $fin = Carbon::now();
        }

        $retorno = null;
        $pRet = self::puntoRetorno($puntos_control);
        if ($pRet) {
            $tEsperado = Carbon::instance($pRet['tiempo_esperado']->toDateTime())->addHours(5);
            $query = PuntosRecorrido::where('unidad_id', $despacho->unidad_id)
                ->where('pto_control_id', $pRet['id'])
                ->where('tipo', 'E')
                ->where('fecha', '>=', $inicio)
                ->where('fecha', '<=', $fin);
            $registro = self::puntosRecorridoMasCercano($query, $tEsperado);
            if ($registro) {
                $retorno = Carbon::instance($registro->fecha);
            }
        }

        return ['retorno' => $retorno, 'inicio' => $inicio, 'fin' => $fin];
    }

    /**
     * diferenciaPuntoRecorrido para un punto con check Ida o Regreso (mismas reglas que
     * buscarGTGEOPorSentido).
     */
    private static function diferenciaPuntoRecorridoPorSentido($pto_control, $unidad_id, $sentido, $ctx)
    {
        $tiempoEsperado = Carbon::instance($pto_control['tiempo_esperado']->toDateTime())
            ->addHours(5)
            ->setTimezone('America/Guayaquil');

        $query = PuntosRecorrido::where('unidad_id', $unidad_id)
            ->where('pto_control_id', $pto_control['id'])
            ->where('tipo', 'E');

        if (!empty($ctx['retorno'])) {
            if ($sentido === 'i') {
                $query->where('fecha', '>=', $ctx['inicio'])->where('fecha', '<', $ctx['retorno']);
            } else {
                $query->where('fecha', '>', $ctx['retorno'])->where('fecha', '<=', $ctx['fin']);
            }
            $registro = self::puntosRecorridoMasCercano($query, $tiempoEsperado);
        } else {
            $query->where('fecha', '>=', $ctx['inicio'])->where('fecha', '<=', $ctx['fin']);
            $primero = (clone $query)->orderBy('fecha', 'asc')->first();
            if ($sentido === 'i') {
                $registro = $primero;
            } else {
                $ultimo = (clone $query)->orderBy('fecha', 'desc')->first();
                $registro = ($primero && $ultimo && (string) $primero->_id !== (string) $ultimo->_id) ? $ultimo : null;
            }
        }

        if (!$registro) {
            return null;
        }
        return self::resultadoDiferenciaPunto($tiempoEsperado, Carbon::parse($registro->fecha, 'America/Guayaquil'));
    }

    public static function determinar_sentido_unidad($lat, $lng, $puntoRetorno, $sentidoAnterior = 'i', $puntoInicio = null)
    {
        // ====================================================
        //  Validaciones básicas
        // ====================================================
        if (!$lat || !$lng || !$puntoRetorno || empty($puntoRetorno->tipo_mar)) {
            return $sentidoAnterior;
        }

        // ====================================================
        //  Verificar si ya está en regreso y llegó al punto de inicio
        // ====================================================
        if ($sentidoAnterior === 'r' && $puntoInicio) {
            $estaEnInicio = false;

            // Si el punto de inicio es radial
            if ($puntoInicio->tipo_mar === 1) {
                if (isset($puntoInicio->latitud, $puntoInicio->longitud, $puntoInicio->radio)) {
                    $distInicio = self::haversine_distance($lat, $lng, $puntoInicio->latitud, $puntoInicio->longitud);
                    if ($distInicio <= $puntoInicio->radio) {
                        $estaEnInicio = true;
                    }
                }
            }
            // Si el punto de inicio es poligonal
            elseif ($puntoInicio->tipo_mar === 2 && !empty($puntoInicio->poligono)) {
                $estaEnInicio = self::point_in_polygon($lat, $lng, $puntoInicio->poligono);
            }

            // Si ya llegó al punto de inicio → vuelve a IDA
            if ($estaEnInicio) {
                return 'i';
            }
        }

        // ====================================================
        //  Verificar si llega al punto de retorno
        // ====================================================
        $estaDentro = false;

        // Punto radial
        if ($puntoRetorno->tipo_mar === 1) {
            if (isset($puntoRetorno->latitud, $puntoRetorno->longitud, $puntoRetorno->radio)) {
                $distancia = self::haversine_distance($lat, $lng, $puntoRetorno->latitud, $puntoRetorno->longitud);
                if ($distancia <= $puntoRetorno->radio) {
                    $estaDentro = true;
                }
            }
        }
        // Punto poligonal
        elseif ($puntoRetorno->tipo_mar === 2 && !empty($puntoRetorno->poligono)) {
            $estaDentro = self::point_in_polygon($lat, $lng, $puntoRetorno->poligono);
        }

        // ====================================================
        //  Lógica de cambio de sentido
        // ====================================================
        if ($estaDentro && $sentidoAnterior === 'i') {
            return 'r'; // Cambia a regreso
        }

        // Mantener sentido actual
        return $sentidoAnterior;
    }

    public static function update_pto_control_despacho($ruta, $despacho)
    {
        // Convertir puntos_control a array si no lo es
        $puntos_control = is_array($despacho->puntos_control)
            ? $despacho->puntos_control
            : (array) $despacho->puntos_control;

        $punto_control_ruta = is_array($ruta->puntos_control)
            ? $ruta->puntos_control
            : (array) $ruta->puntos_control;

        if (empty($puntos_control) || empty($punto_control_ruta)) {
            return ['data' => $despacho];
        }

        // Crear índice por ID + índice desde la ruta
        $rutasPorId = [];
        foreach ($punto_control_ruta as $index => $puntoRuta) {
            $idRuta = isset($puntoRuta['id']) ? $puntoRuta['id'] : null;
            if ($idRuta) {
                // Clave única: id + índice
                $clave = $idRuta . '-' . $index;
                $rutasPorId[$clave] = $puntoRuta;
            }
        }

        // Actualizar los campos de los puntos del despacho
        foreach ($puntos_control as $index => &$puntoDespacho) {
            $idDespacho = isset($puntoDespacho['id']) ? $puntoDespacho['id'] : null;
            $claveDespacho = $idDespacho . '-' . $index;

            if ($idDespacho && isset($rutasPorId[$claveDespacho])) {
                $puntoRuta = $rutasPorId[$claveDespacho];
                $camposActualizar = ['calculo', 'redondeo', 'retorno', 'adelanto', 'atraso'];

                foreach ($camposActualizar as $campo) {
                    if (isset($puntoRuta[$campo])) {
                        $puntoDespacho[$campo] = $puntoRuta[$campo];
                    }
                }

                // Check Ida / Regreso: si se desmarca en la ruta, también se limpia en el despacho
                $puntoDespacho['sentido_marca'] = isset($puntoRuta['sentido_marca']) ? $puntoRuta['sentido_marca'] : '';
                // Pasada en que se toma la marca (vacío = la más cercana a la hora esperada)
                $puntoDespacho['pasada_marca'] = isset($puntoRuta['pasada_marca']) ? $puntoRuta['pasada_marca'] : '';
            }
        }

        // Actualizar el objeto despacho
        $despacho->puntos_control = $puntos_control;
        return ['data' => $despacho];
    }



    static function haversine_distance($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadius = 6371000; // metros
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return $earthRadius * $c;
    }

  
     static  function point_in_polygon($lat, $lng, $polygon)
    {
        $inside = false;
        $x = $lat;
        $y = $lng;
        $n = count($polygon);
        for ($i = 0, $j = $n - 1; $i < $n; $j = $i++) {
            $xi = $polygon[$i]['lat'];
            $yi = $polygon[$i]['lng'];
            $xj = $polygon[$j]['lat'];
            $yj = $polygon[$j]['lng'];
            $intersect = (($yi > $y) != ($yj > $y)) &&
                         ($x < ($xj - $xi) * ($y - $yi) / (($yj - $yi) ?: 1e-12) + $xi);
            if ($intersect) $inside = !$inside;
        }
        return $inside;
    }

}