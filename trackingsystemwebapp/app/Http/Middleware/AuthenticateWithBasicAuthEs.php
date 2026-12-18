<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\AuthenticateWithBasicAuth;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

class AuthenticateWithBasicAuthEs extends AuthenticateWithBasicAuth
{
    /**
     * Override del mensaje por defecto "Invalid credentials."
     */
    protected function failedBasicResponse()
    {
        throw new UnauthorizedHttpException('Basic', 'Credenciales inválidas.');
    }
}
