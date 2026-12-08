<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Auth;
use App\Cooperativa;
use App\Unidad;
use App\Despacho;
use App\Trama;
use DateTime;
use App\Recorrido;
use App\Ruta;
use MongoDB\BSON\ObjectID;
use MongoDB\BSON\UTCDateTime;
use App\PuntoControl;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use App\PuntoControlAtmOficial;
use App\RutaAtmOficial;
use App\Bitacora;
use GuzzleHttp\Client;
use App\Services\LocationIqReverseGeocodeService;  
class HomeController extends Controller
{
    public function showEnLinea()
    {
        $cooperativas = Cooperativa::orderBy('descripcion', 'asc')->permitida()->where('estado', 'A')->get();
        return view('panel.reporte-linea', [
            'cooperativas' => $cooperativas
        ]);
    }

    public function poi(Request $request){
        $lat = $request->lat;
        $lng = $request->lng;
        $type = $request->type;
        $radius = 6000; // Metros

        $key = 'AIzaSyDfiiN9arSm8MnKyU4ELDSZoj9QV19bMCg'; 

        $url = "https://places.googleapis.com/v1/places:searchNearby";

        $body = [
            "includedTypes" => [$type],
            "maxResultCount" => 20,
            "locationRestriction" => [
                "circle" => [
                    "center" => [
                        "latitude" => (float)$lat,
                        "longitude" => (float)$lng
                    ],
                    "radius" => $radius
                ]
            ]
        ];

        $client = new Client();
        $resp = $client->post($url, [
            'headers' => [
                "Content-Type" => "application/json",
                "X-Goog-Api-Key" => $key,
                "X-Goog-FieldMask" => "places.displayName,places.location,places.formattedAddress"
            ],
            'json' => $body
        ]);

        return response($resp->getBody(), 200)
            ->header('Content-Type', 'application/json');   
    }

    public function osm()
    {
        $client = new Client();
        
        $query = '
        [out:json][timeout:60];
        area["ISO3166-1"="EC"]->.ecuador;
        (
          node["highway"="speed_camera"](area.ecuador);
        );
        out body;
        ';

        $res = $client->post('https://overpass-api.de/api/interpreter', [
            'body' => $query
        ]);

        $json = json_decode($res->getBody(), true);

        $radars = [];
        foreach($json['elements'] as $el){
            if(isset($el['lat']) && isset($el['lon'])){
                $radars[] = [
                    'lat' => $el['lat'],
                    'lng' => $el['lon']
                ];
            }
        }

        return response()->json($radars);
    }
    
    public function en_linea($ruta)
    {
        
        set_time_limit(0);
        $rutas_depur=array();

        $objRuta = Ruta::findOrFail($ruta);
        if (!Ruta::permitidaAlUsuario($objRuta->_id))
            abort(403, 'La ruta no está asignada a su usuario.');
        if($objRuta->tipo_ruta != 'P'){
            array_push($rutas_depur,$ruta);
        }else{
            $ruta_hijas=Ruta::where('ruta_padre',$objRuta->_id)->get();
            foreach($ruta_hijas as $hijas)
                array_push($rutas_depur,$hijas->_id);
        }



        $puntosControlCollection = new Collection();
        foreach ($objRuta->puntos_control as $puntoControl)
            $puntosControlCollection->add(PuntoControl::findOrFail($puntoControl['id']));

        $desde = Carbon::createFromFormat('Y-m-d H:i:s', date('Y-m-d 00:00:00'));
        $hasta = Carbon::createFromFormat('Y-m-d H:i:s', date('Y-m-d 23:59:59'));
        date_sub($desde, date_interval_create_from_date_string('5 hours'));
        date_sub($hasta, date_interval_create_from_date_string('5 hours'));

        $user = Auth::user();
        $unidades_pertenecientes = Auth::user()->unidades_pertenecientes;
        if($user->tipo_usuario->valor==4 || $user->tipo_usuario->valor==5)//socio despachador 
        {
            $despachos = Despacho::orderBy('fecha', 'desc')->where('fecha', '>=', 
            $desde)->where('fecha', '<=', $hasta)->whereIn('ruta_id', $rutas_depur)
            ->whereIn('unidad_id',$unidades_pertenecientes)->where('estado','=','P')->get();
        }else{
            $despachos = Despacho::orderBy('fecha', 'desc')->where('fecha', '>=', 
            $desde)->where('fecha', '<=', $hasta)->whereIn('ruta_id', $rutas_depur)->where('estado','=','P')->get();
        }

      // $despacho = Despacho::findOrFail("5a5e68212243df794f047144");
        date_sub($desde, date_interval_create_from_date_string('5 hours'));
        date_sub($hasta, date_interval_create_from_date_string('6 hours'));        
        
        return view('panel.table-en-linea', ['puntosControl' => $puntosControlCollection, 
       'ruta' => $objRuta, 'despachos' => $despachos, 'desde' => $desde, 'desde' => $hasta]);

        //return response()->json( ['puntosControl' => $puntosControlCollection, 
        //'ruta' => $objRuta, 'despachos' => $despachos, 'desde' => $desde, 'hasta' => $hasta]);
    }
	public function consola()
	{
		Trama::where('created_at', '<', Carbon::createFromFormat('Y-m-d', date('Y-m-d')))->delete();
		$count = Trama::where('visto', true);
		if ($count->count() >= 500)
			$count->delete();
		$builder = Trama::orderBy('created_at', 'asc')->where('visto', false);
		$tramas = $builder->get();
		$builder->update(['visto' => true]);
		return response()->json($tramas);
	}
	public function tramas(Request $request)
	{
		if ($request->user()->tipo_usuario->valor == 1)
			return view('tramas');
		else 
			abort(403);
	}
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function ubicacion()
    {
        return view('panel.ubicacion');

    }


