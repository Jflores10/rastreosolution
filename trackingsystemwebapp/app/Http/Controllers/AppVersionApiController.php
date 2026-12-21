<?php

namespace App\Http\Controllers;

use App\ConfiguracionApp;
use Illuminate\Http\Request;

/**
 * API v2 pública (sin autenticación: la app la consulta antes del login).
 * Devuelve el build mínimo y la URL de actualización de la plataforma pedida.
 */
class AppVersionApiController extends Controller
{
    public function show(Request $request)
    {
        $plataforma = strtolower(trim((string) $request->input('plataforma', 'android')));
        if (!in_array($plataforma, ConfiguracionApp::PLATAFORMAS, true)) {
            return response()->json([
                'error' => true,
                'api_version' => 'v2',
                'message' => 'Plataforma no soportada.',
            ], 422);
        }

        return response()->json(['error' => false, 'api_version' => 'v2']
            + ConfiguracionApp::actual()->paraPlataforma($plataforma));
    }
}
