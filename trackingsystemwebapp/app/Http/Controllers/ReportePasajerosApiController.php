<?php

namespace App\Http\Controllers;

use App\Despacho;
use App\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Validator;

/**
 * API v2 para el reporte de pasajeros de la app.
 *
 * Devuelve en UNA petición los despachos de varias unidades con solo los campos que usa el
 * reporte (fecha, contador_inicial, contador_final). Antes la app pedía `despachos/socios`
 * una vez por unidad, con unidad, conductor, ruta y puntos de control en cada despacho.
 * Mismo filtro y misma fecha que getDespachosSocios_v2 (estado distinto de I, rango con el
 * desfase de 5 horas y fecha devuelta + 5 horas).
 */
class ReportePasajerosApiController extends Controller
{
    /** Máximo de unidades por petición. */
    const MAX_UNIDADES = 500;

    public function despachos_v2(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'usuario_id' => 'required',
            'unidad_ids' => 'required|array',
            'desde' => 'required',
            'hasta' => 'required',
        ], [
            'usuario_id.required' => 'El identificador del usuario es obligatorio.',
            'unidad_ids.required' => 'Las unidades son obligatorias.',
            'unidad_ids.array' => 'Las unidades deben enviarse como lista.',
            'desde.required' => 'La fecha de inicio es obligatoria.',
            'hasta.required' => 'La fecha de fin es obligatoria.',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'error' => true,
                'api_version' => 'v2',
                'messages' => $validator->errors(),
            ], 422);
        }

        $user = User::find(trim($request->input('usuario_id')));
        if (!$user) {
            return response()->json(['error' => true, 'api_version' => 'v2', 'message' => 'Usuario no encontrado.'], 404);
        }
        if ($user->estado !== 'A') {
            return response()->json(['error' => true, 'api_version' => 'v2', 'message' => 'Usuario inactivo.'], 403);
        }

        $pedidas = array_values(array_unique(array_filter(
            array_map('trim', array_map('strval', $request->input('unidad_ids'))), 'strlen')));
        $pedidas = array_slice($pedidas, 0, self::MAX_UNIDADES);

        // Mismas reglas de acceso que index_v2: tipo 1 todas, tipo 4 solo las suyas.
        $tipo = $user->tipo_usuario->valor;
        if ($tipo == '1') {
            $unidadIds = $pedidas;
        } elseif ($tipo == '4') {
            $pertenecientes = is_array($user->unidades_pertenecientes) ? array_map('strval', $user->unidades_pertenecientes) : [];
            $unidadIds = array_values(array_intersect($pedidas, $pertenecientes));
        } else {
            return response()->json(['error' => true, 'api_version' => 'v2', 'message' => 'Tipo de usuario no permitido para este recurso.'], 403);
        }

        set_time_limit(0);

        $filas = [];
        if (!empty($unidadIds)) {
            $desde = new Carbon($request->input('desde') . '00:00:00');
            $hasta = new Carbon($request->input('hasta') . '23:59:59');
            date_sub($desde, date_interval_create_from_date_string('5 hours'));
            date_sub($hasta, date_interval_create_from_date_string('5 hours'));

            $despachos = Despacho::whereIn('unidad_id', $unidadIds)
                ->where('estado', '!=', 'I')
                ->where('fecha', '>=', $desde)->where('fecha', '<=', $hasta)
                ->get(['unidad_id', 'fecha', 'contador_inicial', 'contador_final']);

            foreach ($despachos as $despacho) {
                $fecha = $despacho->fecha;
                date_add($fecha, date_interval_create_from_date_string('5 hours'));
                $despacho->fecha = $fecha;
                // toArray(): misma forma de fecha que devuelve despachos/socios.
                $datos = $despacho->toArray();
                $filas[] = [
                    'unidad_id' => (string) $despacho->unidad_id,
                    'fecha' => $datos['fecha'],
                    'contador_inicial' => $despacho->contador_inicial,
                    'contador_final' => $despacho->contador_final,
                ];
            }
        }

        return response()->json([
            'error' => false,
            'api_version' => 'v2',
            'despachos' => $filas,
        ], 200);
    }
}
