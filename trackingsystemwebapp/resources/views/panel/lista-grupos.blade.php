@extends('layouts.app')
@section('title')
Grupos de unidades
@endsection
@section('styles')
<style>
    .grupo-color { display: inline-block; width: 16px; height: 16px; border-radius: 3px; border: 1px solid rgba(0,0,0,.2); vertical-align: middle; }
    #form .select2-container { width: 100% !important; }
    #form .select2-selection--multiple { min-height: 34px; }
    #div-unidades .help-block { margin-bottom: 0; }
    .grupos-tabla td { vertical-align: middle !important; }
</style>
@endsection
@section('content')
<div class="page-title">
    <div class="title_left">
        <h3>Grupos de unidades</h3>
    </div>
</div>
<div class="clearfix"></div>
<div class="row">
    <div class="col-md-12 col-sm-12 col-xs-12">
    <div class="x_panel">
        <div class="x_title">
            <h2>Lista de grupos</h2>
            <div class="clearfix"></div>
        </div>
        <div class="x_content">
            <button onclick="nuevoGrupo();" type="button" class="btn btn-default"><i class="fa fa-plus"></i> Crear nuevo</button>
            <br /><br />
            <form method="GET" action="{{ url('/grupos') }}" class="form-inline" style="margin-bottom: 10px;">
                @if($esSuperadmin)
                <div class="form-group" style="margin-right: 8px;">
                    <select name="cooperativa" class="form-control" onchange="this.form.submit();">
                        <option value="">Todas las cooperativas</option>
                        @foreach($cooperativas as $c)
                            <option value="{{ $c->_id }}" {{ (string) $c->_id === $cooperativaId ? 'selected' : '' }}>{{ $c->descripcion }}</option>
                        @endforeach
                    </select>
                </div>
                @endif
                <div class="form-group">
                    <div class="input-group">
                        <input name="search" type="text" class="form-control" placeholder="Buscar por nombre" value="{{ $search }}">
                        <span class="input-group-btn">
                            <button class="btn btn-primary" type="submit" style="margin: 0;"><i class="fa fa-search"></i></button>
                        </span>
                    </div>
                </div>
            </form>

            @if ($grupos->count() > 0)
            <div class="table-responsive">
                <table class="table grupos-tabla">
                    <tr>
                        <th></th>
                        <th>Color</th>
                        <th>Nombre</th>
                        <th>Descripción</th>
                        @if($esSuperadmin)<th>Cooperativa</th>@endif
                        <th>Unidades</th>
                        <th>Orden</th>
                        <th>Estado</th>
                        <th>Fecha de modificación</th>
                        <th>Usuario modificador</th>
                        <th></th>
                    </tr>
                    @foreach ($grupos as $grupo)
                        @php
                            $coop = isset($nombresCooperativas[(string) $grupo->cooperativa_id]) ? $nombresCooperativas[(string) $grupo->cooperativa_id] : null;
                        @endphp
                        <tr class="{{ ($grupo->estado == 'I') ? 'danger' : '' }}">
                            <td><button onclick="editarGrupo('{{ $grupo->_id }}');" class="btn btn-primary btn-sm" title="Editar"><i class="fa fa-edit"></i></button></td>
                            <td><span class="grupo-color" style="background: {{ \App\Grupo::normalizarColor($grupo->color) }};"></span></td>
                            <td><strong>{{ $grupo->nombre }}</strong></td>
                            <td>{{ $grupo->descripcion }}</td>
                            @if($esSuperadmin)
                            <td>
                                {{ $coop ? $coop->descripcion : '-' }}
                                @if($coop && $coop->maneja_grupos !== true)
                                    <i class="fa fa-exclamation-triangle text-warning" title="Esta cooperativa no tiene activada la opción 'Organizar unidades por grupos': el grupo no se mostrará en el mapa."></i>
                                @endif
                            </td>
                            @endif
                            <td><span class="badge">{{ isset($cantidades[(string) $grupo->_id]) ? $cantidades[(string) $grupo->_id] : 0 }}</span></td>
                            <td>{{ $grupo->orden }}</td>
                            <td>{{ ($grupo->estado == 'I') ? 'Inactivo' : 'Activo' }}</td>
                            <td>{{ $grupo->updated_at }}</td>
                            <td>{{ ($grupo->modificador != null) ? $grupo->modificador->name : '' }}</td>
                            <td><button onclick="eliminarGrupo('{{ $grupo->_id }}', {{ json_encode($grupo->nombre, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }});" class="btn btn-danger btn-sm" title="Eliminar"><i class="fa fa-trash"></i></button></td>
                        </tr>
                    @endforeach
                </table>
            </div>
                {{ $grupos->links() }}
            @else
                <div class="alert alert-info">
                    <strong>No se encontraron grupos.</strong>
                </div>
            @endif
        </div>
      </div>
   </div>
</div>