    public function index2()
    {
        $user = Auth::user();
        $unidades_pertenecientes = Auth::user()->unidades_pertenecientes;
        $rutas_atm=null;
        $despachos_atm=null;
        if($user->tipo_usuario->valor==4 || $user->tipo_usuario->valor==5 )//socio  -- despachador especial
        {
            if($unidades_pertenecientes==null)
                $unidades=Unidad::where('_id','');
            else
                $unidades=Unidad::orderBy('descripcion','asc')->whereIn('_id', $unidades_pertenecientes)->where('estado','A')->get();

            $cooperativas=Cooperativa::where('_id', $user->cooperativa_id)->where('estado','A')->get();
			$rutas = Ruta::delUsuario(Ruta::where('cooperativa_id', $user->cooperativa_id))->whereIn('tipo_ruta',['P', 'I','C'])->where('estado','A')->get();
            $rutas_atm = RutaAtmOficial::where('cooperativa_id', $user->cooperativa_id)->where('estado','A')->get();
            $cooperativatmp = Cooperativa::where('_id', $user->cooperativa_id)->where('estado','A')->first();
            $despachos_atm=$cooperativatmp->despachos_atm;
        }
        else
        {
            if ($user->tipo_usuario->valor == 1) //Superadmin
            {
                $cooperativas = Cooperativa::orderBy('descripcion', 'asc')->where('estado','A')->get();
                $unidades = Unidad::orderBy('descripcion', 'asc')->where('estado', 'A')->get();
				$rutas = Ruta::whereIn('tipo_ruta',['P', 'I','C'])->where('estado','A')->get();
            }
            else
            {
                if ($user->tipo_usuario->valor == 2 || $user->tipo_usuario->valor == 3)//Administrador/despachador
                {
                    $cooperativas = Cooperativa::where('_id', $user->cooperativa_id)->where('estado','A')->get();
                    $cooperativatmp = Cooperativa::where('_id', $user->cooperativa_id)->where('estado','A')->first();
                    $unidades = Unidad::orderBy('descripcion', 'asc')->where('cooperativa_id', Auth::user()->cooperativa_id)->get();
					$rutas = Ruta::delUsuario(Ruta::where('cooperativa_id', $user->cooperativa_id))->whereIn('tipo_ruta',['P', 'I','C'])->where('estado','A')->get();
                    $rutas_atm = RutaAtmOficial::where('cooperativa_id', $user->cooperativa_id)->where('estado','A')->get();
                    $despachos_atm=$cooperativatmp->despachos_atm;
                }
                else
                    return view('panel.error',['mensaje_acceso'=>'No posee suficientes permisos para poder ingresar a este sitio.']);
            }
        }
        foreach($unidades as $unidad)
        {
            if($unidad->fecha_gps!=null && $unidad->fecha!=null)
            {
                $f_gps=$unidad["fecha_gps"]->toDateTime();
                $f_servidor=$unidad["fecha"]->toDateTime();
                date_sub($f_gps, date_interval_create_from_date_string('10 hours'));
                date_sub($f_servidor, date_interval_create_from_date_string('5 hours'));
                $unidad["fecha"]=$f_servidor->format('d-m-Y H:i');
                $unidad["fecha_gps"]=$f_gps->format('d-m-Y H:i');
            }
        }
        return view('homev2', ['cooperativas' => $cooperativas, 'unidades' => $unidades, 'rutas'=>$rutas,'rutas_atm'=>$rutas_atm, 'atm'=>$despachos_atm]);
    }

