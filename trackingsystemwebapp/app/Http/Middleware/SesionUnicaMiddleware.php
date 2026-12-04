<?php

namespace App\Http\Middleware;

use App\SesionUsuario;
use Auth;
use Carbon\Carbon;
use Closure;

/**
 * Sesión única por usuario (opción "sesion_unica" en la ficha del usuario).
 *
 * Al iniciar sesión, LoginController@authenticated guarda un token nuevo en el usuario
 * (sesion_token) y en la sesión. Si el usuario vuelve a iniciar sesión en otro dispositivo
 * el token del usuario cambia, y la sesión anterior (token distinto) se cierra aquí en su
 * siguiente petición.
 *
 * Solo actúa sobre usuarios con la opción activa; el resto de usuarios no se ve afectado.
 */
class SesionUnicaMiddleware
{
    const MENSAJE = 'Su sesión se cerró porque se inició sesión con este usuario en otro dispositivo.';

    public function handle($request, Closure $next)
    {
        $usuario = Auth::user();
        if ($usuario != null && !empty($usuario->sesion_unica) && !empty($usuario->sesion_token)
            && $request->session()->get('sesion_token') !== $usuario->sesion_token) {

            SesionUsuario::create([
                'fecha_sesion' => Carbon::now(),
                'usuario_id' => $usuario->_id,
                'direccion_ip' => $request->ip(),
                'conexion' => 'N'
            ]);
            Auth::logout();
            $request->session()->flush();
            $request->session()->regenerate();

            if ($request->ajax() || $request->wantsJson())
                return response()->json(['error' => true, 'sesion_cerrada' => true, 'message' => self::MENSAJE], 401);
            return redirect('login')->with('sesion_cerrada', self::MENSAJE);
        }
        return $next($request);
    }
}
