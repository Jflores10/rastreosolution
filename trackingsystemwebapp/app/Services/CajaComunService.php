<?php

namespace App\Services;

use App\Conductor;
use App\Cooperativa;
use App\Despacho;
use App\Grupo;
use App\Recorrido;
use App\Ruta;
use Carbon\Carbon;
use MongoDB\BSON\ObjectID;
use MongoDB\BSON\UTCDateTime;

/**
 * Caja común: una fila por unidad y día con todos sus despachos (P o C).
 *
 * - Vueltas: misma regla que el número de vuelta de homev2; un despacho en una ruta marcada como
 *   media vuelta (enlazada a su ruta completa) cuenta el "Valor de media vuelta" de la
 *   cooperativa (0,5 por defecto). Los despachos marcados como media vuelta antes de este cambio
 *   (campo media_vuelta del despacho) cuentan igual.
 * - Sensor delantero: inicial = primer contador manual del día; final = primer contador manual
 *   del siguiente día que trabajó la unidad. Si aún no lo hay, el último contador manual del
 *   mismo día (cuando se ingresó más de uno).
 * - Sensores 2 y 3: primera y última lectura del equipo en el día (recorridos tipo GTDAT, donde
 *   el parseador guarda las tramas GTDAT y GTDTT).
 */
class CajaComunService
{
    // Para una misma hora local, despacho.fecha se guarda como si fuera UTC y
    // recorrido.fecha_gps 10 horas después de eso.
    const MS_RECORRIDO = 36000000;

    const MESES = [1 => 'ENERO', 'FEBRERO', 'MARZO', 'ABRIL', 'MAYO', 'JUNIO', 'JULIO', 'AGOSTO',
        'SEPTIEMBRE', 'OCTUBRE', 'NOVIEMBRE', 'DICIEMBRE'];

    public static function nombreMes($dia)
    {
        return self::MESES[(int) substr($dia, 5, 2)];
    }

    /** "2026-01-02" => "02 DE ENERO DEL 2026" */
    public static function tituloDia($dia)
    {
        return substr($dia, 8, 2) . ' DE ' . self::nombreMes($dia) . ' DEL ' . substr($dia, 0, 4);
    }

