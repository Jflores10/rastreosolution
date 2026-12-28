<?php

namespace App\Services;

use App\Cooperativa;
use App\Grupo;

/**
 * Control de producción: totales por día del mes a partir de las filas de Caja Común.
 *
 * - Buses: unidades con despachos en el día. Vueltas y puntos (sensor delantero): suma de sus filas.
 * - Promedio diario: puntos / buses.
 * - Promedio por día de la semana: promedio de los promedios diarios de ese mismo día de la semana
 *   en lo que va del mes (desde su segunda aparición).
 * - Promedio mensual: puntos / buses, sin contar los días que aún no tienen puntos.
 */
class ControlProduccionService
{
    const DIAS_SEMANA = [1 => 'LUNES', 'MARTES', 'MIÉRCOLES', 'JUEVES', 'VIERNES', 'SÁBADO', 'DOMINGO'];

    private $cajaComun;

    public function __construct(CajaComunService $cajaComun)
    {
        $this->cajaComun = $cajaComun;
    }

    /**
     * @param \Illuminate\Support\Collection $unidades unidades a incluir (ya filtradas por permisos)
     * @param \Illuminate\Support\Collection $grupos grupos activos en su orden; vacío si no maneja grupos
     * @param string $desde Y-m
     * @param string $hasta Y-m
     * @param array $filtros conductor (id)
     * @return array un cuadro (ver resumir()) por mes y grupo con despachos
     */
    public function generar(Cooperativa $cooperativa, $unidades, $grupos, $desde, $hasta, array $filtros = [])
    {
        $cuadros = [];
        // Mes a mes, para no tener en memoria los despachos de todo el rango.
        for ($mes = $desde; $mes <= $hasta; $mes = date('Y-m', strtotime($mes . '-01 +1 month'))) {
            $filas = [];
            $dias = $this->cajaComun->generar($cooperativa, $unidades, $mes . '-01', date('Y-m-t', strtotime($mes . '-01')), [
                'conductor' => isset($filtros['conductor']) ? $filtros['conductor'] : '',
                'solo_delantero' => true,
            ]);
            foreach ($dias as $dia)
                foreach ($dia['grupos'] as $grupo)
                    $filas = array_merge($filas, $grupo['filas']);
            foreach (Grupo::separarFilas($filas, $grupos) as $bloque)
                $cuadros[] = ['nombre' => $bloque['nombre'], 'color' => $bloque['color']]
                    + $this->resumir($mes, $bloque['filas']);
        }
        return $cuadros;
    }

    /**
     * Cuadro de un mes, con todos sus días aunque no tengan despachos.
     *
     * @param string $mes Y-m
     * @param array $filas filas de CajaComunService::generar() de ese mes
     * @return array ['mes', 'titulo', 'dias', 'semana', 'totales']
     */
    public function resumir($mes, array $filas)
    {
        $porDia = [];
        foreach ($filas as $fila)
            $porDia[$fila['dia']][] = $fila;

        $dias = [];
        $promedios = [];   // [día de la semana => promedios diarios]
        $totales = ['buses' => 0, 'vueltas' => 0, 'puntos' => null, 'buses_con_puntos' => 0, 'sin_puntos' => 0];
        $ultimo = (int) date('t', strtotime($mes . '-01'));
        for ($d = 1; $d <= $ultimo; $d++) {
            $fecha = $mes . '-' . str_pad($d, 2, '0', STR_PAD_LEFT);
            $semana = (int) date('N', strtotime($fecha));
            $delDia = isset($porDia[$fecha]) ? $porDia[$fecha] : [];
            $buses = count($delDia);
            $vueltas = round(array_sum(array_column($delDia, 'vueltas')), 2);
            $conPuntos = array_filter(array_column($delDia, 'puntos'), function ($p) { return $p !== null; });
            $puntos = count($conPuntos) ? array_sum($conPuntos) : null;
            $promedio = $puntos !== null ? $puntos / $buses : null;

            $promedioSemana = null;
            if ($promedio !== null) {
                $promedios[$semana][] = $promedio;
                if (count($promedios[$semana]) > 1)
                    $promedioSemana = $this->promedio($promedios[$semana]);
                $totales['puntos'] += $puntos;
                $totales['buses_con_puntos'] += $buses;
            }
            $sinPuntos = $buses - count($conPuntos);
            $totales['buses'] += $buses;
            $totales['vueltas'] += $vueltas;
            $totales['sin_puntos'] += $sinPuntos;

            $dias[] = [
                'dia' => $fecha,
                'semana' => $semana,
                'nombre' => self::DIAS_SEMANA[$semana],
                'buses' => $buses,
                'vueltas' => $vueltas,
                'puntos' => $puntos,
                'promedio' => $promedio,
                'promedio_semana' => $promedioSemana,
                'sin_puntos' => $sinPuntos,
            ];
        }
        $totales['vueltas'] = round($totales['vueltas'], 2);
        $totales['promedio'] = $totales['puntos'] !== null ? $totales['puntos'] / $totales['buses_con_puntos'] : null;

        $semana = [];
        foreach (self::DIAS_SEMANA as $n => $nombre)
            $semana[$n] = ['nombre' => $nombre,
                'promedio' => isset($promedios[$n]) ? $this->promedio($promedios[$n]) : null];

        return [
            'mes' => $mes,
            'titulo' => CajaComunService::nombreMes($mes) . ' ' . substr($mes, 0, 4),
            'dias' => $dias,
            'semana' => $semana,
            'totales' => $totales,
        ];
    }

    private function promedio(array $valores)
    {
        return array_sum($valores) / count($valores);
    }
}
