<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\User;
use App\Cooperativa;
use App\SesionUsuario;
use App\EquipoCliente;
use Carbon\Carbon;

use Auth as UserControl;
class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers;

    /**
     * Where to redirect users after login / registration.
     *
     * @var string
     */
    protected $redirectTo = '/homev2';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest', ['except' => 'logout']);
    }
    /**
     * Tras iniciar sesión se va siempre a homev2 (se ignora la URL "intended",
     * que podía llevar al home anterior, p. ej. al entrar por "/").
     */
    protected function authenticated(Request $request, $user)
    {
        $request->session()->forget('url.intended');

        // Sesión única: token nuevo en el usuario y en esta sesión, y el id de la sesión para
        // saber, en el próximo intento de inicio de sesión, si esta sigue abierta.
        if (!empty($user->sesion_unica)) {
            $token = str_random(60);
            $user->sesion_token = $token;
            $user->sesion_id = $request->session()->getId();
            $user->save();
            $request->session()->put('sesion_token', $token);
        }

        return redirect($this->redirectTo);
    }

    // Formulario de acceso: muestra el código de este equipo (para registrarlo como equipo autorizado).
    public function showLoginForm(Request $request)
    {
        return view('auth.login', ['codigoEquipo' => EquipoCliente::codigo($request)]);
    }

    public function login(Request $request) {
        $this->validateLogin($request);
        if ($this->hasTooManyLoginAttempts($request)) {
            $this->fireLockoutEvent($request);
            return $this->sendLockoutResponse($request);
        }
        $user = User::where('email', 'like', $request->input('email'))->with('tipo_usuario')->first();      
        if (isset($user) && Auth::attempt(['email' => $user->email, 'password' => $request->input('password')])) {
            // Equipo autorizado: si la ficha tiene un código, solo se entra desde ese equipo.
            if (!EquipoCliente::autorizado($user, $request)) {
                Auth::logout();
                return redirect('login')
                    ->withInput($request->only($this->username()))
                    ->with('sesion_cerrada', 'Este usuario solo puede iniciar sesión desde su equipo autorizado. '
                        . 'Código de este equipo: ' . EquipoCliente::codigo($request) . '.');
            }
            // Sesión única: no se permite entrar mientras siga abierta la sesión de otro dispositivo.
            if (!empty($user->sesion_unica) && $this->tieneSesionActiva($user, $request)) {
                Auth::logout();
                return redirect('login')
                    ->withInput($request->only($this->username()))
                    ->with('sesion_cerrada', self::MENSAJE_SESION_ACTIVA);
            }
            if( $user->tipo_usuario->valor != '1'){
                if(isset($user->ip) && $user->ip != null  && $user->ip != '' && $user->activar_ips){
                    $ips=explode(";", $user->ip);
                    $autorizado='NO';
                    foreach($ips as $ip){
                        if(trim($ip) == trim($request->ip())){
                            $autorizado='SI';
                        }
                    }

                    if($autorizado=='SI'){
                        SesionUsuario::create([
                            'fecha_sesion' => Carbon::now(),
                            'usuario_id' => $user->_id,
                            'direccion_ip' => $request->ip(),
                            'conexion' => 'S'
                        ]);
                        return $this->sendLoginResponse($request);
                    }
                    else{
                        Auth::logout();
                        return redirect('login');
                    }
                }else{
                    SesionUsuario::create([
                        'fecha_sesion' => Carbon::now(),
                        'usuario_id' => $user->_id,
                        'direccion_ip' => $request->ip(),
                        'conexion' => 'S'
                    ]);
                    return $this->sendLoginResponse($request);
                }
            }else{
                SesionUsuario::create([
                    'fecha_sesion' => Carbon::now(),
                    'usuario_id' => $user->_id,
                    'direccion_ip' => $request->ip(),
                    'conexion' => 'S'
                ]);
                return $this->sendLoginResponse($request);
            }
        }
        return $this->sendFailedLoginResponse($request);
    }

    public function logout(Request $request) {
        $user = UserControl::user();
        if (isset ($user)) {
            SesionUsuario::create([
                'fecha_sesion' => Carbon::now(),
                'usuario_id' => $user->_id,
                'direccion_ip' => $request->ip(),
                'conexion' => 'N'
            ]);
            // Sesión única: al cerrar sesión se libera el usuario para entrar desde otro dispositivo.
            if (!empty($user->sesion_unica) || !empty($user->sesion_token)) {
                $user->unset(['sesion_token', 'sesion_id']);
            }
            UserControl::logout();
        }
        return redirect(url('login'));
    }

    const MENSAJE_SESION_ACTIVA = 'Este usuario ya tiene una sesión abierta en otro dispositivo. '
        . 'Cierre sesión en ese dispositivo para poder ingresar aquí.';

    /**
     * true si la sesión registrada del usuario (sesion_id/sesion_token) sigue abierta:
     * existe, no ha expirado por inactividad y continúa autenticada con el mismo token.
     */
    private function tieneSesionActiva($user, Request $request)
    {
        if (empty($user->sesion_token) || empty($user->sesion_id))
            return false;
        if ($user->sesion_id === $request->session()->getId())
            return false;

        $store = $request->session();
        $raw = $store->getHandler()->read($user->sesion_id);
        if (empty($raw))
            return false;
        $datos = @unserialize($raw);
        if (!is_array($datos))
            return false;

        $claveLogin = Auth::guard()->getName();
        return isset($datos['sesion_token']) && $datos['sesion_token'] === $user->sesion_token
            && isset($datos[$claveLogin]) && (string) $datos[$claveLogin] === (string) $user->_id;
    }
}