    /**
     * @param \Illuminate\Support\Collection $unidades unidades a incluir (ya filtradas por permisos)
     * @param string $desde  Y-m-d
     * @param string $hasta  Y-m-d
     * @param array $filtros conductor (id); solo_delantero: no lee los sensores 2 y 3 (quedan en 0)
     * @return array [ ['dia', 'titulo', 'grupos' => [ ['nombre', 'color', 'filas' => [...]] ]] ];
     *               'nombre' es null si la cooperativa no maneja grupos.
     */
    public function generar(Cooperativa $cooperativa, $unidades, $desde, $hasta, array $filtros = [])
    {
        $porId = [];
        foreach ($unidades as $unidad)
            $porId[(string) $unidad->_id] = $unidad;
        if (empty($porId))
            return [];

        $ids = array_map('strval', array_keys($porId));
        $porDia = $this->despachosPorDia($ids, $desde, $hasta);
        if (empty($porDia))
            return [];

        $siguientes = $this->primerManualDespues($ids, $hasta);
        $conductores = $this->nombresConductores($porDia);
        $rutasMediaVuelta = $this->rutasMediaVuelta($porDia);
        $valorMediaVuelta = $cooperativa->valorMediaVuelta();
        $valorPunto = $cooperativa->valorPunto();

        // Del último día al primero: el contador manual de un día es el sensor final del anterior.
        $filasPorDia = [];
        krsort($porDia);
        foreach ($porDia as $dia => $porUnidad) {
            foreach ($porUnidad as $uid => $despachos) {
                $manuales = [];
                $idsConductor = [];
                foreach ($despachos as $despacho) {
                    if ($despacho->contador_manual !== null)
                        $manuales[] = (int) $despacho->contador_manual;
                    if ($despacho->conductor_id)
                        $idsConductor[(string) $despacho->conductor_id] = true;
                }
                $idsConductor = array_map('strval', array_keys($idsConductor));

                $inicial = count($manuales) ? $manuales[0] : null;
                $final = null;
                if ($inicial !== null) {
                    if (isset($siguientes[$uid]))
                        $final = $siguientes[$uid];
                    elseif (count($manuales) > 1)
                        $final = end($manuales);
                    $siguientes[$uid] = $inicial;
                }
                $puntos = $final !== null ? $final - $inicial : null;

                if (!empty($filtros['conductor']) && !in_array($filtros['conductor'], $idsConductor, true))
                    continue;

                $nombres = [];
                foreach ($idsConductor as $id)
                    if (isset($conductores[$id]))
                        $nombres[] = $conductores[$id];

                $unidad = $porId[$uid];
                list($vueltas, $mediasVueltas) = $this->vueltas($despachos, $rutasMediaVuelta, $valorMediaVuelta);
                $soloDelantero = !empty($filtros['solo_delantero']);
                $s2 = $soloDelantero ? [0, 0] : $this->lecturasSensor($unidad, $dia, 2);
                $s3 = $soloDelantero ? [0, 0] : $this->lecturasSensor($unidad, $dia, 3);
                $filasPorDia[$dia][] = [
                    'dia' => $dia,
                    'grupo_id' => (string) $unidad->grupo_id,
                    'unidad' => trim($unidad->descripcion . ' ' . $unidad->placa),
                    'conductor' => implode(' / ', $nombres),
                    'vueltas' => $vueltas,
                    'medias_vueltas' => $mediasVueltas,
                    'inicial' => $inicial,
                    'final' => $final,
                    'puntos' => $puntos,
                    'valor' => $puntos !== null ? round($puntos * $valorPunto, 2) : null,
                    'inicial_2' => $s2[0], 'final_2' => $s2[1], 'puntos_2' => $s2[1] - $s2[0],
                    'inicial_3' => $s3[0], 'final_3' => $s3[1], 'puntos_3' => $s3[1] - $s3[0],
                ];
            }
        }

        ksort($filasPorDia);
        $grupos = $this->grupos($cooperativa);
        $resultado = [];
        foreach ($filasPorDia as $dia => $filas) {
            usort($filas, function ($a, $b) { return strnatcasecmp($a['unidad'], $b['unidad']); });
            $resultado[] = [
                'dia' => $dia,
                'titulo' => self::tituloDia($dia),
                'grupos' => $this->separarPorGrupo($filas, $grupos),
            ];
        }
        return $resultado;
    }

    /**
     * Inicial, final y puntos de cada sensor por unidad en un día, con las mismas reglas que
     * generar() (para la app: contadores en vivo). Incluye todas las unidades dadas, tengan o
     * no despachos ese día (sin despachos, el sensor delantero queda en null).
     *
     * @param \Illuminate\Support\Collection|array $unidades
     * @param string $dia Y-m-d
     * @return array [unidad_id => ['inicial','final','puntos','inicial_2','final_2','puntos_2','inicial_3','final_3','puntos_3']]
     */
    public function resumenDia($unidades, $dia)
    {
        $porId = [];
        foreach ($unidades as $unidad)
            $porId[(string) $unidad->_id] = $unidad;
        if (empty($porId))
            return [];

        $ids = array_map('strval', array_keys($porId));
        $porDia = $this->despachosPorDia($ids, $dia, $dia);
        $despachosDia = isset($porDia[$dia]) ? $porDia[$dia] : [];
        $siguientes = $this->primerManualDespues($ids, $dia);

        $resumen = [];
        foreach ($porId as $uid => $unidad) {
            // Sensor delantero: igual que generar() para un solo día.
            $manuales = [];
            foreach (isset($despachosDia[$uid]) ? $despachosDia[$uid] : [] as $despacho)
                if ($despacho->contador_manual !== null)
                    $manuales[] = (int) $despacho->contador_manual;
            $inicial = count($manuales) ? $manuales[0] : null;
            $final = null;
            if ($inicial !== null) {
                if (isset($siguientes[$uid]))
                    $final = $siguientes[$uid];
                elseif (count($manuales) > 1)
                    $final = end($manuales);
            }

            $s2 = $this->lecturasSensor($unidad, $dia, 2);
            $s3 = $this->lecturasSensor($unidad, $dia, 3);
            $resumen[$uid] = [
                'inicial' => $inicial,
                'final' => $final,
                'puntos' => $final !== null ? $final - $inicial : null,
                'inicial_2' => $s2[0], 'final_2' => $s2[1], 'puntos_2' => $s2[1] - $s2[0],
                'inicial_3' => $s3[0], 'final_3' => $s3[1], 'puntos_3' => $s3[1] - $s3[0],
            ];
        }
        return $resumen;
    }