    public function estadisticasContadorDiario()
    {
        $user = Auth::user();
        $cooperativas = [];
        $cooperativa = null;

        if ($user->tipo_usuario->valor == 4 || $user->tipo_usuario->valor == 5) {
            $cooperativas = Cooperativa::where('_id', $user->cooperativa_id)->where('estado', 'A')->get();
            $cooperativa = Cooperativa::where('_id', $user->cooperativa_id)->where('estado', 'A')->first();
        } elseif ($user->tipo_usuario->valor == 1) {
            $cooperativas = Cooperativa::orderBy('descripcion', 'asc')->where('estado', 'A')->get();
        } elseif ($user->tipo_usuario->valor == 2 || $user->tipo_usuario->valor == 3) {
            $cooperativas = Cooperativa::where('_id', $user->cooperativa_id)->where('estado', 'A')->get();
            $cooperativa = Cooperativa::where('_id', $user->cooperativa_id)->where('estado', 'A')->first();
        } else {
            return view('panel.error', ['mensaje_acceso' => 'No posee suficientes permisos para poder ingresar a este sitio.']);
        }

        return view('estadisticas-contador-diario', [
            'cooperativas' => $cooperativas,
            'cooperativa' => $cooperativa,
        ]);
    }

    public function index()
    {
        $user = Auth::user();
        $unidades_pertenecientes = Auth::user()->unidades_pertenecientes;
        $rutas_atm=null;
        $despachos_atm=null;
        if($user->tipo_usuario->valor==4 || $user->tipo_usuario->valor==5 )//socio  -- despachador especial
        {
            if($unidades_pertenecientes==null)
                $unidades=Unidad::where('_id','');
            else
                $unidades=Unidad::orderBy('descripcion','asc')->whereIn('_id', $unidades_pertenecientes)->where('estado','A')->get();

            $cooperativas=Cooperativa::where('_id', $user->cooperativa_id)->where('estado','A')->get();
			$rutas = Ruta::delUsuario(Ruta::where('cooperativa_id', $user->cooperativa_id))->whereIn('tipo_ruta',['P', 'I','C'])->where('estado','A')->get();
            $rutas_atm = RutaAtmOficial::where('cooperativa_id', $user->cooperativa_id)->where('estado','A')->get();
            $cooperativatmp = Cooperativa::where('_id', $user->cooperativa_id)->where('estado','A')->first();
            $despachos_atm=$cooperativatmp->despachos_atm;
        }
        else
        {
            if ($user->tipo_usuario->valor == 1) //Superadmin
            {
                $cooperativas = Cooperativa::orderBy('descripcion', 'asc')->where('estado','A')->get();
                $unidades = Unidad::orderBy('descripcion', 'asc')->where('estado', 'A')->get();
				$rutas = Ruta::whereIn('tipo_ruta',['P', 'I','C'])->where('estado','A')->get();
            }
            else
            {
                if ($user->tipo_usuario->valor == 2 || $user->tipo_usuario->valor == 3)//Administrador/despachador
                {
                    $cooperativas = Cooperativa::where('_id', $user->cooperativa_id)->where('estado','A')->get();
                    $cooperativatmp = Cooperativa::where('_id', $user->cooperativa_id)->where('estado','A')->first();
                    $unidades = Unidad::orderBy('descripcion', 'asc')->where('cooperativa_id', Auth::user()->cooperativa_id)->get();
					$rutas = Ruta::delUsuario(Ruta::where('cooperativa_id', $user->cooperativa_id))->whereIn('tipo_ruta',['P', 'I','C'])->where('estado','A')->get();
                    $rutas_atm = RutaAtmOficial::where('cooperativa_id', $user->cooperativa_id)->where('estado','A')->get();
                    $despachos_atm=$cooperativatmp->despachos_atm;
                }
                else
                    return view('panel.error',['mensaje_acceso'=>'No posee suficientes permisos para poder ingresar a este sitio.']);
            }
        }
        foreach($unidades as $unidad)
        {
            if($unidad->fecha_gps!=null && $unidad->fecha!=null)
            {
                $f_gps=$unidad["fecha_gps"]->toDateTime();
                $f_servidor=$unidad["fecha"]->toDateTime();
                date_sub($f_gps, date_interval_create_from_date_string('10 hours'));
                date_sub($f_servidor, date_interval_create_from_date_string('5 hours'));
                $unidad["fecha"]=$f_servidor->format('d-m-Y H:i');
                $unidad["fecha_gps"]=$f_gps->format('d-m-Y H:i');
            }
        }
        return view('home', ['cooperativas' => $cooperativas, 'unidades' => $unidades, 'rutas'=>$rutas,'rutas_atm'=>$rutas_atm, 'atm'=>$despachos_atm]);
    }

    
    public function cargarPuntosControl(Request $request)
    {
    	$r = $request->input('rutas');
    	if (isset($r) && is_array($r))
    	{
    		$rutas = Ruta::whereIn('_id', $request->input('rutas'))->get();
    		$puntos = array();
    		$routes = array();
    		foreach ($rutas as $ruta)
    		{
    			$ids = array();
    			foreach ($ruta->puntos_control as $punto)
    				array_push($ids, $punto['id']);
    				array_push($puntos, PuntoControl::whereIn('_id', $ids)->get());
    				array_push($routes, $ruta);
    		}
    		return response()->json(['puntos' => $puntos, 'rutas' => $routes]);
    	}
    	else 
    		return response()->json([[]]);
    }

