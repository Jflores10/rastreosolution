<?php

namespace App\Services;

use App\Despacho;
use App\Grupo;
use App\KmDiarioHistorial;
use App\Unidad;
use Carbon\Carbon;
use MongoDB\BSON\ObjectID;
use MongoDB\BSON\UTCDateTime;

/**
 * Días trabajados y no trabajados de cada unidad, según uno de dos criterios:
 *
 * - Despachos: trabajó si tiene al menos un despacho (P o C, como Caja Común) en el día.
 * - Ignición: trabajó si estuvo encendida al menos el tiempo mínimo. Sale de los contadores que
 *   lleva el parseador (trackingsystem.js, IGNICION_DIA_PURO): los días cerrados están en
 *   km_diario_historial y el día en curso en la propia unidad. El día va de 23:59 a 23:59.
 *   No se usan los recorridos GTIGN / GTIGF: el parseador los graba con las tramas GTMPN / GTMPF
 *   (conexión de energía del GPS), no con la ignición.
 *
 * Un día sin información para el criterio (la unidad no reporta ignición, no hay historial o aún
 * no estaba registrada) queda sin datos y no cuenta en los totales.
 */
class DiasTrabajadosService
{
    const DESPACHOS = 'despachos';
    const IGNICION = 'ignicion';

    /**
     * @param \Illuminate\Support\Collection $unidades unidades a incluir (ya filtradas por permisos)
     * @param \Illuminate\Support\Collection $grupos grupos activos en su orden; vacío si no maneja grupos
     * @param string $desde Y-m-d
     * @param string $hasta Y-m-d (no posterior a hoy)
     * @param string $criterio DESPACHOS o IGNICION
     * @param int $minimo segundos encendida para contar como trabajado (criterio ignición)
     * @param string $mostrar '' todas; 'con' / 'sin': con / sin algún día trabajado
     * @return array ['dias' => [Y-m-d], 'grupos' => [['nombre','color','filas','por_dia','totales']], 'totales']
     */
    public function generar($unidades, $grupos, $desde, $hasta, $criterio, $minimo, $mostrar = '')
    {
        $dias = [];
        for ($dia = $desde; $dia <= $hasta; $dia = date('Y-m-d', strtotime($dia . ' +1 day')))
            $dias[] = $dia;

        $ids = $unidades->map(function ($u) { return (string) $u->_id; })->values()->all();
        $despachos = $this->despachosPorDia($ids, $desde, $hasta);
        $historial = $this->ignicionHistorial($ids, $desde, $hasta);
        $ahora = Carbon::now(Unidad::ZONA_KM_DIARIO);

        $filas = [];
        foreach ($unidades as $unidad) {
            $uid = (string) $unidad->_id;
            $registrada = $unidad->created_at ? $unidad->created_at->format('Y-m-d') : '';
            $celdas = [];
            foreach ($dias as $dia) {
                $n = isset($despachos[$uid][$dia]) ? $despachos[$uid][$dia] : 0;
                $ignicion = isset($historial[$uid][$dia]) ? $historial[$uid][$dia]
                    : $this->ignicionEnCurso($unidad, $dia, $ahora);
                if ($criterio === self::IGNICION)
                    $trabajo = $ignicion === null ? null : $ignicion[0] > 0 && $ignicion[0] >= $minimo;
                else
                    $trabajo = $n > 0 ? true : ($dia < $registrada ? null : false);
                $celdas[$dia] = [
                    'trabajo' => $trabajo,
                    'despachos' => $n,
                    'encendido' => $ignicion === null ? null : $ignicion[0],
                    'apagado' => $ignicion === null ? null : $ignicion[1],
                ];
            }
            $totales = $this->contar($celdas);
            // Las unidades inactivas solo interesan si trabajaron en el rango.
            if ($totales['si'] === 0 && ($unidad->estado !== 'A' || $mostrar === 'con'))
                continue;
            if ($totales['si'] > 0 && $mostrar === 'sin')
                continue;
            $filas[] = [
                'grupo_id' => (string) $unidad->grupo_id,
                'unidad' => trim($unidad->descripcion . ' ' . $unidad->placa),
                'celdas' => $celdas,
                'totales' => $totales,
            ];
        }
        usort($filas, function ($a, $b) { return strnatcasecmp($a['unidad'], $b['unidad']); });

        $bloques = Grupo::separarFilas($filas, $grupos);
        foreach ($bloques as &$bloque) {
            $bloque['por_dia'] = [];
            foreach ($dias as $dia)
                $bloque['por_dia'][$dia] = $this->contar(array_map(function ($fila) use ($dia) {
                    return $fila['celdas'][$dia];
                }, $bloque['filas']));
            $bloque['totales'] = $this->sumar(array_column($bloque['filas'], 'totales'));
        }
        unset($bloque);

        return [
            'dias' => $dias,
            'grupos' => $bloques,
            'unidades' => count($filas),
            'totales' => $this->sumar(array_column($filas, 'totales')),
        ];
    }