    /**
     * CM (contador manual, sensor delantero): suma de los Puntos (final - inicial) de cada día
     * del rango, con la misma regla que generar(). null si ningún día tiene puntos.
     *
     * @param array $ids unidad ids (string)
     * @return array [unidad_id => int|null]
     */
    public function puntosManualesRango(array $ids, $desde, $hasta)
    {
        $ids = array_map('strval', $ids);
        $resultado = array_fill_keys($ids, null);
        if (empty($ids))
            return $resultado;

        $porDia = $this->despachosPorDia($ids, $desde, $hasta);
        $siguientes = $this->primerManualDespues($ids, $hasta);
        krsort($porDia);
        foreach ($porDia as $dia => $porUnidad) {
            foreach ($porUnidad as $uid => $despachos) {
                $manuales = [];
                foreach ($despachos as $despacho)
                    if ($despacho->contador_manual !== null)
                        $manuales[] = (int) $despacho->contador_manual;
                $inicial = count($manuales) ? $manuales[0] : null;
                if ($inicial === null)
                    continue;
                $final = null;
                if (isset($siguientes[$uid]))
                    $final = $siguientes[$uid];
                elseif (count($manuales) > 1)
                    $final = end($manuales);
                $siguientes[$uid] = $inicial;
                if ($final !== null && array_key_exists($uid, $resultado))
                    $resultado[$uid] = ($resultado[$uid] === null ? 0 : $resultado[$uid]) + ($final - $inicial);
            }
        }
        return $resultado;
    }

    /**
     * Contador manual (sensor delantero) de un día: el primero ingresado en sus despachos (el
     * "inicial" de Caja Común).
     *
     * @param array $ids unidad ids (string)
     * @param string $dia Y-m-d
     * @return array [unidad_id => int|null]
     */
    public function primerManualDia(array $ids, $dia)
    {
        $ids = array_map('strval', $ids);
        $resultado = array_fill_keys($ids, null);
        if (empty($ids))
            return $resultado;

        $porDia = $this->despachosPorDia($ids, $dia, $dia);
        foreach (isset($porDia[$dia]) ? $porDia[$dia] : [] as $uid => $despachos) {
            if (!array_key_exists($uid, $resultado))
                continue;
            foreach ($despachos as $despacho) {
                if ($despacho->contador_manual !== null) {
                    $resultado[$uid] = (int) $despacho->contador_manual;
                    break;
                }
            }
        }
        return $resultado;
    }

    /**
     * Pasajeros por sensor de días ya registrados, desde las lecturas del equipo (recorridos
     * GTDAT, donde el parseador guarda GTDAT y GTDTT): por cada día, mayor - menor lectura (>0)
     * del sensor; el diario del rango es la suma de los días. El total (CA) es la mayor lectura
     * del último día con lecturas. Una agregación por sensor para todas las unidades.
     *
     * @param array $ids unidad ids (string)
     * @return array [unidad_id => ['diario' => [s1, s2, s3], 'total' => [s1, s2, s3]]]
     */
    public function lecturasSensoresRango(array $ids, $desde, $hasta)
    {
        $resultado = [];
        $oids = [];
        foreach ($ids as $id) {
            $resultado[(string) $id] = ['diario' => [0, 0, 0], 'total' => [0, 0, 0]];
            try {
                $oids[] = new ObjectID((string) $id);
            } catch (\Exception $e) {
                // id inválido: queda en 0
            }
        }
        if (empty($oids))
            return $resultado;

        $coleccion = $this->coleccion(new Recorrido);
        $campos = ['contador_total', 'contador_total_sensor_2', 'contador_total_sensor_3'];
        foreach ($campos as $i => $campo) {
            $cursor = $coleccion->aggregate([
                ['$match' => [
                    'unidad_id' => ['$in' => $oids],
                    'fecha_gps' => [
                        '$gte' => new UTCDateTime($this->msDia($desde) + self::MS_RECORRIDO),
                        '$lt' => new UTCDateTime($this->msDia($hasta, 1) + self::MS_RECORRIDO),
                    ],
                    'tipo' => 'GTDAT',
                    $campo => ['$gt' => 0],
                ]],
                ['$group' => [
                    '_id' => [
                        'u' => '$unidad_id',
                        'd' => ['$dateToString' => ['format' => '%Y-%m-%d',
                            'date' => ['$subtract' => ['$fecha_gps', self::MS_RECORRIDO]]]],
                    ],
                    'min' => ['$min' => '$' . $campo],
                    'max' => ['$max' => '$' . $campo],
                ]],
            ], ['allowDiskUse' => true]);

            $ultimoDia = [];
            foreach ($cursor as $doc) {
                $uid = (string) $doc['_id']['u'];
                $dia = (string) $doc['_id']['d'];
                if (!isset($resultado[$uid]))
                    continue;
                $resultado[$uid]['diario'][$i] += max(0, (int) $doc['max'] - (int) $doc['min']);
                if (!isset($ultimoDia[$uid]) || $dia > $ultimoDia[$uid]) {
                    $ultimoDia[$uid] = $dia;
                    $resultado[$uid]['total'][$i] = (int) $doc['max'];
                }
            }
        }
        return $resultado;
    }

