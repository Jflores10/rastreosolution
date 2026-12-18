<?php

namespace App\Http\Controllers;


use App\TipoUsuario;
use Illuminate\Http\Request;
use App\Http\Requests;
use App\Cooperativa;
use App\unidad;
use Auth;
use Validator;
use  Moloquent;

class CooperativaController extends Controller
{

    public function index()
    {
        if(Auth::user()->estado=='A')
        {
            $tipo_usuario = TipoUsuario::where('_id',Auth::user()->tipo_usuario_id)->first();
            if($tipo_usuario->valor=="1")
                return view('panel.lista-cooperativas',['cooperativas'=> Cooperativa::orderBy('descripcion', 'asc')->where('estado','A')->paginate(10)]);
            else
                return view('panel.error',['mensaje_acceso'=>'No posee suficientes permisos para poder ingresar a este sitio.']);
        }
        else
            return view('panel.error',['mensaje_acceso'=>'En este momento su usuario se encuentra suspendido.']);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'descripcion' => 'required|max:255',
            'multa_tubo'=>'numeric',
            'tolerancia_buffer_minutos' => 'nullable|numeric|min:0',
            'taxis' => 'required|boolean',
            'ruc' => 'nullable|required_if:despachos_atm,S|digits:13|unique:cooperativas,ruc',
            'despachos_atm' => 'nullable|max:1',
            'email' => 'nullable|max:255|email',
            'mascara' => 'required|max:1',
            'importador_despachos' => 'nullable',
            'finalizacion_automatica' => 'nullable',
            'redondear_tiempos_atraso' => 'nullable',
            'pto_bloques' => 'nullable'


        ]);
        if ($validator->fails())
            return response()->json(['error' => true, 'messages' => $validator->errors()]);
        else
        {
            $taxis = $request->input('taxis');
            $cooperativa = Cooperativa::create([
                'descripcion' => $request->input('descripcion'),
                'multa_tubo' => $request->input('multa_tubo'),
                'taxis' => ($taxis == 1 || $taxis === 'true'),
                'estado' =>$request->input('estado'),
                'creador_id' => Auth::user()->_id,
                'modificador_id' => Auth::user()->_id,
                'ruc' => $request->input('ruc'),
                'mascara' => $request->input('mascara'),
                'despachos_job'=>($request->input('despachos_job') == 'S')?'S':'N',
                'despachos_atm' => ($request->input('despachos_atm') == 'S')?'S':'N',
                'email' => $request->input('email'),
                'importador_despachos' => $request->input('importador_despachos') == 'true'?true:false,
                'finalizacion_automatica' => $request->input('finalizacion_automatica')  == 'true'?true:false,
                'finalizar_despacho_anterior' => $request->input('finalizar_despacho_anterior') == 'true'?true:false,
                'redondear_tiempos_atraso' => $request->input('redondear_tiempos_atraso') == 'true'?true:false,
                'pto_bloques' => $request->input('pto_bloques') == 'true'?true:false,
                'distancia_haversine' => $request->input('distancia_haversine') == 'true'?true:false,
                'trafico' => $request->input('trafico') == 'true'?true:false,
                'direcciones_tiempo_real' => $request->input('direcciones_tiempo_real') == 'true'?true:false,
                'maneja_grupos' => $request->input('maneja_grupos') == 'true'?true:false,
                'ocultar_contador_diario' => $request->input('ocultar_contador_diario') == 'true'?true:false,
                'contador_manual' => $request->input('contador_manual') == 'true'?true:false,
                'media_vuelta' => $request->input('media_vuelta') == 'true'?true:false,
                'valor_punto' => Cooperativa::normalizarValorPunto($request->input('valor_punto')),
                'valor_media_vuelta' => Cooperativa::normalizarValorMediaVuelta($request->input('valor_media_vuelta')),
                'pasada_marca' => Cooperativa::normalizarPasadaMarca($request->input('pasada_marca')),
                'despacho_whatsapp' => $request->input('despacho_whatsapp') == 'true'?true:false,
                'formatos_ticket' => Cooperativa::normalizarFormatosTicket($request->input('formatos_ticket')),
                'formato_whatsapp' => Cooperativa::normalizarFormatoWhatsapp($request->input('formato_whatsapp'),
                    Cooperativa::normalizarFormatosTicket($request->input('formatos_ticket'))),

                'tolerancia_buffer_minutos' => $request->input('tolerancia_buffer_minutos')
            ]);

            return response()->json(['error' => false, 'cooperativa' => $cooperativa]);
        }
    }

    public function show($id)
    {
        $cooperativa = Cooperativa::findOrFail($id);
        return response()->json($cooperativa);
    }

    public function update(Request $request, $id)
    {
        $ruc = $request->input('ruc');
        $cooperativa = Cooperativa::findOrFail($id);
        $validator = Validator::make($request->all(), [
            'descripcion' => 'required|max:255',
            'multa_tubo' => 'numeric',
            'tolerancia_buffer_minutos' => 'nullable|numeric|min:0',
            'taxis' => 'required|boolean',
            'ruc' => 'nullable|required_if:despachos_atm,S|digits:13' . ($ruc == $cooperativa->ruc)?'':'|unique:cooperativas,ruc',
            'despachos_atm' => 'nullable|max:1',
            'email' => 'nullable|max:255|email',
            'mascara' => 'required|max:1',
            'importador_despachos' => 'nullable',
            'finalizacion_automatica' => 'nullable',
            'redondear_tiempos_atraso' => 'nullable',
            'pto_bloques' => 'nullable',


        ]);
        if ($validator->fails())
            return response()->json(['error' => true, 'messages' => $validator->errors()]);
        else
        {
            $taxis = $request->input('taxis');
            $cooperativa->descripcion = $request->input('descripcion');
            $cooperativa->multa_tubo = $request->input('multa_tubo');
            $cooperativa->tolerancia_buffer_minutos = $request->input('tolerancia_buffer_minutos');
            $cooperativa->modificador_id = Auth::user()->_id;
            $cooperativa->taxis = ($taxis == 1 || $taxis === 'true');
            $cooperativa->ruc = $ruc;
            $cooperativa->despachos_job=($request->input('despachos_job') == 'S')?'S':'N';
            $cooperativa->email = $request->input('email');
            $cooperativa->despachos_atm = ($request->input('despachos_atm') == 'S')?'S':'N';
            $cooperativa->mascara = $request->input('mascara');
            $cooperativa->importador_despachos = $request->input('importador_despachos')  == 'true'?true:false;
            $cooperativa->finalizacion_automatica = $request->input('finalizacion_automatica')  == 'true'?true:false;
            if ($request->exists('finalizar_despacho_anterior'))
                $cooperativa->finalizar_despacho_anterior = $request->input('finalizar_despacho_anterior') == 'true'?true:false;
            $cooperativa->redondear_tiempos_atraso = $request->input('redondear_tiempos_atraso') == 'true'?true:false;
            $cooperativa->pto_bloques = $request->input('pto_bloques') == 'true'?true:false;
            $cooperativa->distancia_haversine = $request->input('distancia_haversine') == 'true'?true:false;
            $cooperativa->trafico = $request->input('trafico') == 'true'?true:false;
            $cooperativa->direcciones_tiempo_real = $request->input('direcciones_tiempo_real') == 'true'?true:false;
            $cooperativa->maneja_grupos = $request->input('maneja_grupos') == 'true'?true:false;
            $cooperativa->ocultar_contador_diario = $request->input('ocultar_contador_diario') == 'true'?true:false;
            $cooperativa->contador_manual = $request->input('contador_manual') == 'true'?true:false;
            // Un navegador con el cooperativa.js anterior en cache no envia el campo: no se toca.
            if ($request->exists('media_vuelta'))
                $cooperativa->media_vuelta = $request->input('media_vuelta') == 'true'?true:false;
            // Un navegador con el cooperativa.js anterior en cache no envia el campo: no se toca.
            if ($request->exists('valor_punto'))
                $cooperativa->valor_punto = Cooperativa::normalizarValorPunto($request->input('valor_punto'));
            // Un navegador con el cooperativa.js anterior en cache no envia el campo: no se toca.
            if ($request->exists('valor_media_vuelta'))
                $cooperativa->valor_media_vuelta = Cooperativa::normalizarValorMediaVuelta($request->input('valor_media_vuelta'));
            // Un navegador con el cooperativa.js anterior en cache no envia el campo: no se toca.
            if ($request->exists('pasada_marca'))
                $cooperativa->pasada_marca = Cooperativa::normalizarPasadaMarca($request->input('pasada_marca'));
            $cooperativa->despacho_whatsapp = $request->input('despacho_whatsapp') == 'true'?true:false;
            $cooperativa->formatos_ticket = Cooperativa::normalizarFormatosTicket($request->input('formatos_ticket'));
            $cooperativa->formato_whatsapp = Cooperativa::normalizarFormatoWhatsapp($request->input('formato_whatsapp'),
                $cooperativa->formatos_ticket);

            $cooperativa->dia_inicial = $request->input('dia_inicial');
            $cooperativa->hora_sync = $request->input('hora_sync');


            $cooperativa->save();
            return response()->json(['error' => false, 'cooperativa' => $cooperativa]);
        }
    }

    public function destroy($id)
    {
        $unidad = Unidad::where('cooperativa_id',$id )->first();
        $cooperativa = Cooperativa::findOrFail($id);

        if($cooperativa->estado=="A")
        {
            if($unidad==null)
                $cooperativa->estado="I";
        }
        else
            $cooperativa->estado="A";


        $cooperativa->save();
        return response()->json($cooperativa);
    }

    public function search(Request $request)
    {
        $tipo_usuario = TipoUsuario::where('_id',Auth::user()->tipo_usuario_id)->first();
        if($tipo_usuario->valor==1)
        {
            $search = $request->input('search');

            switch($request->input('mostrar_modo'))
            {
                case "inactivos":
                    $cooperativa = Cooperativa::orderBy('descripcion', 'asc')->where('descripcion', 'like', '%'. $search . '%')
                        -> orWhere('multa_tubo', 'like',  $search . '%')
                        -> where('estado', 'I')
                        ->paginate(10);
                    break;

                case "todos":
                    $cooperativa = Cooperativa::orderBy('descripcion', 'asc')->where('descripcion', 'like','%' . $search . '%')
                        -> orWhere('multa_tubo', 'like',  $search . '%')
                        ->paginate(10);
                    break;

                default:
                    $cooperativa = Cooperativa::orderBy('descripcion', 'asc')->where('descripcion', 'like','%' . $search . '%')
                        -> orWhere('multa_tubo', 'like',  $search . '%')
                        -> where('estado', 'A')
                        ->paginate(10);
                    break;
            }
            $cooperativa->setPath($request->fullUrl());
            return view('panel.lista-cooperativas', ['cooperativas' => $cooperativa,'opcion'=> $request->input('mostrar_modo')]);
        }
        else
            return view('panel.reportes-unidades');

    }

    public function getCooperativas()
    {

    }
}
