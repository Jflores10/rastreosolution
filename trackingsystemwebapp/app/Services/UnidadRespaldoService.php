<?php

namespace App\Services;

use App\Unidad;
use MongoDB\BSON\UTCDateTime;

/**
 * Unidades de respaldo: una unidad marcada como "respaldo" presta su equipo GPS a otra
 * unidad (la "real") cuando el equipo de esta se daña.
 *
 * El parseador identifica la unidad de cada trama por su IMEI ({imei, estado: 'A'}), así
 * que vincular es intercambiar IMEI:
 *  - la unidad real toma el IMEI del equipo de respaldo: todo lo que envía ese equipo
 *    (posiciones, recorridos, contadores, fotos, alertas) se guarda con la unidad real;
 *  - la unidad de respaldo queda con un IMEI que no coincide con ningún equipo;
 *  - el equipo dañado de la unidad real deja de asociarse a cualquier unidad.
 * Desvincular restaura los IMEI originales (imei_propio) de las dos unidades.
 *
 * Al cambiar de equipo, los contadores y el odómetro del equipo nuevo no tienen relación con
 * los del anterior: se re-basan para que el contador diario y el km diario de la unidad sigan
 * sumando desde lo que llevaban en el día, sin saltos.
 */
class UnidadRespaldoService
{
    const PREFIJO_IMEI = 'VINCULADA:';
    const SUFIJOS_SENSOR = ['', '_sensor_2', '_sensor_3'];

    /** Unidades a las que se puede vincular la unidad de respaldo. */
    public function vinculables(Unidad $respaldo)
    {
        return Unidad::where('cooperativa_id', $respaldo->cooperativa_id)
            ->permitida()
            ->where('estado', 'A')
            ->where('respaldo', '!=', true)
            ->whereNull('respaldada_por')
            ->orderBy('descripcion')
            ->get(['_id', 'descripcion', 'placa']);
    }

    /** @return string|null mensaje de error */
    public function vincular(Unidad $respaldo, Unidad $real)
    {
        if ($respaldo->respaldo !== true)
            return 'La unidad ' . $respaldo->descripcion . ' no es de respaldo.';
        if (!empty($respaldo->vinculada_a))
            return 'La unidad de respaldo ya está vinculada a ' . $respaldo->vinculada_a_descripcion . '. Desvincúlela primero.';
        if (empty($respaldo->imei))
            return 'La unidad de respaldo no tiene IMEI.';
        if ($real->respaldo === true)
            return 'No se puede vincular con otra unidad de respaldo.';
        if ((string) $real->_id === (string) $respaldo->_id)
            return 'Seleccione otra unidad.';
        if ((string) $real->cooperativa_id !== (string) $respaldo->cooperativa_id)
            return 'Las unidades deben ser de la misma cooperativa.';
        if ($real->estado !== 'A')
            return 'La unidad ' . $real->descripcion . ' no está activa.';
        if (!empty($real->respaldada_por))
            return 'La unidad ' . $real->descripcion . ' ya usa la unidad de respaldo ' . $real->respaldada_por_descripcion . '.';

        $imeiRespaldo = $respaldo->imei;
        $lecturasRespaldo = $this->lecturas($respaldo);
        $ahora = new UTCDateTime(time() * 1000);

        // Primero se libera el IMEI de respaldo y luego lo toma la real: nunca hay dos unidades con él.
        Unidad::where('_id', $respaldo->_id)->update([
            'imei' => self::PREFIJO_IMEI . $imeiRespaldo,
            'imei_propio' => $imeiRespaldo,
            'vinculada_a' => (string) $real->_id,
            'vinculada_a_descripcion' => $real->descripcion,
            'fecha_vinculo' => $ahora,
        ]);
        Unidad::where('_id', $real->_id)->update(array_merge([
            'imei' => $imeiRespaldo,
            'imei_propio' => $real->imei,
            'respaldada_por' => (string) $respaldo->_id,
            'respaldada_por_descripcion' => $respaldo->descripcion,
            'equipo_propio' => $this->lecturas($real),
            'fecha_vinculo' => $ahora,
        ], $this->rebasar($real, $lecturasRespaldo)));

        return null;
    }

