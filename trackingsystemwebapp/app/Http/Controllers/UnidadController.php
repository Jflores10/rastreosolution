<?php

namespace App\Http\Controllers;
use App\TipoUnidad;
use App\Unidad;
use Illuminate\Http\Request;
use App\Http\Requests;
use App\Http\Response;
use App\TipoUsuario;
use App\Recorrido;
use Auth;
use MongoDB\BSON\ObjectID;
use phpDocumentor\Reflection\Types\Object_;
use Validator;
use App\Cooperativa;
use App\Services\TramasUnidadService;
use App\Services\UnidadRespaldoService;
use Excel;

class UnidadController extends Controller
{
    public function cargarPorCooperativa($cooperativa) {
        $user = Auth::user();
        return response()->json(Unidad::orderBy('descripcion')->where('cooperativa_id', 
        $cooperativa)->permitida($user->cooperativa_id)->activa()->get());
    }
    public function index(Request $request)
    {
        $unidades = Unidad::permitida()->orderBy('placa')->paginate(10);
        $user = $request->user();
        return view('panel.lista-unidades', [
            'cooperativas' => Cooperativa::permitida()->orderBy('descripcion')->get(),
            'unidades' => $unidades,
            'tipos_unidades'=>TipoUnidad::orderBy('descripcion', 'asc')->where('estado','A')->get(),
            'tipo_usuario_valor' => $user->tipo_usuario->valor,
            'id_cooperativa' => $user->cooperativa_id
        ]);
    }


    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'imei' => 'required|unique:unidads',
            'placa' => 'required|unique:unidads',
            'descripcion' => 'required|max:255',
            'cooperativa_id' => 'required',
            'tipo_unidad_id' => 'required',
            'marca' => 'required|max:100',
            'modelo' => 'required|max:100',
            'serie' => 'required|max:25',
            'motor' => 'required|max:25',
            'email_alarma' => 'required|email',
            'atm' => 'required',
            'velocidad' => 'nullable|numeric',
            'tipo_in1' => 'nullable|in:bp,p'
        ]);
        if ($validator->fails())
            return response()->json(['error' => true, 'messages' => $validator->errors()]);
        else if (UnidadRespaldoService::imeiEnUso($request->input('imei')))
            return response()->json(['error' => true, 'messages' => ['imei' => ['El IMEI ya está en uso por otra unidad.']]]);
        else
        {
            $unidad = Unidad::create([
                'placa' => $request->input('placa'),
                'imei' => $request->input('imei'),
                'descripcion' => $request->input('descripcion'),
                'cooperativa_id' => $request->input('cooperativa_id'),
                'tipo_unidad_id' => $request->input('tipo_unidad_id'),
                'marca' => $request->input('marca'),
                'modelo' => $request->input('modelo'),
                'serie' => $request->input('serie'),
                'motor' => $request->input('motor'),
                'email_alarma' => $request->input('email_alarma'),
                'sistema_energizado' => (($request->input('sistema_energizado'))=="true")?true:false,
                'contador_cero_manual' => (($request->input('contador_cero_manual'))=="true")?true:false,
                'desconexion_sistema' =>(($request->input('desconexion_sistema'))=="true")?true:false,
                'control_velocidad' =>(($request->input('control_velocidad'))=="true")?true:false,
                'climatizada' =>(($request->input('climatizada'))=="true")?true:false,
                'rampa' =>(($request->input('rampa'))=="true")?true:false,
                'respaldo' =>(($request->input('respaldo'))=="true")?true:false,
                'estado' =>$request->input('estado'),
                'velocidad_actual'=>0,
                'contador_total'=>0,
                'contador_diario'=>0,
                'creador_id' => Auth::user()->_id,
                'modificador_id' => Auth::user()->_id,
                'atm' => ($request->input('atm') == 'true')?'S':'N',
                'velocidad' => $request->input('velocidad'),
                'tipo_in1' => ($request->input('tipo_in1') !== null && $request->input('tipo_in1') !== '') ? $request->input('tipo_in1') : ''
            ]);
            return response()->json(['error' => false, 'unidad' => $request->all()]);
        }
    }

    public function show($id)
    {
        $unidad = Unidad::findOrFail($id);
        return response()->json($unidad);
    }

    public function getRecorrido($id)
    {
        $unidad = Unidad::findOrFail($id);

        if($unidad->fecha_gps!=null && $unidad->fecha!=null)
        {
            $f_gps=$unidad["fecha_gps"]->toDateTime();
            $f_servidor=$unidad["fecha"]->toDateTime();
            date_sub($f_gps, date_interval_create_from_date_string('10 hours'));
            date_sub($f_servidor, date_interval_create_from_date_string('5 hours'));
            $unidad["fecha"]=$f_servidor->format('d-m-Y H:i');
            $unidad["fecha_gps"]=$f_gps->format('d-m-Y H:i');
            $recorrido = Recorrido::orderBy('fecha_gps', 'desc')->where('tipo', 
            		'GTFRI')->where('unidad_id', new ObjectID($id))->take(3)->get();
            $unidad["recorridos"] = $recorrido;
        }

        return response()->json($unidad);
    }

    public function update(Request $request, $id)
    {
        $unidad = Unidad::findOrFail($id);

        // Con un vínculo de respaldo activo, `imei` es el intercambiado: el formulario trabaja con el propio.
        $imeiPropio = UnidadRespaldoService::imeiPropio($unidad);
        $vinculada = !empty($unidad->imei_propio);
        if($request->input('imei')==$imeiPropio)
            $validator = Validator::make($request->all(), [
                'imei' => 'required',
                'placa' => 'required',
                'descripcion' => 'required|max:255',
                'cooperativa_id' => 'required',
                'marca' => 'required|max:100',
                'modelo' => 'required|max:100',
                'serie' => 'required|max:50',
                'motor' => 'required|max:50',
                'tipo_unidad_id' => 'required',
                'email_alarma' => 'required|email',
                'velocidad' => 'nullable|numeric',
                'tipo_in1' => 'nullable|in:bp,p'
            ]);
        else
            $validator = Validator::make($request->all(), [
                'imei' => 'required|unique:unidads',
                'placa' => 'required',
                'descripcion' => 'required|max:255',
                'cooperativa_id' => 'required',
                'marca' => 'required|max:100',
                'modelo' => 'required|max:100',
                'serie' => 'required|max:50',
                'motor' => 'required|max:50',
                'tipo_unidad_id' => 'required',
                'email_alarma' => 'required|email',
                'velocidad' => 'nullable|numeric',
                'tipo_in1' => 'nullable|in:bp,p'
            ]);

        if ($validator->fails())
            return response()->json(['error' => true, 'messages' => $validator->errors()]);
        else if ($request->input('imei') != $imeiPropio && UnidadRespaldoService::imeiEnUso($request->input('imei'), $unidad->_id))
            return response()->json(['error' => true, 'messages' => ['imei' => ['El IMEI ya está en uso por otra unidad.']]]);
        else if ($vinculada && $request->input('imei') != $imeiPropio)
            return response()->json(['error' => true, 'messages' => ['imei' => ['La unidad está vinculada con una unidad de respaldo: desvincúlela antes de cambiar el IMEI.']]]);
        else if ($request->exists('respaldo') && ($request->input('respaldo') == 'true') !== ($unidad->respaldo === true)
            && (!empty($unidad->vinculada_a) || !empty($unidad->respaldada_por)))
            return response()->json(['error' => true, 'messages' => ['respaldo' => ['La unidad tiene un vínculo de respaldo activo: desvincúlela antes de cambiar esta opción.']]]);
        else
        {
            if (!$vinculada)
                $unidad->imei = $request->input('imei');
            // Un navegador con el unidad.js anterior en caché no envía el campo: no se toca.
            if ($request->exists('respaldo'))
                $unidad->respaldo = $request->input('respaldo') == 'true';
            $unidad->placa = $request->input('placa');
            $unidad->descripcion = $request->input('descripcion');
            // Los grupos son por cooperativa: al cambiar de cooperativa la unidad sale de su grupo
            if ((string) $unidad->cooperativa_id !== (string) $request->input('cooperativa_id') && $unidad->grupo_id)
                $unidad->unset('grupo_id');
            $unidad->cooperativa_id = $request->input('cooperativa_id');
            $unidad->tipo_unidad_id = $request->input('tipo_unidad_id');
            $unidad->marca = $request->input('marca');
            $unidad->modelo = $request->input('modelo');
            $unidad->serie = $request->input('serie');
            $unidad->motor = $request->input('motor');
            $unidad->email_alarma = $request->input('email_alarma');
            $unidad->sistema_energizado = ((($request->input('sistema_energizado'))=="true")?true:false);
            $unidad->contador_cero_manual = ((($request->input('contador_cero_manual'))=="true")?true:false);
            $unidad->desconexion_sistema = ((($request->input('desconexion_sistema'))=="true")?true:false);
            $unidad->modificador_id = Auth::user()->_id;
            $unidad->control_velocidad= ((($request->input('control_velocidad'))=="true")?true:false);
            $unidad->climatizada= ((($request->input('climatizada'))=="true")?true:false);
            $unidad->rampa= ((($request->input('rampa'))=="true")?true:false);
            $unidad->atm = ($request->input('atm') == 'true')?'S':'N';
            $unidad->velocidad = $request->input('velocidad');
            $tipoIn1 = $request->input('tipo_in1');
            $unidad->tipo_in1 = ($tipoIn1 !== null && $tipoIn1 !== '') ? $tipoIn1 : '';
            $unidad->save();
            return response()->json(['error' => false, 'unidad' => $unidad]);
        }
    }

    /** Tramas recibidas de una unidad por rango de fecha/hora y tipo (homev2, solo Distribuidor). */
    public function tramas(Request $request, TramasUnidadService $servicio, $id)
    {
        return $this->consultarTramas($request, $servicio, $id, TramasUnidadService::LIMITE, function ($unidad, $resultado) {
            return response()->json(['error' => false, 'imei' => (string) $unidad->imei] + $resultado);
        });
    }

    /** Excel con todas las tramas de los filtros (hasta LIMITE_EXCEL, las más recientes). */
    public function tramasExcel(Request $request, TramasUnidadService $servicio, $id)
    {
        set_time_limit(0);
        ini_set('memory_limit', '1024M');
        return $this->consultarTramas($request, $servicio, $id, TramasUnidadService::LIMITE_EXCEL, function ($unidad, $resultado) use ($servicio) {
            if (count($resultado['tramas']) === 0)
                return response()->json(['error' => true, 'message' => 'No hay tramas para exportar con estos filtros.'], 422);
            $nombre = 'Tramas_' . trim(preg_replace('/[^A-Za-z0-9]+/', '_', $unidad->descripcion), '_') . '_' . date('Y-m-d_His') . '.xlsx';
            return response($servicio->excel($resultado['tramas']), 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="' . $nombre . '"',
                'X-Tramas-Total' => count($resultado['tramas']),
                'X-Tramas-Hay-Mas' => $resultado['hay_mas'] ? '1' : '0',
            ]);
        });
    }

    /** Valida permisos y filtros, busca las tramas y arma la respuesta con $responder($unidad, $resultado). */
    private function consultarTramas(Request $request, TramasUnidadService $servicio, $id, $limite, $responder)
    {
        if (Auth::user()->tipo_usuario->valor != 1)
            return response()->json(['error' => true, 'message' => 'No posee permisos para ver las tramas.'], 403);
        $unidad = Unidad::where('_id', $id)->permitida()->firstOrFail();

        $texto = function ($campo) use ($request) {
            $valor = $request->input($campo, '');
            return is_string($valor) ? trim($valor) : '';
        };
        $desde = $servicio->fecha($texto('desde'));
        $hasta = $servicio->fecha($texto('hasta'));
        $error = null;
        if ($desde === null || $hasta === null)
            $error = 'Ingrese fechas válidas.';
        elseif ($desde->gt($hasta))
            $error = 'La fecha desde no puede ser mayor que la fecha hasta.';
        elseif ($texto('tipo') !== '' && !isset(TramasUnidadService::TIPOS[$texto('tipo')]))
            $error = 'Tipo de trama no válido.';
        elseif (mb_strlen($texto('contenido')) > 200)
            $error = 'El texto a buscar no puede superar 200 caracteres.';
        elseif ($texto('antes') !== '' && !preg_match('/^[0-9a-f]{24}$/', $texto('antes')))
            $error = 'Página no válida.';
        if ($error !== null)
            return response()->json(['error' => true, 'message' => $error], 422);
        if (empty($unidad->imei))
            return response()->json(['error' => true, 'message' => 'La unidad no tiene IMEI.'], 422);

        try {
            $resultado = $servicio->buscar((string) $unidad->imei, $desde, $hasta, $texto('tipo'), $texto('contenido'), $texto('antes'), $limite);
        } catch (\MongoDB\Driver\Exception\RuntimeException $e) {
            if ($e->getCode() !== 50) // 50 = MaxTimeMSExpired
                throw $e;
            return response()->json(['error' => true, 'message' => 'La consulta tardó demasiado. Reduzca el rango de fechas.'], 422);
        }
        return $responder($unidad, $resultado);
    }

    /** Estado del vínculo de una unidad de respaldo y unidades con las que se puede vincular. */
    public function respaldo(UnidadRespaldoService $servicio, $id)
    {
        $respaldo = Unidad::where('_id', $id)->permitida()->firstOrFail();
        return response()->json([
            'unidad' => [
                '_id' => (string) $respaldo->_id,
                'descripcion' => $respaldo->descripcion,
                'respaldo' => $respaldo->respaldo === true,
                'vinculada_a' => $respaldo->vinculada_a,
                'vinculada_a_descripcion' => $respaldo->vinculada_a_descripcion,
            ],
            'vinculables' => $respaldo->respaldo === true && empty($respaldo->vinculada_a)
                ? $servicio->vinculables($respaldo) : [],
        ]);
    }

    public function vincular(Request $request, UnidadRespaldoService $servicio, $id)
    {
        $respaldo = Unidad::where('_id', $id)->permitida()->firstOrFail();
        $real = Unidad::where('_id', (string) $request->input('unidad'))->permitida()->first();
        if ($real == null)
            return response()->json(['error' => true, 'message' => 'Seleccione la unidad a vincular.']);
        $error = $servicio->vincular($respaldo, $real);
        return response()->json(['error' => $error !== null, 'message' => $error
            ?: 'Unidad de respaldo ' . $respaldo->descripcion . ' vinculada a ' . $real->descripcion . '.']);
    }

    public function desvincular(UnidadRespaldoService $servicio, $id)
    {
        $respaldo = Unidad::where('_id', $id)->permitida()->firstOrFail();
        $error = $servicio->desvincular($respaldo);
        return response()->json(['error' => $error !== null, 'message' => $error
            ?: 'Unidad de respaldo ' . $respaldo->descripcion . ' desvinculada.']);
    }

    public function destroy($id)
    {
        $unidad = Unidad::findOrFail($id);
        if($unidad->estado=="A")
           $unidad->estado="I";
        else
            $unidad->estado="A";

        $unidad->save();
        return response()->json($unidad);
    }

    public function search(Request $request)
    {
        $this->validate($request, [
            'estado' => 'required|max:1'
        ]);
        $user = $request->user();
        $unidades = Unidad::permitida($request->input('cooperativa'))->where(function ($query) use ($request) {
            $search = $request->input('search');
            if ($search != null && $search != ''){
                $query->where('descripcion', 'like', "%$search%")
                ->orWhere('placa', 'like', "%$search%")
                ->orWhere('marca', 'like', "%$search%")
                ->orWhere('modelo', 'like', "%$search%")
                ->orWhere('motor', 'like', "%$search%")
                ->orWhere('imei', 'like', "%$search%");
            }
        })->orderBy('placa', 'asc');
        if ($request->input('estado') != 'T')
            $unidades->where('estado', $request->input('estado'));
        if ($request->input('exportar') != null)
        {
            $filename = 'unidades-' . date('Y-m-d-His');
            Excel::create($filename, function ($excel) use ($unidades) {
                $excel->sheet('Lista de unidades', function ($sheet) use ($unidades){
                    $sheet->loadView('panel.unidades.excel-unidades', [
                        'unidades' => $unidades->get()
                    ]);
                });
                $excel->download();
            });
        }
        else
        {
            $unidades = $unidades->paginate(10);
            $unidades->setPath($request->fullUrl());
            return view('panel.lista-unidades', [
                'cooperativas' => Cooperativa::permitida()->orderBy('descripcion')->get(),
                'unidades' => $unidades,
                'tipos_unidades'=>TipoUnidad::orderBy('descripcion', 'asc')->where('estado','A')->get(),
                'tipo_usuario_valor' => $request->user()->tipo_usuario->valor,
                'coop' => $request->input('cooperativa'),
                'search' => $request->input('search'),
                'estado' => $request->input('estado'),
                'id_cooperativa' => $user->cooperativa_id
            ]);
        }
    }

    public function getHistorico()
    {
        return view('panel.reportes-unidades');
    }

    public function resetConteo(Request $request){
        $user = Auth::user();
        if ($user->tipo_usuario->valor == 1)
        {
            $uId=$request->input('unidad_id');
           $unidad=Unidad::findOrFail($uId);
           $unidad->contador_inicial=0;
           $unidad->contador_total=0;
           $unidad->contador_diario=0;

           $unidad->contador_inicial_sensor_2=0;
           $unidad->contador_total_sensor_2=0;
           $unidad->contador_diario_sensor_2=0;

           $unidad->contador_inicial_sensor_3=0;
           $unidad->contador_total_sensor_3=0;
           $unidad->contador_diario_sensor_3=0;

           // Acumulado del diario guardado por el parseador al reiniciarse el total (llegó al máximo).
           $unidad->contador_diario_base=0;
           $unidad->contador_diario_base_sensor_2=0;
           $unidad->contador_diario_base_sensor_3=0;

           $unidad->save();

        }

        return response()->json($user); 
    }
}