<!-- Modal crear / editar -->
<div class="modal fade" id="form" tabindex="-1" role="dialog" aria-labelledby="modalLabel">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        <h4 class="modal-title" id="modalLabel">Grupo</h4>
      </div>
      <div class="modal-body">
          <div class="form-horizontal">
              <div id="div-cooperativa_id" class="form-group" style="{{ $esSuperadmin ? '' : 'display:none;' }}">
                  <label for="g_cooperativa_id" class="col-sm-2 control-label">Cooperativa</label>
                  <div class="col-sm-10">
                      <select id="g_cooperativa_id" class="form-control">
                          @if($esSuperadmin)<option value="">Seleccione...</option>@endif
                          @foreach($cooperativas as $c)
                              <option value="{{ $c->_id }}" data-grupos="{{ $c->maneja_grupos === true ? '1' : '0' }}">{{ $c->descripcion }}</option>
                          @endforeach
                      </select>
                      <span class="help-block" id="span_cooperativa_id"></span>
                      <div class="alert alert-warning" id="aviso_sin_grupos" style="display:none; margin: 5px 0 0; padding: 6px 10px;">
                          <i class="fa fa-exclamation-triangle"></i> Esta cooperativa no tiene activada la opción
                          <strong>"Organizar unidades por grupos"</strong>; actívela en Cooperativas para ver los grupos en el mapa.
                      </div>
                  </div>
              </div>
              <div id="div-nombre" class="form-group">
                  <label for="g_nombre" class="col-sm-2 control-label">Nombre</label>
                  <div class="col-sm-10">
                      <input id="g_nombre" class="form-control" type="text" maxlength="100" placeholder="Ej.: Grupo 1, Flota norte..." />
                      <span class="help-block" id="span_nombre"></span>
                  </div>
              </div>
              <div id="div-descripcion" class="form-group">
                  <label for="g_descripcion" class="col-sm-2 control-label">Descripción</label>
                  <div class="col-sm-10">
                      <textarea id="g_descripcion" class="form-control" rows="2" maxlength="255" placeholder="Opcional"></textarea>
                      <span class="help-block" id="span_descripcion"></span>
                  </div>
              </div>
              <div class="form-group">
                  <label for="g_color" class="col-sm-2 control-label">Color</label>
                  <div class="col-sm-3">
                      <input id="g_color" class="form-control" type="color" value="#2A62BC" style="padding: 2px; height: 34px;" />
                  </div>
                  <label for="g_orden" class="col-sm-2 control-label">Orden</label>
                  <div class="col-sm-2" id="div-orden">
                      <input id="g_orden" class="form-control" type="number" min="0" step="1" value="0" title="Posición del grupo en el listado (menor primero)" />
                  </div>
                  <div class="col-sm-3">
                      <div class="checkbox">
                          <label><input type="checkbox" id="g_activo" checked /> Activo</label>
                      </div>
                  </div>
                  <div class="col-sm-10 col-sm-offset-2"><span class="help-block" id="span_orden"></span></div>
              </div>
              <div id="div-unidades" class="form-group">
                  <label for="g_unidades" class="col-sm-2 control-label">Unidades</label>
                  <div class="col-sm-10">
                      <select id="g_unidades" class="form-control" multiple data-placeholder="Seleccione las unidades del grupo"></select>
                      <div style="margin-top: 5px;">
                          <button type="button" class="btn btn-default btn-xs" onclick="agregarUnidadesSinGrupo();"><i class="fa fa-plus"></i> Agregar todas las unidades sin grupo</button>
                          <button type="button" class="btn btn-default btn-xs" onclick="$('#g_unidades').val(null).trigger('change');"><i class="fa fa-eraser"></i> Quitar todas</button>
                          <span class="text-muted" id="g_cantidad" style="margin-left: 6px;"></span>
                      </div>
                      <span class="help-block">Si elige una unidad que ya está en otro grupo, se moverá a este.</span>
                  </div>
              </div>
          </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal"><i class="fa fa-close"></i> Cerrar</button>
        <button type="button" onclick="guardarGrupo();" class="btn btn-primary" id="btn_guardar"><i class="fa fa-save"></i> Guardar</button>
      </div>
    </div>
  </div>
</div>
@endsection

