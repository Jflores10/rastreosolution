<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Unidad;
use Validator;
use App\Recorrido;
use App\Despacho;
use Carbon\Carbon;
use MongoDB\BSON\ObjectID;
use App\User;
use App\Services\LocationIqReverseGeocodeService;
use App\Services\CajaComunService;
class UnidadApiController extends Controller
{
    public function index(Request $request)
    {
    	set_time_limit(0);  
		$validator = Validator::make($request->all(), [
			'usuario_id' => 'required',
			'cooperativa_id'=>'required'
		]);
		
		$user_id=$request->input('usuario_id');
		$cooperativa_id=$request->input('cooperativa_id');
    	$user = User::findOrFail(trim($user_id));
		if($user->estado=='A'){
			$tipo = $user->tipo_usuario->valor;
			$desde = Carbon::createFromFormat('Y-m-d H:i:s', date('Y-m-d 00:00:00'));
			$hasta = Carbon::createFromFormat('Y-m-d H:i:s', date('Y-m-d 23:59:59'));
				
			
			if ($tipo == '1')
				$unidades = Unidad::with('cooperativa', 'tipo_unidad')->where('estado','A')->get();
			else if ($tipo == '4')
				$unidades = Unidad::with('cooperativa', 'tipo_unidad')->where('estado','A')->whereIn('_id', $user->unidades_pertenecientes)->get();
			// else 
			// 	$unidades = Unidad::with('cooperativa', 'tipo_unidad')->where('estado','A')->where('cooperativa_id',trim($cooperativa_id))->get();
			
			$rutaunidad=array();
			$array = array();
			foreach($unidades as $unidad)
			{
				$ruta_actual=Despacho::orderBy('fecha', 'asc')->where('estado','P')->where('unidad_id',$unidad['_id'])
						->where('fecha','>=',$desde)
						->where('fecha','<=',$hasta)->first();
						
				$ruta='';
				$ruta_fecha='';
				$ruta_conductor='';

				if(isset($ruta_actual)){
					$ruta=$ruta_actual->ruta->descripcion;
					$ruta_fecha=$ruta_actual->fecha;
					date_add($ruta_fecha, date_interval_create_from_date_string('5 hours'));
					$ruta_fecha=$ruta_fecha->format('H:i');
					$ruta_conductor=$ruta_actual->conductor->nombre_mostrar;
				}
				array_push($rutaunidad,["unidad_id"=>$unidad["_id"],"ruta_actual"=>$ruta,"ruta_fecha"=>$ruta_fecha,"ruta_conductor"=>$ruta_conductor]);
			}

			return response()->json(['unidades' => $unidades,'rutasUnidad'=>$rutaunidad]);
		}else{
			abort(500);
		}
    	// return response()->json($unidades);
	}
	
    public function obtenerHistorial(Request $request, $id)
    {
    	$validator = Validator::make($request->all(), [
    		'desde' => 'required|date',
    		'hasta' => 'required|date|after:desde'
    	]);
    	if ($validator->fails())
    		return response()->json(['error' => true, 'messages' => $validator->errors()]);
    	else 
    	{
    		$unidadId = new ObjectID($id);
    		$desde = new Carbon($request->input('desde'));
    		$hasta = new Carbon($request->input('hasta'));
    		$desde->addHours(5);
    		$hasta->addHours(5);
    		$hasta = new Carbon($request->input('hasta'));
    		$recorridos = Recorrido::where('unidad_id', $unidadId)->where('fecha_gps', '>=', $desde)->where('fecha_gps', '<=', $hasta)->get();
    		return response()->json(['error' => false, 'recorridos' => $recorridos]);
    	}
    }

    /**
     * v2: listado de unidades con respuesta homogénea y validación explícita.
     */
    public function index_v2(Request $request)
    {
        set_time_limit(0);
        $validator = Validator::make($request->all(), [
            'usuario_id' => 'required',
            'cooperativa_id' => 'required',
        ], [
            'usuario_id.required' => 'El identificador del usuario es obligatorio.',
            'cooperativa_id.required' => 'El identificador de la cooperativa es obligatorio.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => true,
                'api_version' => 'v2',
                'messages' => $validator->errors(),
            ], 422);
        }

