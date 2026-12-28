<?php

namespace App\Http\Controllers\Concerns;

use App\Conductor;
use App\Grupo;
use App\Unidad;

/**
 * Conductores, grupos y unidades de los filtros de Caja Común y Control de Producción.
 */
trait FiltraUnidadesCajaComun
{
    private function conductores($cooperativa)
    {
        return Conductor::where('cooperativa_id', (string) $cooperativa->_id)->where('estado', 'A')
            ->orderBy('nombre', 'asc')->get(['_id', 'nombre']);
    }

    /** Grupos activos; vacío si la cooperativa no maneja grupos. */
    private function grupos($cooperativa)
    {
        if ($cooperativa->maneja_grupos !== true)
            return collect();
        return Grupo::where('cooperativa_id', (string) $cooperativa->_id)->where('estado', 'A')
            ->orderBy('orden', 'asc')->orderBy('nombre', 'asc')->get();
    }

    /** Todas las unidades de la cooperativa (también inactivas, por el histórico); tipos 4 y 5, solo las suyas. */
    private function unidadesPermitidas($cooperativa, $user, $tipo)
    {
        $query = Unidad::where('cooperativa_id', (string) $cooperativa->_id);
        if ($tipo == 4 || $tipo == 5)
            $query->whereIn('_id', (array) $user->unidades_pertenecientes);
        return $query->orderBy('descripcion', 'asc')->get(['_id', 'descripcion', 'placa', 'grupo_id', 'estado',
            'contador_total_sensor_2', 'contador_total_sensor_3']);
    }

    private function filtrarUnidades($unidades, $grupos, array $filtros)
    {
        $activos = $grupos->map(function ($g) { return (string) $g->_id; })->all();
        return $unidades->filter(function ($unidad) use ($filtros, $activos) {
            if (count($filtros['unidades']) && !in_array((string) $unidad->_id, $filtros['unidades'], true))
                return false;
            if (!count($activos) || $filtros['grupo'] === '')
                return true;
            if ($filtros['grupo'] === 'SIN')
                return !in_array((string) $unidad->grupo_id, $activos, true);
            return (string) $unidad->grupo_id === $filtros['grupo'];
        });
    }
}