    public function cargarPuntosControlATM(Request $request)
    {
    	$r = $request->input('rutas');
    	if (isset($r) && is_array($r))
    	{
    		$rutas = RutaAtmOficial::whereIn('_id', $request->input('rutas'))->get();
    		$puntos = array();
    		$routes = array();
    		foreach ($rutas as $ruta)
    		{
                $ids = array();
                if(isset($ruta->puntos_control)){
                    foreach ($ruta->puntos_control as $punto)
                        array_push($ids, $punto['id']);
                
                    array_push($puntos, PuntoControlAtmOficial::whereIn('_id', $ids)->get());
                }
                array_push($routes, $ruta);
                    
    		}
    		return response()->json(['puntos' => $puntos, 'rutas' => $routes]);
    	}
    	else 
    		return response()->json([[]]);
    }

    public function search(Request $request)
    {
        // Misma ventana de día que HistoricoController::store (getUnidades): date()/Carbon usan la TZ por defecto de la app (no forzar otra TZ aquí).
        $this->validate($request, [
            'cooperativa' => 'required|exists:cooperativas,_id'
        ]);
        $cooperativa = $request->input('cooperativa');
        $consulta = $request->input('consulta');
        $user=Auth::user();
        $unidades_pertenecientes = Auth::user()->unidades_pertenecientes;

        if ($consulta!='')
        {
            if($user->tipo_usuario->valor!=4 && $user->tipo_usuario->valor!=5)
                $unidades = Unidad::orderBy('descripcion', 'asc')->where('cooperativa_id',
                $cooperativa)->where( function($query)use($consulta){
                    $query->where('descripcion', 'like','%'.  $consulta . '%')->
                    orWhere('imei', 'like','%'.  $consulta . '%')
                    ->orWhere('placa', 'like','%'.  $consulta . '%');
                })
                ->where('estado','A')->get();
            else
            {
                 if($unidades_pertenecientes==null)
                    $unidades=Unidad::where('_id','');
                 else
                    $unidades=Unidad::orderBy('descripcion','asc')->whereIn('_id', $unidades_pertenecientes)
                    ->where('estado','A')
                    ->where( function($query)use($consulta){
                        $query->where('descripcion', 'like','%'.  $consulta . '%')->
                        orWhere('imei', 'like','%'.  $consulta . '%')
                        ->orWhere('placa', 'like','%'.  $consulta . '%');
                    })->get();
            } 
        }
        else 
        {
            if($user->tipo_usuario->valor!=4 && $user->tipo_usuario->valor!=5)
                $unidades = Unidad::orderBy('descripcion', 'asc')->where('cooperativa_id',$cooperativa)
                 ->where('estado','A')->get();
            else
            {
                if($unidades_pertenecientes==null)
                    $unidades=Unidad::where('_id','');
                 else
                    $unidades=Unidad::orderBy('descripcion','asc')->whereIn('_id', $unidades_pertenecientes)
                    ->where('estado','A')->get();
            } 
        }
        $array=array();
        $array_geocode=array();
        $array_notificaciones=array();
        $rutaunidad=array();
        $array_bitacora=array();
        $f_puerta_abierta=null;
        $f_puerta_cerrada=null;
        $place=null;
        $desde = Carbon::createFromFormat('Y-m-d H:i:s', date('Y-m-d 00:00:00'));
        $hasta = Carbon::createFromFormat('Y-m-d H:i:s', date('Y-m-d 23:59:59'));

        $vueltasNumByUnidad = $this->numVueltasMapPorUnidadesIterable($unidades, $desde, $hasta);

        foreach($unidades as $unidad)
        {
            $_uidK = (string) $unidad['_id'];
            $_nv = isset($vueltasNumByUnidad[$_uidK]) ? (int) $vueltasNumByUnidad[$_uidK] : 0;

            if($unidad["fecha_gps"] != null && $unidad["fecha"] != null)
            {

                $ruta_actual=Despacho::orderBy('fecha', 'asc')->where('estado','P')->where('unidad_id',$unidad['_id'])
                ->where('fecha','>=',$desde)
                ->where('fecha','<=',$hasta)->first();
                
                $ruta='';
                $ruta_fecha='';
                $ruta_conductor='';
                $ruta_hora_final='';

                if(isset($ruta_actual)){
                    
                    $ruta=$ruta_actual->ruta->descripcion;
                    $ruta_fecha=$ruta_actual->fecha;
                    date_add($ruta_fecha, date_interval_create_from_date_string('5 hours'));
                    $ruta_fecha=$ruta_fecha->format('H:i');
                    $ruta_conductor=$ruta_actual->conductor->nombre_mostrar;
                    
                    $tiempo_final=0;
                    foreach ($ruta_actual->ruta->puntos_control as $punto) {
                        $tiempo_final+=$punto['tiempo_llegada']; 
                    }
                    //SUMAR MINUTOS A LA HORA DEL DESPACHO
                    $ruta_hora_final = Carbon::parse($ruta_actual->fecha); // conviertes a Carbon
                    $ruta_hora_final->addHours(5); 
                    $ruta_hora_final->addMinutes($tiempo_final); 
                    $ruta_hora_final = $ruta_hora_final->format('H:i'); // solo hora:minuto
                }
                array_push($rutaunidad, array(
                    "ruta_actual" => $ruta,
                    "ruta_fecha" => $ruta_fecha,
                    "ruta_conductor" => $ruta_conductor,
                    "ruta_hora_fin" => $ruta_hora_final,
                    "numvuelta" => $_nv,
                ));

                $f_gps=$unidad["fecha_gps"]->toDateTime();
                $f_servidor=$unidad["fecha"]->toDateTime();
                $f_puerta_abierta=null;
                $f_puerta_cerrada=null;
                date_sub($f_gps, date_interval_create_from_date_string('10 hours'));
                date_sub($f_servidor, date_interval_create_from_date_string('5 hours'));
                $diff = $f_gps->diff(new DateTime());
                $diff = ($diff->i + (($diff->h-5) * 60) + ($diff->d * 24 * 60));

                if($unidad["fecha_puerta_abierta"] != null && $unidad["fecha_puerta_cerrada"] != null)
                {
                    $f_puerta_abierta=$unidad["fecha_puerta_abierta"]->toDateTime();
                    $f_puerta_cerrada=$unidad["fecha_puerta_cerrada"]->toDateTime();
                    date_sub($f_puerta_abierta, date_interval_create_from_date_string('10 hours'));
                    date_sub($f_puerta_cerrada, date_interval_create_from_date_string('10 hours'));
                }


                array_push($array,["fecha_servidor"=>$f_servidor, "fecha_gps"=>$f_gps, 'diferencia'=>$diff,
                'fecha_puerta_abierta'=>$f_puerta_abierta,'fecha_puerta_cerrada'=>$f_puerta_cerrada]);
            }
            else
            {
                array_push($array,["fecha_servidor"=>null, "fecha_gps"=>null, 'diferencia'=>null,
                'fecha_puerta_abierta'=>null,'fecha_puerta_cerrada'=>null]);

                array_push($rutaunidad, array(
                    "ruta_actual" => '',
                    "ruta_fecha" => '',
                    "ruta_conductor" => '',
                    "ruta_hora_fin" => '',
                    "numvuelta" => $_nv,
                ));
            }

            if($unidad["alerta_velocidad_fecha"] != null){
                $fecha_flag=$unidad["alerta_velocidad_fecha"]->toDateTime();
                date_sub($fecha_flag, date_interval_create_from_date_string('10 hours'));
                $unidad["alerta_velocidad_fecha"]=$fecha_flag->format('d-m-Y H:i:s');
            }
            if($unidad["alerta_puerta_fecha"] != null){
               $fecha_flag=$unidad["alerta_puerta_fecha"]->toDateTime();
               date_sub($fecha_flag, date_interval_create_from_date_string('10 hours'));
               $unidad["alerta_puerta_fecha"]=$fecha_flag->format('d-m-Y H:i:s');
           }
           if($unidad["alerta_desconx_fecha"] != null){
               $fecha_flag=$unidad["alerta_desconx_fecha"]->toDateTime();
               date_sub($fecha_flag, date_interval_create_from_date_string('10 hours'));
               $unidad["alerta_desconx_fecha"]=$fecha_flag->format('d-m-Y H:i:s');
           }
           if($unidad["alerta_gtgeo_fecha"] != null){
               $fecha_flag=$unidad["alerta_gtgeo_fecha"]->toDateTime();
               date_sub($fecha_flag, date_interval_create_from_date_string('10 hours'));
               $unidad["alerta_gtgeo_fecha"]=$fecha_flag->format('d-m-Y H:i:s');
           }
        //    if($unidad["alerta_fecha_cortetubo"] != null){
        //         $fecha_flag=$unidad["alerta_fecha_cortetubo"]->toDateTime();
        //         date_sub($fecha_flag, date_interval_create_from_date_string('10 hours'));
        //         $unidad["alerta_fecha_cortetubo"]=$fecha_flag->format('Y-m-d H:i:s');
        //     }

           array_push($array_notificaciones,[
                "alerta_velocidad_message"=>$unidad["alerta_velocidad_message"],"alerta_velocidad_fecha"=>$unidad["alerta_velocidad_fecha"],
                "alerta_puerta_message"=>$unidad["alerta_puerta_message"],"alerta_puerta_fecha"=>$unidad["alerta_puerta_fecha"],
                "alerta_desconx_message"=>$unidad["alerta_desconx_message"],"alerta_desconx_fecha"=>$unidad["alerta_desconx_fecha"],
                "alerta_gtgeo_message"=>$unidad["alerta_gtgeo_message"],"alerta_gtgeo_fecha"=>$unidad["alerta_gtgeo_fecha"],
                "alerta_fecha_cortetubo"=>$unidad["alerta_fecha_cortetubo"],
                    "alerta_cortetubo"=>$unidad["alerta_cortetubo"]
            ]);

            $place='';
            array_push($array_geocode,["formatted_address"=>$place]);

            $bitacora=Bitacora::orderBy('fechaInicio','desc')->where('unidad_id',$unidad['_id'])
                        ->where('estado','P')->first();
                    
            array_push($array_bitacora,["bitacora"=>( isset($bitacora) && $bitacora != null)?$bitacora->tipo_bitacora:'']);
        }

        return response()->json(['unidades'=>$unidades,'array_fechas'=>$array,'notificaciones'=>$array_notificaciones,
        'fecha_puerta_abierta'=>$f_puerta_abierta,'fecha_puerta_cerrada'=>$f_puerta_cerrada,'array_formatted_address'=>$array_geocode,
        'array_rutas'=>$rutaunidad,'array_bitacora'=>$array_bitacora]);
    }

