@extends('layouts.app')
@section('title')
Días Trabajados
@endsection
@php
    $duracion = function ($s) { return \App\Services\DiasTrabajadosService::duracion($s); };
    $porcentaje = function ($t) { return $t['porcentaje'] === null ? '-' : round($t['porcentaje']) . '%'; };
    $porIgnicion = $filtros['criterio'] === 'ignicion';
    $iniciales = [1 => 'Lu', 'Ma', 'Mi', 'Ju', 'Vi', 'Sá', 'Do'];
@endphp
@section('styles')
<style>
    .cc-filtros label { display: block; }
    .dt-resumen { display: flex; flex-wrap: wrap; margin: 16px 0 4px; }
    .dt-resumen > div { margin: 0 32px 8px 0; }
    .dt-resumen strong { display: block; font-size: 24px; line-height: 1.2; color: #333; }
    .dt-leyenda { margin: 8px 0; color: #555; }
    .dt-leyenda span { margin-right: 16px; white-space: nowrap; }
    .dt-leyenda i.dt-muestra { display: inline-block; width: 14px; height: 14px; border-radius: 3px; vertical-align: -2px; margin-right: 4px; }
    .dt-grupo { margin: 18px 0 8px; font-weight: 600; font-size: 15px; }
    .dt-color { display: inline-block; width: 12px; height: 12px; border-radius: 3px; margin-right: 4px; vertical-align: -1px; }
    .dt-scroll { max-height: 80vh; overflow: auto; border: 1px solid #ccc; }
    /* Bordes separados: con "collapse" el encabezado y la columna fijos los pierden al hacer scroll. */
    .dt-tabla { border-collapse: separate; border-spacing: 0; margin: 0; width: auto; min-width: 100%; }
    .dt-tabla > thead > tr > th, .dt-tabla > tbody > tr > td, .dt-tabla > tfoot > tr > td {
        border: solid #ddd; border-width: 0 1px 1px 0; padding: 5px 6px; text-align: center; vertical-align: middle; white-space: nowrap; }
    .dt-tabla > thead > tr > th { position: sticky; top: 0; z-index: 2; background: #d9e2f3; color: #333; }
    .dt-tabla > thead > tr > th small { display: block; font-weight: normal; }
    .dt-tabla .dt-unidad { position: sticky; left: 0; z-index: 1; background: #fff; text-align: left !important; color: #333; }
    .dt-tabla > thead > tr > th.dt-unidad { z-index: 3; background: #d9e2f3; }
    .dt-tabla > tfoot > tr > td { background: #f2f2f2 !important; font-weight: bold; color: #333; }
    .dt-tabla .dt-celda { min-width: 34px; }
    .dt-si, .dt-tabla td.dt-si { background: #1e8e3e; color: #fff; }
    .dt-no, .dt-tabla td.dt-no { background: #d93025; color: #fff; }
    .dt-nada, .dt-tabla td.dt-nada { background: #ededed; color: #666; }
</style>
@endsection
@section('content')
<div class="page-title">
    <div class="title_left"><h3>Días Trabajados</h3></div>
</div>
<div class="clearfix"></div>
<div class="row">
    <div class="col-sm-12">
        <div class="x_panel">
            <div class="x_content">
                <form method="GET" action="{{ url('/dias-trabajados') }}" class="row cc-filtros">
                    <div class="col-md-3 col-sm-6 form-group" {!! $cooperativas->count() === 1 ? 'style="display:none;"' : '' !!}>
                        <label for="cooperativa">Cooperativa</label>
                        <select name="cooperativa" id="cooperativa" class="form-control cc-chosen">
                            <option value="">Seleccione...</option>
                            @foreach($cooperativas as $c)
                                <option value="{{ $c->_id }}" {{ (string) $c->_id === $filtros['cooperativa'] ? 'selected' : '' }}>{{ $c->descripcion }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 col-sm-6 form-group">
                        <label for="periodo">Período</label>
                        <select name="periodo" id="periodo" class="form-control">
                            @foreach(\App\Http\Controllers\DiasTrabajadosController::PERIODOS as $valor => $nombre)
                                <option value="{{ $valor }}" {{ $valor === $filtros['periodo'] ? 'selected' : '' }}>{{ $nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    @foreach(['desde' => 'Desde', 'hasta' => 'Hasta'] as $campo => $nombre)
                    <div class="col-md-2 col-sm-6 form-group dt-rango" {!! $filtros['periodo'] === 'rango' ? '' : 'style="display:none;"' !!}>
                        <label for="{{ $campo }}">{{ $nombre }}</label>
                        <input type="date" name="{{ $campo }}" id="{{ $campo }}" class="form-control" value="{{ $filtros[$campo] }}" max="{{ $hoy }}" required {{ $filtros['periodo'] === 'rango' ? '' : 'disabled' }} />
                    </div>
                    @endforeach
                    <div class="col-md-2 col-sm-6 form-group">
                        <label for="criterio">Trabajado según</label>
                        <select name="criterio" id="criterio" class="form-control">
                            @foreach(\App\Http\Controllers\DiasTrabajadosController::CRITERIOS as $valor => $nombre)
                                <option value="{{ $valor }}" {{ $valor === $filtros['criterio'] ? 'selected' : '' }}>{{ $nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 col-sm-6 form-group dt-minimo" {!! $porIgnicion ? '' : 'style="display:none;"' !!}>
                        <label for="minimo" title="Con menos tiempo encendida, el día cuenta como no trabajado">Mínimo encendida (min)</label>
                        <input type="number" name="minimo" id="minimo" class="form-control" min="0" max="1440" value="{{ $filtros['minimo'] }}" required {{ $porIgnicion ? '' : 'disabled' }} />
                    </div>
                    <div class="col-md-2 col-sm-6 form-group">
                        <label for="grupo">Grupo</label>
                        <select name="grupo" id="grupo" class="form-control cc-chosen" {{ $grupos->count() ? '' : 'disabled' }}>
                            <option value="">{{ $grupos->count() ? 'Todos' : 'Sin grupos' }}</option>
                            @foreach($grupos as $g)
                                <option value="{{ $g->_id }}" {{ (string) $g->_id === $filtros['grupo'] ? 'selected' : '' }}>{{ $g->nombre }}</option>
                            @endforeach
                            @if($grupos->count())
                                <option value="SIN" {{ $filtros['grupo'] === 'SIN' ? 'selected' : '' }}>Sin grupo</option>
                            @endif
                        </select>
                    </div>
                    <div class="col-md-2 col-sm-6 form-group">
                        <label for="mostrar">Mostrar</label>
                        <select name="mostrar" id="mostrar" class="form-control">
                            @foreach(\App\Http\Controllers\DiasTrabajadosController::MOSTRAR as $valor => $nombre)
                                <option value="{{ $valor }}" {{ (string) $valor === $filtros['mostrar'] ? 'selected' : '' }}>{{ $nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 col-sm-6 form-group">
                        <label style="display: inline-block;">Unidades</label>
                        <label style="display: inline-block; font-weight: normal; margin-left: 4px;"><input type="checkbox" id="todas_unidades" {{ count($filtros['unidades']) ? '' : 'checked' }} /> Todas</label>
                        <div id="unidades_div" {!! count($filtros['unidades']) ? '' : 'style="display: none;"' !!}>
                            <select name="unidades[]" id="unidades" class="form-control" multiple {{ count($filtros['unidades']) ? '' : 'disabled' }}>
                                @foreach($unidades as $u)
                                    <option value="{{ $u->_id }}" {{ in_array((string) $u->_id, $filtros['unidades'], true) ? 'selected' : '' }}>{{ $u->descripcion }} {{ $u->placa }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4 col-sm-6 form-group">
                        <label>&nbsp;</label>
                        <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> Buscar</button>
                        <button type="submit" name="exportar" value="1" class="btn btn-success"><i class="fa fa-file-excel-o"></i> Exportar a Excel</button>
                    </div>
                </form>

                @if($error)
                    <div class="alert alert-danger">{{ $error }}</div>
                @elseif($cooperativa == null)
                    <div class="alert alert-info">Seleccione una cooperativa.</div>
                @elseif(!$reporte['unidades'])
                    <div class="alert alert-info">No hay unidades con los filtros seleccionados.</div>
                @else
                    @php $unDia = count($reporte['dias']) === 1; @endphp
                    <div class="dt-resumen">
                        <div>Período<strong>{{ date('d/m/Y', strtotime($reporte['dias'][0])) }}{{ $unDia ? '' : ' - ' . date('d/m/Y', strtotime(end($reporte['dias']))) }}</strong></div>
                        <div>Unidades<strong>{{ $reporte['unidades'] }}</strong></div>
                        <div>{{ $unDia ? 'Trabajaron' : 'Días trabajados' }}<strong>{{ $reporte['totales']['si'] }}</strong></div>
                        <div>{{ $unDia ? 'No trabajaron' : 'Días no trabajados' }}<strong>{{ $reporte['totales']['no'] }}</strong></div>
                        <div>% trabajado<strong>{{ $porcentaje($reporte['totales']) }}</strong></div>
                    </div>
                    <div class="dt-leyenda">
                        <span><i class="dt-muestra dt-si"></i>Trabajó{{ $unDia ? '' : ($porIgnicion ? ' (horas encendida)' : ' (número de despachos)') }}</span>
                        <span><i class="dt-muestra dt-no"></i>No trabajó</span>
                        <span><i class="dt-muestra dt-nada"></i>Sin datos (no cuenta en los totales)</span>
                    </div>
                    @if($porIgnicion && $reporte['totales']['sin_datos'])
                        <p class="text-muted"><i class="fa fa-info-circle"></i> Hay días sin datos de ignición: la unidad no la reporta o el día es anterior al inicio del registro diario.</p>
                    @endif

                    @foreach($reporte['grupos'] as $grupo)
                    @if($grupo['nombre'] !== null)
                        <div class="dt-grupo"><span class="dt-color" style="background: {{ $grupo['color'] }};"></span> {{ $grupo['nombre'] }}</div>
                    @endif
                    <div class="dt-scroll">
                    <table class="table dt-tabla">
                        @if($unDia)
                        <thead>
                            <tr><th class="dt-unidad">Unidad</th><th>Estado</th><th>Despachos</th><th>Tiempo encendida</th><th>Tiempo apagada</th></tr>
                        </thead>
                        <tbody>
                            @foreach($grupo['filas'] as $fila)
                            @php $celda = reset($fila['celdas']); @endphp
                            <tr>
                                <td class="dt-unidad">{{ $fila['unidad'] }}</td>
                                @if($celda['trabajo'] === null)
                                    <td class="dt-nada">Sin datos</td>
                                @else
                                    <td class="{{ $celda['trabajo'] ? 'dt-si' : 'dt-no' }}"><i class="fa {{ $celda['trabajo'] ? 'fa-check' : 'fa-times' }}"></i> {{ $celda['trabajo'] ? 'Trabajó' : 'No trabajó' }}</td>
                                @endif
                                <td>{{ $celda['despachos'] }}</td>
                                <td>{{ $duracion($celda['encendido']) }}</td>
                                <td>{{ $duracion($celda['apagado']) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr><td class="dt-unidad">Trabajaron</td><td colspan="4">{{ $grupo['totales']['si'] }} de {{ $grupo['totales']['si'] + $grupo['totales']['no'] }} ({{ $porcentaje($grupo['totales']) }})</td></tr>
                        </tfoot>
                        @else
                        <thead>
                            <tr>
                                <th class="dt-unidad">Unidad</th>
                                @foreach($reporte['dias'] as $dia)
                                <th title="{{ date('d/m/Y', strtotime($dia)) }}{{ $dia === $hoy ? ' (día en curso)' : '' }}"><small>{{ $iniciales[date('N', strtotime($dia))] }}</small>{{ date('d/m', strtotime($dia)) }}</th>
                                @endforeach
                                <th>Trabajados</th><th>No trabajados</th><th>%</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($grupo['filas'] as $fila)
                            <tr>
                                <td class="dt-unidad">{{ $fila['unidad'] }}</td>
                                @foreach($fila['celdas'] as $dia => $celda)
                                <td class="dt-celda {{ $celda['trabajo'] === null ? 'dt-nada' : ($celda['trabajo'] ? 'dt-si' : 'dt-no') }}" title="{{ $fila['unidad'] }} - {{ date('d/m/Y', strtotime($dia)) }}: {{ $celda['trabajo'] === null ? 'sin datos' : ($celda['trabajo'] ? 'trabajó' : 'no trabajó') }}. Despachos: {{ $celda['despachos'] }}. Encendida: {{ $duracion($celda['encendido']) }}. Apagada: {{ $duracion($celda['apagado']) }}.">{!! $celda['trabajo'] === null ? '-' : (!$celda['trabajo'] ? '&#10005;' : ($porIgnicion ? str_replace('.', ',', (string) round($celda['encendido'] / 3600, 1)) : $celda['despachos'])) !!}</td>
                                @endforeach
                                <td><strong>{{ $fila['totales']['si'] }}</strong></td>
                                <td><strong>{{ $fila['totales']['no'] }}</strong></td>
                                <td>{{ $porcentaje($fila['totales']) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td class="dt-unidad">Unidades que trabajaron</td>
                                @foreach($grupo['por_dia'] as $total)
                                <td title="{{ $total['si'] }} de {{ $total['si'] + $total['no'] }} unidades">{{ $total['si'] }}</td>
                                @endforeach
                                <td>{{ $grupo['totales']['si'] }}</td>
                                <td>{{ $grupo['totales']['no'] }}</td>
                                <td>{{ $porcentaje($grupo['totales']) }}</td>
                            </tr>
                        </tfoot>
                        @endif
                    </table>
                    </div>
                    @endforeach
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
@include('partials.filtros-unidades')
<script>
    // Fechas solo para "Rango de fechas" y tiempo mínimo solo para ignición.
    function alternar(select, valor, campos) {
        $(select).on('change', function () {
            var activo = this.value === valor;
            $(campos).toggle(activo).find('input').prop('disabled', !activo);
        });
    }
    alternar('#periodo', 'rango', '.dt-rango');
    alternar('#criterio', 'ignicion', '.dt-minimo');
</script>
@endsection
