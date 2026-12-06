<?php

namespace App;

use Cookie;
use Illuminate\Http\Request;

/**
 * Código de equipo autorizado.
 *
 * El navegador no permite leer la dirección MAC del computador, así que cada navegador
 * recibe un código propio y permanente (cookie "equipo_codigo", formato XXXX-XXXX-XXXX).
 * Si el usuario tiene "equipo_autorizado" en su ficha, solo puede iniciar sesión desde el
 * navegador cuyo código coincide (ver LoginController@login). Campo vacío = sin restricción.
 */
class EquipoCliente
{
    const COOKIE = 'equipo_codigo';
    const MINUTOS = 5256000; // ~10 años

    // Código del equipo actual; si aún no tiene, lo crea y lo deja en la cookie.
    public static function codigo(Request $request)
    {
        $codigo = self::normalizar($request->cookie(self::COOKIE));
        if (strlen($codigo) !== 12) {
            $codigo = strtoupper(bin2hex(random_bytes(6)));
        }
        // Se renueva en cada uso para que no venza.
        Cookie::queue(Cookie::make(self::COOKIE, $codigo, self::MINUTOS, null, null, false, true));
        return self::formatear($codigo);
    }

    // Solo letras/números en mayúsculas (acepta XXXX-XXXX-XXXX, con espacios, guiones o dos puntos).
    public static function normalizar($valor)
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $valor));
    }

    public static function formatear($codigo)
    {
        $codigo = self::normalizar($codigo);
        return $codigo === '' ? '' : implode('-', str_split($codigo, 4));
    }

    // true si el usuario no tiene equipo autorizado o si el equipo actual es el autorizado.
    public static function autorizado($usuario, Request $request)
    {
        $autorizado = self::normalizar($usuario->equipo_autorizado);
        if ($autorizado === '')
            return true;
        return $autorizado === self::normalizar($request->cookie(self::COOKIE));
    }
}
