@extends('layouts.app')
@section('title')
Cooperativas
@endsection
@section('content')
<div class="page-title">
    <div class="title_left">
        <h3>Cooperativas</h3>
    </div>
</div>
<div class="clearfix"></div>
<div class="row">
    <div class="col-md-12 col-sm-12 col-xs-12">
    <div class="x_panel">
        <div class="x_title">
            <h2>Lista de cooperativas</h2>
            <div class="clearfix"></div>
        </div>
        <div class="x_content">
            <br />
            <button onclick="cleanForm();" type="button" data-toggle="modal" data-target="#form" class="btn btn-default"><i class="fa fa-plus"></i> Crear nuevo</button>
            <br />
            <form name="form_search" method="GET" action="{{ url('/cooperativas/search') }}" id="form_search">
                {{ csrf_field() }}
                <div class="form-group">
                    <div class="input-group">
                        <input name="search" type="text" class="form-control" placeholder="Búsqueda">
                        <span class="input-group-btn">
                        <button class="btn btn-primary" type="submit"><i class="fa fa-search"></i></button>
                    </span>
                    </div>
                </div>
                <div class="form-group" >
                    <label for="mostrar_modo" class="col-sm-2 control-label">Mostrar:</label>
                    <div class="col-sm-10">
                        <input name="mostrar_modo" onchange=mostrar() id="mostrar_modo_activo" type="radio" value="activos" checked/>Activos
                        <input name="mostrar_modo" onchange=mostrar() id="mostrar_modo_inactivo" type="radio" value="inactivos" />Inactivos
                        <input name="mostrar_modo" onchange=mostrar() id="mostrar_modo_todos" type="radio" value="todos" />Todos
                    </div><br/><br/>
                </div>
            </form>

            <script>
                @if(isset($opcion))
                var opcion ='{{$opcion}}';

                switch(opcion)
                {
                    case 'activos':
                        document.getElementById('mostrar_modo_activo').checked=true;
                        break;

                    case 'inactivos':
                        document.getElementById('mostrar_modo_inactivo').checked=true;
                        break;

                    case 'todos':
                        document.getElementById('mostrar_modo_todos').checked=true;
                        break;

                    default: break;
                }

                @endif
            </script>


            @if ($cooperativas->count() > 0)
            <div class="table-responsive">
                <table class="table">
                    <th></th>
                    <th>RUC</th>
                    <th>Descripción</th>
                    <th>Despachos ATM</th>
                    <th>Maneja taxis</th>
                    <th>Ruta con máscara</th>
                    <th>Multa de tubo</th>
                    <th>Fecha de creación</th>
                    <th>Fecha de modificación</th>
                    <th>Usuario creador</th>
                    <th>Usuario modificador</th>
                    <th></th>
                    <th></th>

                    @foreach ($cooperativas as $cooperativa)
                        <tr class="{{($cooperativa->estado=='I')?'danger':''}}" >
                            <td><button onclick="editarCooperativa('{{ url('/cooperativas/' . $cooperativa->_id) }}');" data-toggle="modal" data-target="#form" class="btn btn-primary"><i class="fa fa-edit"></i></button></td>
                            <td>{{ $cooperativa->ruc }}</td>
                            <td>{{ $cooperativa->descripcion }}</td>
                            <td>{{ ($cooperativa->despachos_atm == 'S')?'Si':'No' }}</td>
                            <td>{{ ($cooperativa->taxis != null && $cooperativa->taxis === true)?'Si':'No' }}</td>
                            <td>{{ ($cooperativa->mascara == 'S')?'Sí':'No' }}</td>
                            <td>{{ $cooperativa->multa_tubo }}</td>
                            <td>{{ $cooperativa->created_at }}</td>
                            <td>{{ $cooperativa->updated_at }}</td>
                            <td>{{ ($cooperativa->creador!=null)?$cooperativa->creador->name:""}}</td>
                            <td>{{ ($cooperativa->modificador!=null)?$cooperativa->modificador->name:""}}</td>
                            <td><input type="checkbox" name="chk_estado" id="chk_estado" {{ ($cooperativa->estado=='A')?'checked':'' }} onchange="estadoCooperativa('{{ url('/cooperativas/' . $cooperativa->_id) }}',(checked)?true:false);"></td>
                            <td> 
                                @if($cooperativa->pto_bloques)
                                <button type="button" class="btn btn-sm btn-info" onclick="sync_bloques('{{ $cooperativa->dia_inicial }}')" title="Sincronizar Bloques"> 
                                    <i class="fa fa-refresh"></i> 
                                </button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </table>
            </div>
                {{ $cooperativas->links() }}
            @else
                <div class="alert alert-info">
                    <strong>No se encontraron resultados.</strong>
                </div>
            @endif
        </div>
      </div>
   </div>
</div>

