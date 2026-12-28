@extends('layouts.app')
@section('title')
Control de Producción
@endsection
@section('styles')
<style>
    .cc-filtros label { display: block; }
    .cp-cuadro { margin-top: 24px; }
    .cp-cuadro h4 { margin: 0 0 10px; font-weight: 600; }
    .cp-color { display: inline-block; width: 12px; height: 12px; border-radius: 3px; margin: 0 4px 0 10px; vertical-align: -1px; }
    .cp-tabla > thead > tr > th, .cp-tabla > tbody > tr > td, .cp-tabla > tfoot > tr > td { vertical-align: middle; }
    .cp-tabla > thead > tr > th { background: #d9e2f3; color: #333; }
    .cp-tabla > tfoot > tr > td { font-weight: bold; border-top: 2px solid #999; }
    .cp-tabla .cp-num { text-align: right; white-space: nowrap; }
    .cp-tabla .cp-promedio { background: #fff3b0; }
    .cp-tabla .cp-neg { color: #c00; font-weight: bold; }
    .cp-tabla .cp-domingo > td { border-bottom: 2px solid #bbb; }
    .cp-tabla .cp-vacio > td { color: #aaa; }
</style>
@endsection
@section('content')
<div class="page-title">
    <div class="title_left"><h3>Control de Producción</h3></div>
</div>
<div class="clearfix"></div>
<div class="row">
    <div class="col-sm-12">
        <div class="x_panel">
            <div class="x_content">
                <form method="GET" action="{{ url('/control-produccion') }}" class="row cc-filtros">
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
                        <label for="desde">Desde (mes)</label>
                        <input type="month" name="desde" id="desde" class="form-control" pattern="20[0-9]{2}-(0[1-9]|1[0-2])" placeholder="AAAA-MM" value="{{ $filtros['desde'] }}" required />
                    </div>
                    <div class="col-md-2 col-sm-6 form-group">
                        <label for="hasta">Hasta (mes)</label>
                        <input type="month" name="hasta" id="hasta" class="form-control" pattern="20[0-9]{2}-(0[1-9]|1[0-2])" placeholder="AAAA-MM" value="{{ $filtros['hasta'] }}" required />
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
                    <div class="col-md-3 col-sm-6 form-group">
                        <label for="conductor">Conductor</label>
                        <select name="conductor" id="conductor" class="form-control cc-chosen">
                            <option value="">Todos</option>
                            @foreach($conductores as $c)
                                <option value="{{ $c->_id }}" {{ (string) $c->_id === $filtros['conductor'] ? 'selected' : '' }}>{{ $c->nombre }}</option>
                            @endforeach
                        </select>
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
                @elseif(!count($cuadros))
                    <div class="alert alert-info">No hay despachos con los filtros seleccionados.</div>
                @endif

                @foreach($cuadros as $cuadro)
                <div class="cp-cuadro">
                    <h4><i class="fa fa-calendar"></i> {{ ucfirst(mb_strtolower($cuadro['titulo'], 'UTF-8')) }}
                        @if($cuadro['nombre'] !== null)
                            <span class="cp-color" style="background: {{ $cuadro['color'] }};"></span>{{ $cuadro['nombre'] }}
                        @endif
                    </h4>
                    <div class="row">
                        <div class="col-md-9">
                            <div class="table-responsive">
                            <table class="table table-bordered table-hover table-condensed cp-tabla">
                                <thead>
                                    <tr>
                                        <th>Día</th>
                                        <th>Fecha</th>
                                        <th class="text-right">Buses laborados</th>
                                        <th class="text-right">Vueltas dadas</th>
                                        <th class="text-right" title="Suma de los puntos del sensor delantero de Caja Común">Puntos línea</th>
                                        <th class="text-right" title="Puntos / buses laborados">Promedio de producción diaria</th>
                                        <th class="text-right" title="Promedio de este mismo día de la semana en lo que va del mes">Promedio por día de la semana</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($cuadro['dias'] as $dia)
                                    <tr class="{{ $dia['semana'] === 7 ? 'cp-domingo' : '' }} {{ $dia['buses'] ? '' : 'cp-vacio' }}">
                                        <td>{{ mb_convert_case($dia['nombre'], MB_CASE_TITLE, 'UTF-8') }}</td>
                                        <td>{{ date('d/m/Y', strtotime($dia['dia'])) }}</td>
                                        <td class="cp-num">{{ $dia['buses'] ?: '-' }}</td>
                                        <td class="cp-num">{{ $dia['buses'] ? str_replace('.', ',', (string) $dia['vueltas']) : '-' }}</td>
                                        <td class="cp-num {{ $dia['puntos'] < 0 ? 'cp-neg' : '' }}">
                                            @if($dia['sin_puntos'])
                                                <i class="fa fa-exclamation-triangle text-warning" title="{{ $dia['sin_puntos'] }} de {{ $dia['buses'] }} buses sin puntos en Caja Común"></i>
                                            @endif
                                            {{ $dia['puntos'] === null ? '-' : $dia['puntos'] }}
                                        </td>
                                        <td class="cp-num">{{ $dia['promedio'] === null ? '-' : round($dia['promedio']) }}</td>
                                        <td class="cp-num">{{ $dia['promedio_semana'] === null ? '-' : round($dia['promedio_semana']) }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="2">Total del mes</td>
                                        <td class="cp-num">{{ $cuadro['totales']['buses'] }}</td>
                                        <td class="cp-num">{{ str_replace('.', ',', (string) $cuadro['totales']['vueltas']) }}</td>
                                        <td class="cp-num">{{ $cuadro['totales']['puntos'] === null ? '-' : $cuadro['totales']['puntos'] }}</td>
                                        <td class="cp-num cp-promedio" colspan="2">Promedio mensual: {{ $cuadro['totales']['promedio'] === null ? '-' : round($cuadro['totales']['promedio']) }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                            </div>
                            @if($cuadro['totales']['sin_puntos'])
                                <p class="text-muted"><i class="fa fa-exclamation-triangle text-warning"></i>
                                    Días con buses que aún no tienen puntos en Caja Común (falta el contador manual inicial o final): su promedio puede salir más bajo.
                                    Los días sin ningún punto no entran en los promedios.</p>
                            @endif
                        </div>
                        <div class="col-md-3">
                            <table class="table table-bordered table-condensed cp-tabla">
                                <thead><tr><th>Día</th><th class="text-right">Promedio por día</th></tr></thead>
                                <tbody>
                                    @foreach($cuadro['semana'] as $resumen)
                                    <tr>
                                        <td>{{ mb_convert_case($resumen['nombre'], MB_CASE_TITLE, 'UTF-8') }}</td>
                                        <td class="cp-num">{{ $resumen['promedio'] === null ? '-' : round($resumen['promedio']) }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
@include('partials.filtros-unidades')
@endsection