    // El home anterior (home.blade.php) ya no se usa: el dominio y /home llevan a homev2.
    public function irHomeV2()
    {
        return redirect('/homev2');
    }

    // /homeUniCoop (home anterior con cooperativa) lleva a su equivalente de homev2, con los mismos parámetros.
    public function irHomeUniCoop2(Request $request)
    {
        $query = $request->getQueryString();
        return redirect('/homeUniCoop2' . ($query ? '?' . $query : ''));
    }

    public function getVistaNueva(Request $request)
    {
         $cooperativas = Cooperativa::where('estado','A')->get();

        $cood_id=$request->input('cooperativa');
        $rutas = Ruta::delUsuario(Ruta::where('cooperativa_id', $cood_id))->whereIn('tipo_ruta',['P', 'I','C'])->where('estado','A')->get();
        $rutas_atm = RutaAtmOficial::where('cooperativa_id', $cood_id)->where('estado','A')->get();
        $cooperativa = Cooperativa::findOrFail($cood_id);
        return view('home',['unidades'=>null,'id_coop'=>$cood_id,'cooperativas'=>$cooperativas,
        		'rutas' => $rutas,'rutas_atm'=>$rutas_atm, 'atm'=>$cooperativa->despachos_atm
        ]);
    }

     public function getVistaNueva2(Request $request)
    {
         $cooperativas = Cooperativa::where('estado','A')->get();

        $cood_id=$request->input('cooperativa');
        $rutas = Ruta::delUsuario(Ruta::where('cooperativa_id', $cood_id))->whereIn('tipo_ruta',['P', 'I','C'])->where('estado','A')->get();
        $rutas_atm = RutaAtmOficial::where('cooperativa_id', $cood_id)->where('estado','A')->get();
        $cooperativa = Cooperativa::findOrFail($cood_id);
        return view('homev2',['unidades'=>null,'id_coop'=>$cood_id,'cooperativas'=>$cooperativas,
        		'rutas' => $rutas,'rutas_atm'=>$rutas_atm, 'atm'=>$cooperativa->despachos_atm
        ]);
    }

