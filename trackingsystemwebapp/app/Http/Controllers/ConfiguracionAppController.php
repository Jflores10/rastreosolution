<?php

namespace App\Http\Controllers;

use App\ConfiguracionApp;
use Auth;
use Illuminate\Http\Request;

/**
 * Configuraciones → Aplicación: build mínimo y URL de actualización de la app
 * móvil por plataforma. Configuración global: solo el super administrador.
 */
class ConfiguracionAppController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            $u = $request->user();
            if (!$u || !isset($u->tipo_usuario) || (string) $u->tipo_usuario->valor !== '1') {
                abort(403);
            }
            return $next($request);
        });
    }

    public function index()
    {
        return view('panel.configuracion-aplicacion', [
            'config' => ConfiguracionApp::actual(),
        ]);
    }

    public function update(Request $request)
    {
        $this->validate($request, [
            'android_build_minimo' => 'required|integer|min:0|max:999999999',
            'android_url' => 'nullable|url|max:500',
            'ios_build_minimo' => 'required|integer|min:0|max:999999999',
            'ios_url' => 'nullable|url|max:500',
            'mensaje' => 'nullable|string|max:500',
        ], [
            'required' => 'El campo es obligatorio.',
            'integer' => 'Debe ser un número entero.',
            'min' => 'Debe ser mayor o igual a :min.',
            'max' => 'Valor demasiado grande.',
            'url' => 'Debe ser una URL válida (https://...).',
        ]);

        // Con build mínimo > 0 la app se bloquea: debe existir a dónde enviar al usuario.
        foreach (ConfiguracionApp::PLATAFORMAS as $p) {
            if ((int) $request->input($p . '_build_minimo') > 0 && trim((string) $request->input($p . '_url')) === '') {
                return back()->withInput()->withErrors([
                    $p . '_url' => 'Indique la URL de actualización: con build mínimo mayor a 0 la app exigirá actualizar.',
                ]);
            }
        }

        $config = ConfiguracionApp::actual();
        $config->fill([
            'android_build_minimo' => (int) $request->input('android_build_minimo'),
            'android_url' => trim((string) $request->input('android_url')),
            'ios_build_minimo' => (int) $request->input('ios_build_minimo'),
            'ios_url' => trim((string) $request->input('ios_url')),
            'mensaje' => trim((string) $request->input('mensaje')),
            'actualizado_por' => (string) Auth::user()->name,
        ]);
        $config->save();

        return redirect()->route('configuracion-aplicacion.index')
            ->with('status', 'Configuración de la aplicación guardada correctamente.');
    }
}