    /** ['si', 'no', 'sin_datos', 'porcentaje' (de los días con datos; null si no hay)] */
    private function contar(array $celdas)
    {
        $si = $no = $sinDatos = 0;
        foreach ($celdas as $celda) {
            if ($celda['trabajo'] === null) $sinDatos++;
            elseif ($celda['trabajo']) $si++;
            else $no++;
        }
        return $this->conPorcentaje($si, $no, $sinDatos);
    }

    private function sumar(array $totales)
    {
        return $this->conPorcentaje(array_sum(array_column($totales, 'si')),
            array_sum(array_column($totales, 'no')), array_sum(array_column($totales, 'sin_datos')));
    }

    private function conPorcentaje($si, $no, $sinDatos)
    {
        return ['si' => $si, 'no' => $no, 'sin_datos' => $sinDatos,
            'porcentaje' => $si + $no > 0 ? $si * 100 / ($si + $no) : null];
    }

    /** [unidad_id => [dia => cantidad]]; despacho.fecha es la hora local guardada como UTC. */
    private function despachosPorDia(array $ids, $desde, $hasta)
    {
        $ms = function ($dia, $sumar) { return Carbon::parse($dia, 'UTC')->addDays($sumar)->getTimestamp() * 1000; };
        $cursor = $this->coleccion(new Despacho)->aggregate([
            ['$match' => [
                'unidad_id' => ['$in' => $ids],
                'fecha' => ['$gte' => new UTCDateTime($ms($desde, 0)), '$lt' => new UTCDateTime($ms($hasta, 1))],
                'estado' => ['$in' => ['P', 'C']],
            ]],
            ['$group' => [
                '_id' => ['u' => '$unidad_id', 'd' => ['$dateToString' => ['format' => '%Y-%m-%d', 'date' => '$fecha']]],
                'n' => ['$sum' => 1],
            ]],
        ]);
        $porDia = [];
        foreach ($cursor as $doc)
            $porDia[(string) $doc['_id']['u']][(string) $doc['_id']['d']] = (int) $doc['n'];
        return $porDia;
    }

    /** Días cerrados: [unidad_id => [dia => [segundos encendida, segundos apagada]]] */
    private function ignicionHistorial(array $ids, $desde, $hasta)
    {
        $cursor = $this->coleccion(new KmDiarioHistorial)->find([
            'unidad_id' => ['$in' => array_map(function ($id) { return new ObjectID($id); }, $ids)],
            'fecha' => ['$gte' => $desde, '$lte' => $hasta],
        ], ['projection' => ['unidad_id' => 1, 'fecha' => 1, 'seg_encendido' => 1, 'seg_apagado' => 1]]);
        $porDia = [];
        foreach ($cursor as $doc) {
            $on = isset($doc['seg_encendido']) ? (int) $doc['seg_encendido'] : 0;
            $off = isset($doc['seg_apagado']) ? (int) $doc['seg_apagado'] : 0;
            if ($on + $off > 0)   // ambos en 0: la unidad no reporta ignición
                $porDia[(string) $doc['unidad_id']][(string) $doc['fecha']] = [$on, $off];
        }
        return $porDia;
    }

    /**
     * Día aún sin cerrar: contadores de la unidad más el tramo en curso, con las mismas reglas que
     * ignicionDiaAlCambiar() del parseador. null si $dia no es ese día o no hay ignición.
     */
    private function ignicionEnCurso($unidad, $dia, Carbon $ahora)
    {
        if (!in_array($unidad->ignicionf, ['on', 'off'], true) || !$unidad->ignicion_tramo_desde)
            return null;
        $fecha = (string) $unidad->fecha_ignicion_dia;
        $enCurso = $ahora->copy()->addMinute()->toDateString();   // desde las 23:59 ya es el día siguiente
        if ($dia !== $fecha && !($dia === $enCurso && $fecha < $dia))
            return null;

        $on = $dia === $fecha ? (int) $unidad->seg_encendido_dia : 0;
        $off = $dia === $fecha ? (int) $unidad->seg_apagado_dia : 0;
        $inicio = Carbon::parse($dia . ' 00:00:00', Unidad::ZONA_KM_DIARIO)->subMinute()->getTimestamp();
        $desde = $unidad->ignicion_tramo_desde;
        $desde = max($inicio, $desde instanceof UTCDateTime ? $desde->toDateTime()->getTimestamp() : strtotime((string) $desde));
        $tramo = max(0, min($ahora->getTimestamp(), $inicio + 86400) - $desde);
        if ($unidad->ignicionf === 'on')
            $on += $tramo;
        else
            $off += $tramo;
        return $on + $off > 0 ? [$on, $off] : null;
    }

    /** "8 h 05 min"; null => "-" */
    public static function duracion($segundos)
    {
        if ($segundos === null)
            return '-';
        $minutos = (int) floor($segundos / 60);
        return $minutos < 60 ? $minutos . ' min' : floor($minutos / 60) . ' h ' . str_pad($minutos % 60, 2, '0', STR_PAD_LEFT) . ' min';
    }

    private function coleccion($modelo)
    {
        return $modelo->getConnection()->getMongoDB()->selectCollection($modelo->getTable());
    }
}