        $user_id = trim($request->input('usuario_id'));
        $cooperativa_id = $request->input('cooperativa_id');

        $user = User::find($user_id);
        if (!$user) {
            return response()->json([
                'error' => true,
                'api_version' => 'v2',
                'message' => 'Usuario no encontrado.',
            ], 404);
        }

        if ($user->estado !== 'A') {
            return response()->json([
                'error' => true,
                'api_version' => 'v2',
                'message' => 'Usuario inactivo.',
            ], 403);
        }

        $tipo = $user->tipo_usuario->valor;
        $desde = Carbon::createFromFormat('Y-m-d H:i:s', date('Y-m-d 00:00:00'));
        $hasta = Carbon::createFromFormat('Y-m-d H:i:s', date('Y-m-d 23:59:59'));
        $unidades = [];
        if ($tipo == '1') {
            $unidades = Unidad::with('cooperativa', 'tipo_unidad')->where('estado', 'A')->get();
        } elseif ($tipo == '4') {
            $unidades_pertenecientes = is_array($user->unidades_pertenecientes) ? $user->unidades_pertenecientes : [];
            $unidades = Unidad::with('cooperativa', 'tipo_unidad')->where('estado', 'A')
                ->whereIn('_id', $unidades_pertenecientes)->get();
        } else {
            return response()->json([
                'error' => true,
                'api_version' => 'v2',
                'message' => 'Tipo de usuario no permitido para este recurso.',
            ], 403);
        }

        // Despacho pendiente de hoy por unidad: UNA sola consulta para todas las unidades
        // (antes era una por unidad, más otra por su ruta y otra por su conductor).
        // Ordenado por fecha ascendente, se queda el primero de cada unidad, igual que el
        // `orderBy('fecha','asc')->first()` que se hacía por unidad.
        $unidadIds = array();
        foreach ($unidades as $unidad) {
            $unidadIds[] = $unidad['_id'];
        }
        $despachoPorUnidad = array();
        if (!empty($unidadIds)) {
            $despachos = Despacho::with('ruta', 'conductor')
                ->where('estado', 'P')
                ->whereIn('unidad_id', $unidadIds)
                ->where('fecha', '>=', $desde)
                ->where('fecha', '<=', $hasta)
                ->orderBy('fecha', 'asc')
                ->get();
            foreach ($despachos as $despacho) {
                $clave = (string) $despacho->unidad_id;
                if (!isset($despachoPorUnidad[$clave])) {
                    $despachoPorUnidad[$clave] = $despacho;
                }
            }
        }

        $rutaunidad = array();
        $geoService = app(LocationIqReverseGeocodeService::class);
        foreach ($unidades as $unidad) {
            // Direcciones en tiempo real: la ya guardada en geocache para la posición
            // actual (sin llamar a LocationIQ), para que la app la muestre al abrir.
            if ($unidad->cooperativa && $unidad->cooperativa->direcciones_tiempo_real === true
                && is_numeric($unidad->latitud) && is_numeric($unidad->longitud)) {
                $unidad->setAttribute('direccion_texto', $geoService->direccionExactaCacheada($unidad->latitud, $unidad->longitud));
            }

            $clave = (string) $unidad['_id'];
            $ruta_actual = isset($despachoPorUnidad[$clave]) ? $despachoPorUnidad[$clave] : null;

            $ruta = '';
            $ruta_fecha = '';
            $ruta_conductor = '';

            if (isset($ruta_actual)) {
                $ruta = $ruta_actual->ruta ? $ruta_actual->ruta->descripcion : '';
                $ruta_fecha = $ruta_actual->fecha;
                date_add($ruta_fecha, date_interval_create_from_date_string('5 hours'));
                $ruta_fecha = $ruta_fecha->format('H:i');
                $ruta_conductor = $ruta_actual->conductor ? $ruta_actual->conductor->nombre_mostrar : '';
            }
            $rutaunidad[] = array(
                'unidad_id' => $unidad['_id'],
                'ruta_actual' => $ruta,
                'ruta_fecha' => $ruta_fecha,
                'ruta_conductor' => $ruta_conductor,
            );
        }