<!-- Modal -->
<div class="modal fade" id="form" tabindex="-1" role="dialog" aria-labelledby="modalLabel">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        <h4 class="modal-title" id="modalLabel">Cooperativa</h4>
      </div>
      <div class="modal-body">
          <div class="form-horizontal">
              <div id="div-descripcion" class="form-group">
                  <label for="descripcion" class="col-sm-2 control-label">Descripción</label>
                  <div class="col-sm-10">
                      <input name="descripcion" id="descripcion" class="form-control" type="text" />
                  </div>
                  <span class="help-block" id="span_descripcion"></span>
              </div>
              <div class="form-group">
                <label for="email" class="col-sm-2 control-label">E-mail</label>
                <div class="col-sm-10">
                    <input type="email" name="email" id="email" placeholder="Opcional" class="form-control"/>
                </div>
              </div>
              <div id="div_ruc" class="form-group">
                <label for="ruc" class="col-sm-2 control-label">RUC</label>
                <div class="col-sm-10">
                      <input name="ruc" id="ruc" class="form-control" type="text" />
                  </div>
                  <span class="help-block" id="span_ruc"></span>
              </div>
              <!-- <div id="div_ip" class="form-group">
                <label for="ip" class="col-sm-2 control-label">IPs</label>
                <div class="col-sm-10">
                      <input name="ip" id="ip" class="form-control" type="text" />
                  </div>
                  <label for="ip_sep" class="col-sm-2 control-label">Separar las ips por ';'</label>
              </div> -->
              <div class="form-group">
                <div class="checkbox">
                    <label for="despachos_atm">
                        <input type="checkbox" id="despachos_atm" name="despachos_atm" value="S"/> Envía despachos a la ATM
                    </label>
                </div>
                <div class="checkbox">
                    <label for="despachos_job">
                        <input type="checkbox" id="despachos_job" name="despachos_job" value="S"/> Finalizar despachos por vuelta
                    </label>
                </div>
              </div>
              <div class="form-group">
                <div class="checkbox">
                  <label>
                    <input type="checkbox" name="taxis" id="taxis" /> Maneja taxis
                  </label>
                </div>
              </div>
              <div class="form-group">
                  <div class="checkbox">
                    <label>
                        <input type="checkbox" name="mascara" id="mascara" /> Acepta ruta con máscara
                    </label>
                  </div>
              </div>
              <div class="form-group">
                  <div class="checkbox">
                    <label>
                        <input type="checkbox" name="importador_despachos" id="importador_despachos" /> Permitir importación de despachos
                    </label>
                  </div>
              </div>
              <div class="form-group">
                  <div class="checkbox">
                    <label>
                        <input type="checkbox" name="finalizacion_automatica" id="finalizacion_automatica" /> Finalizar despachos fin de día
                    </label>
                  </div>
              </div>
              <div class="form-group">
                  <div class="checkbox">
                    <label>
                        <input type="checkbox" name="finalizar_despacho_anterior" id="finalizar_despacho_anterior" /> Finalizar despacho anterior al crear uno nuevo
                    </label>
                  </div>
              </div>
              <div class="form-group">
                  <div class="checkbox">
                    <label>
                        <input type="checkbox" name="redondear_tiempos_atraso" id="redondear_tiempos_atraso" /> Redondear tiempos de atraso (hacia arriba)
                    </label>
                  </div>
              </div>
                <div class="form-group">
                    <div class="checkbox">
                        <label>
                            <input type="checkbox" name="pto_bloques" id="pto_bloques" /> Puntos de control por bloques
                        </label>
                    </div>
                </div>
                <div class="form-group">
                    <div class="checkbox">
                        <label>
                            <input type="checkbox" name="distancia_haversine" id="distancia_haversine" /> Calculo de distancia por Haversine
                        </label>
                    </div>
                </div>

                <div class="form-group">
                    <div class="checkbox">
                        <label>
                            <input type="checkbox" name="trafico" id="trafico" /> Activar Tráfico y POI
                        </label>
                    </div>
                </div>
                <div class="form-group">
                    <div class="checkbox">
                        <label>
                            <input type="checkbox" name="direcciones_tiempo_real" id="direcciones_tiempo_real" /> Mostrar direcciones en tiempo real
                        </label>
                    </div>
                </div>
                <div class="form-group">
                    <div class="checkbox">
                        <label>
                            <input type="checkbox" name="maneja_grupos" id="maneja_grupos" /> Organizar unidades por grupos
                        </label>
                    </div>                </div>
                <div class="form-group">
                    <div class="checkbox">
                        <label>
                            <input type="checkbox" name="ocultar_contador_diario" id="ocultar_contador_diario" /> Ocultar contador diario
                        </label>
                    </div>
                </div>
                <div class="form-group">
                    <div class="checkbox">
                        <label>
                            <input type="checkbox" name="contador_manual" id="contador_manual" /> Registrar contador manual al crear despachos
                        </label>
                    </div>
                </div>
                <div class="form-group">
                    <div class="checkbox">
                        <label>
                            <input type="checkbox" name="media_vuelta" id="media_vuelta" /> Habilitar media vuelta en rutas (la ruta se enlaza a su ruta completa)
                        </label>
                    </div>
                </div>
                <div class="form-group">
                    <label class="control-label" for="valor_media_vuelta">Valor de media vuelta (Caja Común)</label>
                    <input name="valor_media_vuelta" id="valor_media_vuelta" class="form-control" type="number" min="0.01" max="1" step="any" value="0.5" />
                    <small class="text-muted">Lo que cuenta cada despacho en una ruta de media vuelta (mayor que 0 y hasta 1). Sin valor = 0.5.</small>
                </div>
                <div class="form-group">
                    <label class="control-label" for="pasada_marca">Pasada en que se toma la marca (puntos con Ida / Regreso)</label>
                    <select name="pasada_marca" id="pasada_marca" class="form-control">
                        <option value="">La más cercana a la hora esperada (actual)</option>
                        @for($pasada = 1; $pasada <= \App\Cooperativa::PASADA_MARCA_MAXIMA; $pasada++)
                        <option value="{{ $pasada }}">{{ $pasada }}ª pasada</option>
                        @endfor
                    </select>
                    <small class="text-muted">Si la unidad pasa varias veces por el punto en el mismo tramo (p. ej. dos veces de regreso), la marca se toma en esta pasada, contando desde el inicio del tramo.</small>
                </div>
                <div class="form-group">
                    <label class="control-label" for="valor_punto">Valor por punto (Caja Común)</label>
                    <input name="valor_punto" id="valor_punto" class="form-control" type="number" min="0" step="any" value="0.3" />
                    <small class="text-muted">Valor de producción = puntos × este valor. Sin valor = 0.3.</small>
                </div>
                <div class="form-group">
                    <div class="checkbox">
                        <label>
                            <input type="checkbox" name="despacho_whatsapp" id="despacho_whatsapp" /> Habilitar envío de despacho por WhatsApp
                        </label>
                    </div>
                </div>
                <div class="form-group">
                    <label class="control-label">Formatos de impresión del despacho</label>
                    <div>
                        <label class="checkbox-inline"><input type="checkbox" class="formato_ticket" value="1" /> Formato 1</label>
                        <label class="checkbox-inline"><input type="checkbox" class="formato_ticket" value="2" /> Formato 2</label>
                        <label class="checkbox-inline"><input type="checkbox" class="formato_ticket" value="3" /> Formato 3</label>
                    </div>
                </div>
                <div class="form-group">
                    <label class="control-label" for="formato_whatsapp">Formato predeterminado para envío por WhatsApp</label>
                    <select class="form-control" id="formato_whatsapp" name="formato_whatsapp"></select>
                </div>
              <div id="div-multa-tubo" class="form-group">
                  <label for="multa_tubo" class="col-sm-2 control-label">Multa tubo</label>
                  <div class="col-sm-10">
                      <input name="multa_tubo" id="multa_tubo" class="form-control" type="number" />
                  </div>
                  <span class="help-block" id="span_multa_tubo"></span>
              </div>
              <div id="div-tolerancia_buffer_minutos" class="form-group">
                  <label for="multa_tubo" class="col-sm-2 control-label">Tolerancia de GPS en minutos</label>
                  <div class="col-sm-10">
                      <input name="tolerancia_buffer_minutos" id="tolerancia_buffer_minutos" class="form-control" type="number" />
                  </div>
                  <span class="help-block" id="span_tolerancia_buffer_minutos"></span>
              </div>
               
                <div class="row">
                    <div class="col-md-6 col-sm-12">
                        <div  class="form-group">
                            <label >Dia Inicial</label>
                            <select class="form-control" id="dia_inicial" name="dia_inicial">
                                <option value='' selected>Seleccione...</option>
                                <option value="1" >
                                   Lunes
                                </option>
                                <option value="2" >
                                    Martes
                                </option>
                                <option value="3" >
                                    Miércoles
                                </option>
                                <option value="4" >
                                    Jueves
                                </option>
                                <option value="5" >
                                    Viernes
                                </option>
                                <option value="6" >
                                    Sábado
                                </option>
                                <option value="7" >
                                    Domingo
                                </option>
                            </select>
                        </div>

                    </div>
                    <div class="col-md-6 col-sm-12">
                        <div  class="form-group">
                            <label >Hora de sincronización</label>
                            <input name="hora_sync" id="hora_sync" class="form-control" type="time" />
                        </div>
                    </div>
                </div>
              
          </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal"><i class="fa fa-close"></i> Cerrar</button>
        <button type="button"  onclick="guardar();"  class="btn btn-primary"><i class="fa fa-save"></i> Guardar</button>
      </div>
    </div>
  </div>
</div>
@endsection

@section('scripts')
    <script src="{{ asset('js/cooperativa.js') }}?v={{ @filemtime(public_path('js/cooperativa.js')) }}"></script>
    <script>
        function guardar()
        {
            if (actual_id == null)
            {
                crearCooperativa('{{ url('/cooperativas') }}');
            }
            else
            {
                actualizarCooperativa('{{ url('/cooperativas') }}' + '\/' + actual_id);
            }
        }
    </script>

    <script>
        function mostrar()
        {
            document.form_search.submit();
        }
    </script>
@endsection