    /** Grupos activos de la cooperativa en su orden; null si no maneja grupos. */
    private function grupos(Cooperativa $cooperativa)
    {
        if ($cooperativa->maneja_grupos !== true)
            return null;
        return Grupo::where('cooperativa_id', (string) $cooperativa->_id)->where('estado', 'A')
            ->orderBy('orden', 'asc')->orderBy('nombre', 'asc')->get();
    }

    private function separarPorGrupo(array $filas, $grupos)
    {
        if ($grupos === null)
            return [['nombre' => null, 'color' => null, 'filas' => $filas]];

        $bloques = [];
        foreach ($grupos as $grupo)
            $bloques[(string) $grupo->_id] = ['nombre' => $grupo->nombre,
                'color' => Grupo::normalizarColor($grupo->color), 'filas' => []];
        $sinGrupo = ['nombre' => 'Sin grupo', 'color' => '#777777', 'filas' => []];
        foreach ($filas as $fila) {
            if (isset($bloques[$fila['grupo_id']]))
                $bloques[$fila['grupo_id']]['filas'][] = $fila;
            else
                $sinGrupo['filas'][] = $fila;
        }
        $bloques['sin_grupo'] = $sinGrupo;
        return array_values(array_filter($bloques, function ($b) { return count($b['filas']) > 0; }));
    }

    /** Medianoche local del día, en la escala de despacho.fecha (hora local guardada como UTC). */
    private function msDia($dia, $sumarDias = 0)
    {
        return Carbon::parse($dia, 'UTC')->addDays($sumarDias)->getTimestamp() * 1000;
    }

    /** [dia => [unidad_id => [despachos en orden]]] */
    private function despachosPorDia(array $ids, $desde, $hasta)
    {
        $despachos = Despacho::whereIn('unidad_id', $ids)
            ->where('fecha', '>=', new UTCDateTime($this->msDia($desde)))
            ->where('fecha', '<', new UTCDateTime($this->msDia($hasta, 1)))
            ->whereIn('estado', ['P', 'C'])
            ->get(['unidad_id', 'conductor_id', 'ruta_id', 'fecha', 'estado', 'contador_manual', 'media_vuelta'])
            // Se ordena aquí y no en MongoDB: con rangos largos supera su límite de memoria para ordenar.
            ->sortBy(function ($despacho) { return $despacho->fecha->getTimestamp(); });

        $porDia = [];
        foreach ($despachos as $despacho) {
            $dia = gmdate('Y-m-d', $despacho->fecha->getTimestamp());
            $porDia[$dia][(string) $despacho->unidad_id][] = $despacho;
        }
        return $porDia;
    }