@section('scripts')
<script>
    var URL_GRUPOS = '{{ url('/grupos') }}';
    var grupoActualId = null;
    var unidadesCoop = [];   // unidades de la cooperativa elegida en el modal

    $(function () {
        $('#g_unidades').select2({
            width: '100%',
            dropdownParent: $('#form'),
            closeOnSelect: false,
            language: { noResults: function () { return 'Sin resultados'; } }
        }).on('change', function () {
            var n = ($(this).val() || []).length;
            $('#g_cantidad').text(n + (n === 1 ? ' unidad seleccionada' : ' unidades seleccionadas'));
        });

        $('#g_cooperativa_id').on('change', function () {
            avisoCooperativa();
            cargarUnidades($(this).val(), []);
        });
    });

    function avisoCooperativa() {
        var opt = $('#g_cooperativa_id option:selected');
        $('#aviso_sin_grupos').toggle(opt.val() !== '' && opt.data('grupos') != 1);
    }

    // Carga las unidades de la cooperativa en el selector y marca las indicadas.
    function cargarUnidades(cooperativaId, seleccionadas) {
        var select = $('#g_unidades');
        select.empty().trigger('change');
        unidadesCoop = [];
        if (!cooperativaId) return $.Deferred().resolve().promise();
        return $.get(URL_GRUPOS + '/unidades/' + cooperativaId, function (data) {
            unidadesCoop = data || [];
            unidadesCoop.forEach(function (u) {
                var texto = (u.descripcion || '') + (u.placa ? ' (' + u.placa + ')' : '');
                if (u.grupo_id && u.grupo_id !== grupoActualId && u.grupo_nombre)
                    texto += ' — en ' + u.grupo_nombre;
                select.append(new Option(texto, u._id, false, seleccionadas.indexOf(u._id) !== -1));
            });
            select.trigger('change');
        }, 'json');
    }

    function agregarUnidadesSinGrupo() {
        var actuales = $('#g_unidades').val() || [];
        unidadesCoop.forEach(function (u) {
            if (!u.grupo_id && actuales.indexOf(u._id) === -1) actuales.push(u._id);
        });
        $('#g_unidades').val(actuales).trigger('change');
    }

    function limpiarErrores() {
        ['cooperativa_id', 'nombre', 'descripcion', 'orden'].forEach(function (c) {
            $('#div-' + c).removeClass('has-error');
            $('#span_' + c).html('');
        });
    }

    function nuevoGrupo() {
        grupoActualId = null;
        limpiarErrores();
        $('#modalLabel').text('Nuevo grupo');
        $('#g_nombre').val('');
        $('#g_descripcion').val('');
        $('#g_color').val('#2A62BC');
        $('#g_orden').val(0);
        $('#g_activo').prop('checked', true);
        @if($esSuperadmin)
            $('#g_cooperativa_id').val({!! json_encode($cooperativaId) !!});
        @endif
        avisoCooperativa();
        cargarUnidades($('#g_cooperativa_id').val(), []);
        $('#form').modal('show');
    }

    function editarGrupo(id) {
        limpiarErrores();
        $.get(URL_GRUPOS + '/' + id, function (g) {
            grupoActualId = g._id;
            $('#modalLabel').text('Editar grupo');
            $('#g_nombre').val(g.nombre || '');
            $('#g_descripcion').val(g.descripcion || '');
            $('#g_color').val(g.color || '#2A62BC');
            $('#g_orden').val(g.orden != null ? g.orden : 0);
            $('#g_activo').prop('checked', g.estado !== 'I');
            $('#g_cooperativa_id').val(g.cooperativa_id);
            avisoCooperativa();
            cargarUnidades(g.cooperativa_id, g.unidades || []);
            $('#form').modal('show');
        }, 'json');
    }

    function guardarGrupo() {
        limpiarErrores();
        var params = {
            cooperativa_id: $('#g_cooperativa_id').val(),
            nombre: $('#g_nombre').val(),
            descripcion: $('#g_descripcion').val(),
            color: $('#g_color').val(),
            orden: $('#g_orden').val(),
            estado: $('#g_activo').is(':checked') ? 'A' : 'I',
            unidades: $('#g_unidades').val() || []
        };
        var url = URL_GRUPOS;
        if (grupoActualId) {
            url += '/' + grupoActualId;
            params._method = 'PUT';
        }
        $('#btn_guardar').prop('disabled', true);
        $.post(url, params, function (data) {
            if (data.error === false) {
                location.reload(true);
                return;
            }
            $('#btn_guardar').prop('disabled', false);
            $.each(data.messages || {}, function (campo, msgs) {
                $('#div-' + campo).addClass('has-error');
                $('#span_' + campo).html('<strong>' + $('<div>').text([].concat(msgs)[0]).html() + '</strong>');
            });
        }, 'json').fail(function (xhr) {
            $('#btn_guardar').prop('disabled', false);
            alert('No se pudo guardar el grupo' + (xhr.status === 403 ? ': no posee permisos.' : '. Intente nuevamente.'));
        });
    }

    function eliminarGrupo(id, nombre) {
        if (!confirm('¿Está seguro que desea eliminar el grupo "' + nombre + '"?\nSus unidades quedarán sin grupo.'))
            return;
        $.post(URL_GRUPOS + '/' + id, { _method: 'DELETE' }, function () {
            location.reload(true);
        }, 'json').fail(function () {
            alert('No se pudo eliminar el grupo. Intente nuevamente.');
        });
    }
</script>
@endsection
