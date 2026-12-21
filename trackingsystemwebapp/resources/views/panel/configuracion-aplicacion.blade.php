@extends('layouts.app')

@section('title')
    Configuraciones — Aplicación
@endsection

@section('styles')
<style>
    .cfg-app .plataforma-titulo { font-size: 15px; font-weight: bold; margin: 0 0 12px; }
    .cfg-app .plataforma-titulo i { width: 18px; }
    .cfg-app .ayuda { color: #777; font-size: 12px; margin-top: 4px; }
    .cfg-app .estado-bloqueo { margin-left: 6px; }
</style>
@endsection

@section('content')
    <div class="page-title">
        <div class="title_left">
            <h3>Configuraciones — Aplicación</h3>
        </div>
    </div>

    <div class="clearfix"></div>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">Revise los campos marcados.</div>
    @endif

    <div class="row cfg-app">
        <div class="col-sm-12">
            <div class="x_panel">
                <div class="x_title">
                    <h2>Actualización obligatoria de la app móvil</h2>
                    <div class="clearfix"></div>
                </div>
                <div class="x_content">
                    <p>
                        Al abrir la app (y al volver a ella) se compara el <strong>build instalado</strong> con el
                        <strong>build mínimo</strong> de su plataforma. Si el instalado es menor, la app se bloquea
                        y muestra la pantalla <em>Nueva versión disponible</em> con el botón <em>Actualizar</em>,
                        que abre la URL indicada.
                    </p>
                    <p class="ayuda">
                        El build es el número después del <code>+</code> en la versión de la app
                        (<code>version: 1.0.3+20</code> en <code>pubspec.yaml</code> → build <strong>20</strong>;
                        en Android es el <em>versionCode</em>). Use <strong>0</strong> para no exigir actualización.
                    </p>

                    <form action="{{ route('configuracion-aplicacion.update') }}" method="POST" class="form-horizontal" style="margin-top: 15px;">
                        {{ csrf_field() }}

                        <div class="row">
                            @foreach ([['android', 'Android', 'fa-android', 'https://play.google.com/store/apps/details?id=...'], ['ios', 'iOS', 'fa-apple', 'https://apps.apple.com/app/id...']] as [$p, $nombre, $icono, $ejemploUrl])
                                @php
                                    $build = (int) old($p . '_build_minimo', $config->{$p . '_build_minimo'} ?? 0);
                                @endphp
                                <div class="col-md-6">
                                    <div class="well" style="background: #fafafa;">
                                        <div class="plataforma-titulo">
                                            <i class="fa {{ $icono }}"></i> {{ $nombre }}
                                            @if ($build > 0)
                                                <span class="label label-warning estado-bloqueo">Exige build ≥ {{ $build }}</span>
                                            @else
                                                <span class="label label-default estado-bloqueo">Sin actualización obligatoria</span>
                                            @endif
                                        </div>
                                        <div class="form-group{{ $errors->has($p . '_build_minimo') ? ' has-error' : '' }}">
                                            <label class="control-label col-sm-4" for="{{ $p }}_build_minimo">Build mínimo</label>
                                            <div class="col-sm-8">
                                                <input type="number" min="0" step="1" class="form-control" required
                                                       id="{{ $p }}_build_minimo" name="{{ $p }}_build_minimo" value="{{ $build }}">
                                                @if ($errors->has($p . '_build_minimo'))
                                                    <span class="help-block"><strong>{{ $errors->first($p . '_build_minimo') }}</strong></span>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="form-group{{ $errors->has($p . '_url') ? ' has-error' : '' }}" style="margin-bottom: 0;">
                                            <label class="control-label col-sm-4" for="{{ $p }}_url">URL de actualización</label>
                                            <div class="col-sm-8">
                                                <input type="url" class="form-control" maxlength="500" placeholder="{{ $ejemploUrl }}"
                                                       id="{{ $p }}_url" name="{{ $p }}_url" value="{{ old($p . '_url', $config->{$p . '_url'}) }}">
                                                @if ($errors->has($p . '_url'))
                                                    <span class="help-block"><strong>{{ $errors->first($p . '_url') }}</strong></span>
                                                @else
                                                    <div class="ayuda">Tienda de aplicaciones o enlace de descarga.</div>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="form-group{{ $errors->has('mensaje') ? ' has-error' : '' }}">
                            <label class="control-label col-md-2 col-sm-3" for="mensaje">Mensaje (opcional)</label>
                            <div class="col-md-8 col-sm-9">
                                <textarea class="form-control" rows="3" maxlength="500" id="mensaje" name="mensaje"
                                          placeholder="Ej.: Esta versión incluye la nueva pantalla de despachos en línea.">{{ old('mensaje', $config->mensaje) }}</textarea>
                                @if ($errors->has('mensaje'))
                                    <span class="help-block"><strong>{{ $errors->first('mensaje') }}</strong></span>
                                @else
                                    <div class="ayuda">Se muestra en la pantalla de actualización de la app.</div>
                                @endif
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="col-md-offset-2 col-sm-offset-3 col-md-8 col-sm-9">
                                <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Guardar</button>
                                @if ($config->exists && $config->updated_at)
                                    <span class="ayuda" style="margin-left: 10px;">
                                        Última modificación: {{ $config->updated_at->format('Y-m-d H:i') }}
                                        @if (!empty($config->actualizado_por)) por {{ $config->actualizado_por }} @endif
                                    </span>
                                @endif
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
<script>
    // Confirmación: subir el build mínimo bloquea a los usuarios con versiones anteriores.
    $('.cfg-app form').on('submit', function () {
        var exige = ['android', 'ios'].filter(function (p) {
            return parseInt($('#' + p + '_build_minimo').val(), 10) > 0;
        });
        if (!exige.length) return true;
        return confirm('Las apps con un build menor al mínimo quedarán bloqueadas hasta actualizar. ¿Guardar la configuración?');
    });
</script>
@endsection