    /**
     * Dirección de un punto (lista de unidades de home/homev2 y columnas de ubicación de
     * los reportes): geocache primero y LocationIQ solo si no está. Responde con el mismo
     * campo `display_name` que usaban las vistas.
     */
    public function reverseProxy(Request $request)
    {
        $latitud = $request->input('lat');
        $longitud = $request->input('lon');
        if (!is_numeric($latitud) || !is_numeric($longitud)) {
            return response()->json(array('error' => true, 'display_name' => 'Ubicación no válida'));
        }

        $direccion = app(LocationIqReverseGeocodeService::class)->reverseDisplayName($latitud, $longitud);
        if ($direccion === null) {
            return response()->json(array('error' => true, 'display_name' => 'Ubicación no disponible por el momento'));
        }

        return response()->json(array('error' => false, 'display_name' => $direccion));
    }

    /**
     * homev2: dirección en tiempo real de una unidad (misma lógica que la app,
     * UnidadApiController@direccion_v2): geocache de ~11 m primero y LocationIQ solo si
     * no la tiene. Solo si la cooperativa tiene "Mostrar direcciones en tiempo real".
     * Cuerpo: _id (unidad), latitud, longitud.
     */
    public function direccionTiempoReal(Request $request)
    {
        $unidadId = trim((string) $request->input('_id'));
        $lat = $request->input('latitud');
        $lng = $request->input('longitud');
        if ($unidadId === '' || !is_numeric($lat) || !is_numeric($lng)) {
            return response()->json(array('error' => true, 'message' => '_id, latitud y longitud requeridos'), 422);
        }

        $unidad = Unidad::with('cooperativa')->find($unidadId);
        if (!$unidad) {
            return response()->json(array('error' => true, 'message' => 'Unidad no encontrada.'), 404);
        }

        $user = Auth::user();
        if ($user->tipo_usuario->valor != 1 && (string) $unidad->cooperativa_id !== (string) $user->cooperativa_id) {
            return response()->json(array('error' => true, 'message' => 'Forbidden'), 403);
        }

        if (!$unidad->cooperativa || $unidad->cooperativa->direcciones_tiempo_real !== true) {
            return response()->json(array('error' => true, 'message' => 'Direcciones en tiempo real no activas para esta cooperativa.'), 403);
        }

        $geo = app(LocationIqReverseGeocodeService::class);
        $direccion = $geo->reverseDireccionExacta($lat, $lng);
        if ($direccion === null) {
            // LocationIQ no respondió (429, timeout, sin datos): el navegador reintenta.
            return response()->json(array('error' => true, 'message' => 'Dirección no disponible por el momento.'), 503);
        }

        // fuente: 'geocache' o 'locationiq' (homev2 colorea el ícono según el origen).
        return response()->json(array('error' => false, 'direccion' => $direccion, 'fuente' => $geo->ultimaFuente));
    }

