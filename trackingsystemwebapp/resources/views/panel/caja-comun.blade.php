@extends('layouts.app')
@section('title')
Caja Común
@endsection
@section('styles')
<style>
    .cc-scroll { max-height: 90vh; overflow: auto; }
    .cc-scroll .caja-comun > thead { position: sticky; top: 0; z-index: 2; }
    .cc-scroll .caja-comun > thead > tr > th { background: #fff; }
    .cc-dia { margin: 20px 0 8px; font-size: 16px; font-weight: 600; }
    .cc-grupo { margin: 10px 0 6px; font-weight: 600; }
    .cc-grupo .cc-color { display: inline-block; width: 12px; height: 12px; border-radius: 3px; margin-right: 4px; vertical-align: -1px; }
    .caja-comun > tbody > tr > td, .caja-comun > thead > tr > th { vertical-align: middle; }
    /* Bordes separados: con "collapse" el encabezado fijo los pierde al hacer scroll. */
    .cc-scroll .caja-comun { border-collapse: separate; border-spacing: 0; border: solid #ccc; border-width: 1px 0 0 1px; }
    .cc-scroll .caja-comun > thead > tr > th, .cc-scroll .caja-comun > tbody > tr > td { border: solid #ccc; border-width: 0 1px 1px 0; }
    .caja-comun .cc-num { text-align: right; white-space: nowrap; }
    .caja-comun .cc-neg { color: #c00; font-weight: bold; }
    .cc-filtros label { display: block; }
</style>
@endsection
@section('content')
<div class="page-title">
    <div class="title_left"><h3>Caja Común</h3></div>
</div>
<div class="clearfix"></div>
<div class="row">
    <div class="col-sm-12">
        <div class="x_panel">
            <div class="x_content">
                <form method="GET" action="{{ url('/caja-comun') }}" class="row cc-filtros">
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
                        <label for="desde">Desde</label>
                        <input type="date" name="desde" id="desde" class="form-control" value="{{ $filtros['desde'] }}" required />
                    </div>
                    <div class="col-md-2 col-sm-6 form-group">
                        <label for="hasta">Hasta</label>
                        <input type="date" name="hasta" id="hasta" class="form-control" value="{{ $filtros['hasta'] }}" required />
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
                @elseif(!count($dias))
                    <div class="alert alert-info">No hay despachos con los filtros seleccionados.</div>
                @endif

                @if(count($dias))
                <div class="cc-scroll">
                @foreach($dias as $dia)
                    <h4 class="cc-dia"><i class="fa fa-calendar"></i> {{ ucfirst(mb_strtolower($dia['titulo'], 'UTF-8')) }}</h4>
                    @foreach($dia['grupos'] as $grupo)
                    @if($grupo['nombre'] !== null)
                        <div class="cc-grupo"><span class="cc-color" style="background: {{ $grupo['color'] }};"></span> {{ $grupo['nombre'] }}</div>
                    @endif
                        <table class="table table-striped table-hover caja-comun">
                            <thead>
                                <tr>
                                    <th rowspan="2">Fecha</th>
                                    <th rowspan="2">Unidad</th>
                                    <th rowspan="2">Conductor</th>
                                    <th rowspan="2" class="text-center">Vueltas</th>
                                    <th colspan="4" class="text-center">Sensor delantero</th>
                                    <th colspan="3" class="text-center">Sensor posterior 2</th>
                                    <th colspan="3" class="text-center">Sensor posterior 3</th>
                                </tr>
                                <tr>
                                    @foreach(['Inicial', 'Final', 'Puntos', 'Valor producción', 'Inicial', 'Final', 'Puntos', 'Inicial', 'Final', 'Puntos'] as $columna)
                                    <th class="cc-num">{{ $columna }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($grupo['filas'] as $fila)
                                <tr>
                                    <td>{{ date('d/m/Y', strtotime($fila['dia'])) }}</td>
                                    <td>{{ $fila['unidad'] }}</td>
                                    <td>{{ $fila['conductor'] }}</td>
                                    <td class="text-center">
                                        {{ str_replace('.', ',', (string) $fila['vueltas']) }}
                                        @if($fila['medias_ida'] || $fila['medias_retorno'])
                                        <br><small class="text-muted" title="Despachos de media vuelta (cuentan 0,5)">
                                            {{ implode(' · ', array_filter([
                                                $fila['medias_ida'] ? $fila['medias_ida'] . ' ½ ida' : null,
                                                $fila['medias_retorno'] ? $fila['medias_retorno'] . ' ½ ret.' : null,
                                            ])) }}
                                        </small>
                                        @endif
                                    </td>
                                    @foreach(['inicial', 'final', 'puntos', 'valor', 'inicial_2', 'final_2', 'puntos_2', 'inicial_3', 'final_3', 'puntos_3'] as $campo)
                                    <td class="cc-num {{ $fila[$campo] < 0 ? 'cc-neg' : '' }}">{{ $fila[$campo] === null ? '-' : ($campo === 'valor' ? number_format($fila[$campo], 2, '.', '') : $fila[$campo]) }}</td>
                                    @endforeach
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endforeach
                @endforeach
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
<script>
    $('.cc-chosen').chosen({ width: '100%', search_contains: true });
    $('#unidades').select2({ width: '100%', placeholder: 'Seleccione unidades...' });

    // "Todas" por defecto; al desmarcar se eligen las unidades (igual que Despachos en línea).
    $('#todas_unidades').on('change', function () {
        $('#unidades_div').toggle(!this.checked);
        $('#unidades').prop('disabled', this.checked);
    });
    $('.cc-filtros').on('submit', function (e) {
        if (!$('#todas_unidades').is(':checked') && !($('#unidades').val() || []).length) {
            e.preventDefault();
            alert('Seleccione al menos una unidad o marque "Todas".');
        }
    });

    // Grupos, unidades y conductores de la cooperativa seleccionada.
    function llenar(select, opciones, primera) {
        select.empty();
        if (primera !== null) select.append($('<option>', { value: '', text: primera }));
        opciones.forEach(function (o) { select.append($('<option>', { value: o.id, text: o.texto })); });
    }
    function cargarFiltros(data) {
        var grupos = data.grupos.length ? data.grupos.concat([{ id: 'SIN', texto: 'Sin grupo' }]) : [];
        llenar($('#grupo'), grupos, grupos.length ? 'Todos' : 'Sin grupos');
        $('#grupo').prop('disabled', !grupos.length).trigger('chosen:updated');
        llenar($('#unidades'), data.unidades, null);
        $('#unidades').trigger('change');
        $('#todas_unidades').prop('checked', true).trigger('change');
        llenar($('#conductor'), data.conductores, 'Todos');
        $('#conductor').trigger('chosen:updated');
    }
    $('#cooperativa').on('change', function () {
        var coop = this.value;
        cargarFiltros({ grupos: [], unidades: [], conductores: [] });
        if (!coop) return;
        $.get('{{ url('/caja-comun/filtros') }}/' + coop, function (data) {
            if ($('#cooperativa').val() === coop) cargarFiltros(data);
        }, 'json').fail(function () {
            alert('No se pudieron cargar los grupos y unidades de la cooperativa.');
        });
    });
</script>
@endsection