        return response()->json([
            'error' => false,
            'api_version' => 'v2',
            'unidades' => $unidades,
            'rutasUnidad' => $rutaunidad,
        ], 200);
    }

    /**
     * v2: Inicial, Final y Puntos de hoy por sensor (mismo cálculo que Caja Común), solo para
     * unidades de cooperativas con "Registrar contador manual al crear despachos".
     * Solo las unidades pedidas en `unidad_ids` (máx. 20) que el usuario puede ver
     * (mismas reglas que index_v2 según el tipo de usuario).
     */
    public function cajaComunHoy_v2(Request $request)
    {
        set_time_limit(0);
        $validator = Validator::make($request->all(), [
            'usuario_id' => 'required',
        ], [
            'usuario_id.required' => 'El identificador del usuario es obligatorio.',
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

        // Solo las unidades que la app muestra (`unidad_ids`): el cálculo consulta `recorridos`
        // por unidad y sensor, y hacerlo para todas las unidades del usuario es muy pesado.
        $pedidas = $request->input('unidad_ids', []);
        if (is_string($pedidas)) {
            $pedidas = explode(',', $pedidas);
        }
        $pedidas = is_array($pedidas) ? array_values(array_filter(array_map('trim', $pedidas), 'strlen')) : [];
        if (empty($pedidas)) {
            return response()->json(['error' => false, 'api_version' => 'v2',
                'dia' => Carbon::now('America/Guayaquil')->format('Y-m-d'), 'unidades' => []], 200);
        }
        $pedidas = array_slice($pedidas, 0, 20);

        $tipo = $user->tipo_usuario->valor;
        if ($tipo == '1') {
            $permitidas = $pedidas;
        } elseif ($tipo == '4') {
            $pertenecientes = is_array($user->unidades_pertenecientes) ? array_map('strval', $user->unidades_pertenecientes) : [];
            $permitidas = array_values(array_intersect($pedidas, $pertenecientes));
        } else {
            return response()->json(['error' => true, 'api_version' => 'v2', 'message' => 'Tipo de usuario no permitido para este recurso.'], 403);
        }
        $unidades = empty($permitidas)
            ? collect()
            : Unidad::with('cooperativa')->where('estado', 'A')->whereIn('_id', $permitidas)->get();

        // Solo cooperativas con contador manual (las demás no usan Caja Común).
        $conManual = $unidades->filter(function ($unidad) {
            return $unidad->cooperativa && $unidad->cooperativa->contador_manual === true;
        });

        // Día de hoy en Ecuador, la misma escala de días que Caja Común.
        $dia = Carbon::now('America/Guayaquil')->format('Y-m-d');
        $resumen = app(CajaComunService::class)->resumenDia($conManual, $dia);

        $filas = [];
        foreach ($resumen as $uid => $valores) {
            $filas[] = array_merge(['unidad_id' => $uid], $valores);
        }

        return response()->json([
            'error' => false,
            'api_version' => 'v2',
            'dia' => $dia,
            'unidades' => $filas,
        ], 200);
    }

    /**
     * v2: historial corrigiendo zona horaria (sin reasignar $hasta tras addHours).
     */
    public function obtenerHistorial_v2(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'desde' => 'required|date',
            'hasta' => 'required|date|after:desde',
        ], [
            'desde.required' => 'La fecha de inicio es obligatoria.',
            'desde.date' => 'La fecha de inicio no tiene un formato válido.',
            'hasta.required' => 'La fecha de fin es obligatoria.',
            'hasta.date' => 'La fecha de fin no tiene un formato válido.',
            'hasta.after' => 'La fecha de fin debe ser posterior a la fecha de inicio.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => true,
                'api_version' => 'v2',
                'messages' => $validator->errors(),
            ], 422);
        }

        try {
            $unidadId = new ObjectID($id);
        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'api_version' => 'v2',
                'message' => 'Identificador de unidad inválido.',
            ], 400);
        }

        $desde = (new Carbon($request->input('desde')))->copy()->addHours(5);
        $hasta = (new Carbon($request->input('hasta')))->copy()->addHours(5);

        $recorridos = Recorrido::where('unidad_id', $unidadId)
            ->where('fecha_gps', '>=', $desde)
            ->where('fecha_gps', '<=', $hasta)
            ->get();

        return response()->json([
            'error' => false,
            'api_version' => 'v2',
            'recorridos' => $recorridos,
        ], 200);
    }

    /**
     * v2: actualiza el campo vigilante de la unidad ('on' u 'off').
     * Cuerpo JSON: _id (identificador de la unidad), vigilante (on|off).
     */
    public function actualizarVigilante_v2(Request $request)
    {
        $validator = Validator::make($request->all(), array(
            '_id' => 'required',
            'vigilante' => 'required|in:on,off',
        ), array(
            '_id.required' => 'El identificador de la unidad es obligatorio.',
            'vigilante.required' => 'El valor de vigilante es obligatorio.',
            'vigilante.in' => 'vigilante debe ser on u off.',
        ));

        if ($validator->fails()) {
            return response()->json(array(
                'error' => true,
                'api_version' => 'v2',
                'messages' => $validator->errors(),
            ), 422);
        }

        $unidad = Unidad::find($request->input('_id'));
        if (!$unidad) {
            return response()->json(array(
                'error' => true,
                'api_version' => 'v2',
                'message' => 'Unidad no encontrada.',
            ), 404);
        }

        $unidad->vigilante = $request->input('vigilante');
        $unidad->save();

        return response()->json(array(
            'error' => false,
            'api_version' => 'v2',
            'unidad' => $unidad,
        ), 200);
    }

    /**
     * v2: dirección en texto de la posición actual de una unidad (LocationIQ con el punto
     * exacto del GPS y caché geocache de ~11 m). Solo para unidades cuya cooperativa
     * tiene activo "Mostrar direcciones en tiempo real".
     * Cuerpo JSON: _id (unidad), latitud, longitud.
     */
    public function direccion_v2(Request $request)
    {
        $validator = Validator::make($request->all(), array(
            '_id' => 'required',
            'latitud' => 'required|numeric',
            'longitud' => 'required|numeric',
        ), array(
            '_id.required' => 'El identificador de la unidad es obligatorio.',
            'latitud.required' => 'La latitud es obligatoria.',
            'longitud.required' => 'La longitud es obligatoria.',
        ));

        if ($validator->fails()) {
            return response()->json(array(
                'error' => true,
                'api_version' => 'v2',
                'messages' => $validator->errors(),
            ), 422);
        }

        $unidad = Unidad::with('cooperativa')->find($request->input('_id'));
        if (!$unidad) {
            return response()->json(array(
                'error' => true,
                'api_version' => 'v2',
                'message' => 'Unidad no encontrada.',
            ), 404);
        }

        if (!$unidad->cooperativa || $unidad->cooperativa->direcciones_tiempo_real !== true) {
            return response()->json(array(
                'error' => true,
                'api_version' => 'v2',
                'message' => 'Direcciones en tiempo real no activas para esta cooperativa.',
            ), 403);
        }

        $direccion = app(LocationIqReverseGeocodeService::class)
            ->reverseDireccionExacta($request->input('latitud'), $request->input('longitud'));

        // LocationIQ no respondió (límite 429, timeout, sin datos): la app reintenta.
        if ($direccion === null) {
            return response()->json(array(
                'error' => true,
                'api_version' => 'v2',
                'message' => 'Dirección no disponible por el momento.',
            ), 503);
        }

        return response()->json(array(
            'error' => false,
            'api_version' => 'v2',
            'direccion' => $direccion,
        ), 200);
    }
}