    public function getAddress(Request $request){
        $latitude = $request->input('lat');
        $longitude = $request->input('lon');

        // "Ver Dirección" del popup: misma dirección que el tiempo real (celdas de ~11 m,
        // geocache primero y LocationIQ solo si no está).
        $ubicacion = 'Ubicación no encontrada';
        if (is_numeric($latitude) && is_numeric($longitude)) {
            $direccion = app(LocationIqReverseGeocodeService::class)->reverseDireccionExacta($latitude, $longitude);
            if ($direccion !== null) {
                $ubicacion = $direccion;
            }
        }

        return response()->json([
            'success' => true,
            'ubicacion' => $ubicacion
        ]);

    }

    /**
     * Marca de tiempo para ordenar despachos del día por hora_programada (si existe) o por fecha.
     * Misma lógica que HistoricoController::despachoComparableParaOrdenVuelta.
     */
    private function despachoComparableParaOrdenVuelta($d)
    {
        $fechaBase = Carbon::today();
        if (isset($d->fecha) && $d->fecha !== null) {
            try {
                if ($d->fecha instanceof \MongoDB\BSON\UTCDateTime) {
                    $fechaBase = Carbon::createFromTimestampUTC($d->fecha->toDateTime()->getTimestamp());
                } else {
                    $fechaBase = Carbon::parse($d->fecha);
                }
            } catch (\Exception $e) {
                $fechaBase = Carbon::today();
            }
        }

        if (isset($d->hora_programada)) {
            $hp = $d->hora_programada;
            try {
                if ($hp instanceof \MongoDB\BSON\UTCDateTime) {
                    return Carbon::createFromTimestampUTC($hp->toDateTime()->getTimestamp())->getTimestamp();
                }
                if ($hp instanceof \DateTimeInterface) {
                    return Carbon::parse($hp)->getTimestamp();
                }
                if (is_string($hp) && trim($hp) !== '') {
                    $hps = trim($hp);
                    if (preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', $hps, $m)) {
                        return $fechaBase->copy()->startOfDay()->setTime((int) $m[1], (int) $m[2], isset($m[3]) ? (int) $m[3] : 0)->getTimestamp();
                    }

                    return Carbon::parse($hps)->getTimestamp();
                }
            } catch (\Exception $e) {
                // continuar con fecha del despacho
            }
        }

        try {
            return $fechaBase->getTimestamp();
        } catch (\Exception $e) {
            return 0;
        }
    }