    /**
     * Vueltas hasta el primer despacho pendiente (incluido); sin pendientes, todos (como homev2).
     * Un despacho en una ruta de media vuelta (o marcado como media vuelta antes) cuenta
     * $valorMediaVuelta (configurable por cooperativa, 0,5 por defecto).
     *
     * @param array $rutasMediaVuelta [ruta_id => true] rutas marcadas como media vuelta
     * @param float $valorMediaVuelta lo que cuenta cada media vuelta
     * @return array [vueltas (entero o con hasta 2 decimales), cantidad de medias vueltas]
     */
    private function vueltas(array $despachos, array $rutasMediaVuelta, $valorMediaVuelta)
    {
        $total = 0;
        $medias = 0;
        foreach ($despachos as $despacho) {
            if ($despacho->media_vuelta === true || isset($rutasMediaVuelta[(string) $despacho->ruta_id])) {
                $total += $valorMediaVuelta;
                $medias++;
            } else {
                $total += 1;
            }
            if ($despacho->estado === 'P')
                break;
        }
        $total = round($total, 2);
        return [$total == floor($total) ? (int) $total : $total, $medias];
    }

    /** [ruta_id => true] de las rutas de los despachos que están marcadas como media vuelta. */
    private function rutasMediaVuelta(array $porDia)
    {
        $ids = [];
        foreach ($porDia as $porUnidad)
            foreach ($porUnidad as $despachos)
                foreach ($despachos as $despacho)
                    if ($despacho->ruta_id)
                        $ids[(string) $despacho->ruta_id] = true;
        if (empty($ids))
            return [];

        $rutas = [];
        foreach (Ruta::whereIn('_id', array_map('strval', array_keys($ids)))->where('media_vuelta', true)->get(['_id']) as $ruta)
            $rutas[(string) $ruta->_id] = true;
        return $rutas;
    }

    /** [unidad_id => primer contador manual posterior al día $hasta] */
    private function primerManualDespues(array $ids, $hasta)
    {
        $cursor = $this->coleccion(new Despacho)->aggregate([
            ['$match' => [
                'unidad_id' => ['$in' => $ids],
                'fecha' => ['$gte' => new UTCDateTime($this->msDia($hasta, 1))],
                'estado' => ['$in' => ['P', 'C']],
                'contador_manual' => ['$ne' => null],
            ]],
            ['$sort' => ['fecha' => 1]],
            ['$group' => ['_id' => '$unidad_id', 'valor' => ['$first' => '$contador_manual']]],
        ], ['allowDiskUse' => true]);

        $valores = [];
        foreach ($cursor as $doc)
            $valores[(string) $doc['_id']] = (int) $doc['valor'];
        return $valores;
    }

    /**
     * [primera, última] lectura del sensor (2 o 3) de la unidad en el día; [0, 0] si no tiene.
     * Se buscan solo esas dos (índice unidad_id + fecha_gps): leer todas las del mes es muy lento.
     */
    private function lecturasSensor($unidad, $dia, $sensor)
    {
        $campo = 'contador_total_sensor_' . $sensor;
        if ((int) $unidad->$campo <= 0)
            return [0, 0];

        $coleccion = $this->coleccion(new Recorrido);
        $filtro = [
            'unidad_id' => new ObjectID((string) $unidad->_id),
            'fecha_gps' => [
                '$gte' => new UTCDateTime($this->msDia($dia) + self::MS_RECORRIDO),
                '$lt' => new UTCDateTime($this->msDia($dia, 1) + self::MS_RECORRIDO),
            ],
            'tipo' => 'GTDAT',
            $campo => ['$gt' => 0],
        ];
        $buscar = function ($orden) use ($coleccion, $filtro, $campo) {
            return $coleccion->findOne($filtro, ['sort' => ['fecha_gps' => $orden], 'projection' => [$campo => 1]]);
        };
        $primera = $buscar(1);
        if ($primera === null)
            return [0, 0];
        $ultima = $buscar(-1);
        return [(int) $primera[$campo], (int) ($ultima !== null ? $ultima[$campo] : $primera[$campo])];
    }

    private function nombresConductores(array $porDia)
    {
        $ids = [];
        foreach ($porDia as $porUnidad)
            foreach ($porUnidad as $despachos)
                foreach ($despachos as $despacho)
                    if ($despacho->conductor_id)
                        $ids[(string) $despacho->conductor_id] = true;

        $nombres = [];
        foreach (Conductor::whereIn('_id', array_map('strval', array_keys($ids)))->get(['_id', 'nombre']) as $conductor)
            $nombres[(string) $conductor->_id] = trim($conductor->nombre);
        return $nombres;
    }

    private function coleccion($modelo)
    {
        return $modelo->getConnection()->getMongoDB()->selectCollection($modelo->getTable());
    }
}