    /** @return string|null mensaje de error */
    public function desvincular(Unidad $respaldo)
    {
        if (empty($respaldo->vinculada_a))
            return 'La unidad de respaldo no está vinculada.';

        $real = Unidad::find($respaldo->vinculada_a);
        // Lecturas actuales del equipo de respaldo: mientras estuvo vinculado las guardó la real.
        $lecturasRespaldo = $real != null ? $this->lecturas($real) : [];

        if ($real != null && (string) $real->respaldada_por === (string) $respaldo->_id) {
            $equipoPropio = is_array($real->equipo_propio) ? $real->equipo_propio : [];
            Unidad::where('_id', $real->_id)->update(array_merge(
                ['imei' => $real->imei_propio],
                $this->rebasar($real, $equipoPropio)
            ));
            Unidad::where('_id', $real->_id)->drop([
                'imei_propio', 'respaldada_por', 'respaldada_por_descripcion', 'equipo_propio', 'fecha_vinculo'
            ]);
        }

        $respaldo = Unidad::find($respaldo->_id);
        Unidad::where('_id', $respaldo->_id)->update(array_merge(
            ['imei' => $respaldo->imei_propio],
            $this->rebasar($respaldo, $lecturasRespaldo)
        ));
        Unidad::where('_id', $respaldo->_id)->drop([
            'imei_propio', 'vinculada_a', 'vinculada_a_descripcion', 'fecha_vinculo'
        ]);

        return null;
    }

    /** IMEI del equipo propio de la unidad (sin el intercambio del vínculo). */
    public static function imeiPropio(Unidad $unidad)
    {
        return !empty($unidad->imei_propio) ? $unidad->imei_propio : $unidad->imei;
    }

    /** ¿Algún equipo de otra unidad usa este IMEI (incluidos los IMEI guardados por un vínculo)? */
    public static function imeiEnUso($imei, $exceptoId = null)
    {
        $q = Unidad::where(function ($q) use ($imei) {
            $q->where('imei', $imei)->orWhere('imei_propio', $imei);
        });
        if ($exceptoId !== null)
            $q->where('_id', '!=', $exceptoId);
        return $q->exists();
    }

    /** Últimas lecturas del equipo que hoy envía datos a esta unidad. */
    private function lecturas(Unidad $unidad)
    {
        $a = $unidad->getAttributes();
        $l = [];
        foreach (self::SUFIJOS_SENSOR as $s)
            $l['contador_total' . $s] = isset($a['contador_total' . $s]) ? (int) $a['contador_total' . $s] : null;
        $l['odometro'] = isset($a['odometro']) ? (float) $a['odometro'] : null;
        return $l;
    }

    /**
     * Campos para que la unidad siga contando con otro equipo cuyas últimas lecturas son $lecturas.
     * Contador (parseador): diario = base + (lectura - inicial). Con inicial = lectura actual del
     * equipo nuevo y base = diario de hoy, el diario continúa desde lo que llevaba.
     * Km diario: km = odometro - odometro_inicio_dia; se mueve el inicio para conservar el km de hoy.
     */
    private function rebasar(Unidad $unidad, array $lecturas)
    {
        $a = $unidad->getAttributes();
        $set = [];
        foreach (self::SUFIJOS_SENSOR as $s) {
            $lectura = isset($lecturas['contador_total' . $s]) ? $lecturas['contador_total' . $s] : null;
            if ($lectura === null)
                continue;
            $set['contador_total' . $s] = (int) $lectura;
            $set['contador_inicial' . $s] = (int) $lectura;
            $set['contador_diario_base' . $s] = isset($a['contador_diario' . $s]) ? (int) $a['contador_diario' . $s] : 0;
        }

        $odometro = isset($lecturas['odometro']) ? $lecturas['odometro'] : null;
        if ($odometro !== null) {
            $set['odometro'] = (float) $odometro;
            $esHoy = isset($a['fecha_km_diario']) && $a['fecha_km_diario'] === Unidad::fechaHoyKmDiario();
            if ($esHoy) {
                $km = isset($a['km_diario']) ? (float) $a['km_diario'] : 0;
                $set['odometro_inicio_dia'] = (float) $odometro - $km;
            }
        }
        return $set;
    }
}