    /**
     * Lista ordenada de despachos (P|C) del día: 1-based vuelta actual = posición del primer P;
     * si no hay P (todas C), devuelve la cantidad de vueltas completadas del día.
     */
    private function numVueltaDesdeDespachosOrdenados(array $ordenados)
    {
        if (count($ordenados) === 0) {
            return 0;
        }
        foreach ($ordenados as $idx => $d) {
            if (isset($d->estado) && $d->estado === 'P') {
                return $idx + 1;
            }
        }

        return count($ordenados);
    }

    /**
     * Mapa unidad_id (string) => numvuelta del día [$desde, $hasta], despachos P|C (misma regla que HistoricoController::store getUnidades).
     *
     * @param  iterable|\Illuminate\Database\Eloquent\Builder  $unidades
     * @return array<string,int>
     */
    private function numVueltasMapPorUnidadesIterable($unidades, $desde, $hasta)
    {
        $vueltasNumByUnidad = array();
        // Misma condición que HistoricoController::store getUnidades (no calcular si no hay unidades).
        if (!isset($unidades) || $unidades === null) {
            return $vueltasNumByUnidad;
        }

        $_idsVueltas = array();
        foreach ($unidades as $_u) {
            if (isset($_u->_id)) {
                $_idsVueltas[] = $_u->_id;
            }
        }
        if (count($_idsVueltas) === 0) {
            return $vueltasNumByUnidad;
        }

        $_despV = Despacho::whereIn('unidad_id', $_idsVueltas)
            ->where('fecha', '>=', $desde)
            ->where('fecha', '<=', $hasta)
            ->whereIn('estado', array('P', 'C'))
            ->get();
        $_listByU = array();
        foreach ($_idsVueltas as $_idu) {
            $_listByU[(string) $_idu] = array();
        }
        foreach ($_despV as $_dv) {
            $_uk = (string) $_dv->unidad_id;
            if (!isset($_listByU[$_uk])) {
                continue;
            }
            $_listByU[$_uk][] = $_dv;
        }
        foreach ($_listByU as $_uk => $_lista) {
            usort($_lista, function ($a, $b) {
                $ta = $this->despachoComparableParaOrdenVuelta($a);
                $tb = $this->despachoComparableParaOrdenVuelta($b);
                if ($ta === $tb) {
                    return 0;
                }

                return ($ta < $tb) ? -1 : 1;
            });
            $vueltasNumByUnidad[$_uk] = $this->numVueltaDesdeDespachosOrdenados($_lista);
        }

        return $vueltasNumByUnidad;
    }
}
