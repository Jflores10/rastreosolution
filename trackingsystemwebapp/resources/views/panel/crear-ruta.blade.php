@extends('layouts.app')
@section('title')
Crear ruta
@endsection
@section('styles')
<link rel="stylesheet" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
<style>
    #map  
    {
        min-height: 350px;
        width: 100%;
    }

    #punto_control_map , #view_map
    {
        min-height: 350px;
        width: 100%;
    }
    .punto-control 
    {
        padding:4px;
    }

</style>
@endsection

@section('content')

<div class="page-title">
    <div class="title_left">
        @if(isset($ruta))
            <h3>Ruta: {{$ruta->descripcion}}</h3>
        @else
            <h3>Nueva ruta</h3>
        @endif
    </div>
</div>
<div class="clearfix"></div>
<div class="row">
    <div class="col-md-12 col-sm-12 col-xs-12">
    <div class="x_panel">
        <div class="x_title">
            <h2>Formulario</h2>
            <div class="clearfix"></div>
        </div>
        <div class="x_content">
            <br/>
            <div class="col-lg-12 col-md-12 col-sm-12">
                <div class="row">
                    <h4>Mapa</h4>
                    <div class="col-sm-12">
                        <div class="col-sm-12">
                            <div id="map"></div>
                        </div>
                        <div class="col-sm-12 col-md-5">
                            <h4>Información histórica de la ruta</h4>
                            <div class="col-lg-6 col-md-6 col-sm-12">
                                @if(isset($cooperativas))
                                    <div class="form-group" id="div-cooperativa" >
                                        <label for="cooperativa_id">Cooperativa</label>
                                        <select class="form-control" id="cooperativa_id" name="cooperativa_id" onchange="llenarUnidades('{{url('/rutas')}}','1',null);">
                                            <option value="" disabled selected hidden>Seleccione...</option>
                                            @foreach ($cooperativas as $cooperativa_id)
                                                <option {{ ((isset($ruta) && $ruta->cooperativa_id == $cooperativa_id->_id) || $cooperativas->count() == 1)?'selected':'' }} value="{{ $cooperativa_id->_id }}">
                                                    {{ $cooperativa_id->descripcion }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <span class="help-block" id="span_cooperativa"></span>
                                    </div>
                                @endif
                                <div class="form-group" id="div-unidad">
                                    <label for="unidad_id">Unidad</label>
                                    <select class="form-control" id="unidad_id" name="unidad_id">
                                        <option value="" disabled selected hidden>Seleccione...</option>
                                        @foreach ($unidades as $unidad_id)
                                            <option value="{{ $unidad_id->_id }}">
                                                {{ $unidad_id->descripcion }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <span class="help-block" id="span_unidad"></span>
                                </div>
                            </div>
                            <div class="col-lg-6 col-md-6 col-sm-12">
                                <div class="form-group" id="div-fecha-inicio">
                                    <label for="fecha_inicio">Fecha inicial</label>
                                    <input name="fecha_inicio" id="fecha_inicio" class="form-control" type="text" />
                                    <span class="help-block" id="span_fecha_inicio"></span>
                                </div>

                                <div class="form-group" id="div-fecha-fin">
                                    <label for="fecha_fin">Fecha final</label>
                                    <input name="fecha_fin" id="fecha_fin" class="form-control" type="text" />
                                    <span class="help-block" id="span_fecha_fin"></span>
                                </div>
                            
                                <div class="form-group">
                                    @if(isset($ruta))
                                         <button onclick="consultarRuta('{{ url('/consulta') }}','consulta', '{{ url('/rutas') }}','{{$tipo_usuario_valor}}',getIdCooperativa());" type="button" class="btn btn-info" id="bt_consultar"><i class="fa fa-search"></i> Consultar otra ruta</button>
                                    @else
                                        <button onclick="consultarRuta('{{ url('/consulta') }}','consulta', '{{ url('/rutas') }}','{{$tipo_usuario_valor}}',getIdCooperativa());" type="button" class="btn btn-info" id="bt_consultar"> Consultar</button>
                                    @endif
                                </div>
                                <div class="form-group">
                                    <input type="file" id="kml_file" accept=".kml,application/vnd.google-earth.kml+xml" style="display:none;" onchange="importarKml(this);" />
                                    <button onclick="document.getElementById('kml_file').click();" type="button" class="btn btn-success" id="bt_importar_kml"><i class="fa fa-upload"></i> Importar KML</button>
                                    <span class="help-block" id="span_kml"></span>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-12 col-md-7 text-center">
                            <div id="div_codigo" class="form-group">
                                <label for="codigo">Codigo de ruta</label>
                                <input value="{{ (isset($ruta))?$ruta->codigo:'' }}" placeholder="Requerido..." type="text" id="codigo" class="form-control" />
                                <span class="help-block" id="span_codigo"></span>
                            </div>
                            <div class="form-group" id="div-descripcion">
                                <label for="descripcion">Descripción</label>
                                @if(isset($ruta))
                                    <input placeholder="Nombre de la ruta" name="descripcion" id="descripcion" class="form-control" type="text" value="{{$ruta->descripcion}}"/>
                                @else
                                    <input placeholder="Nombre de la ruta" name="descripcion" id="descripcion" class="form-control" type="text" />
                                @endif
                                <span class="help-block" id="span_descripcion"></span>
                            </div>
                            <div class="form-group" id="div-color_ruta" >
                                <label for="color_ruta">Color ruta</label>
                                <select class="form-control" id="color_ruta" name="color_ruta">
                                    <option value="V">Verde</option>
                                    <option value="A">Azul</option>
                                    <option value="R">Rojo</option>
                                    <option value="M">Morado</option>
                                    <option value="N">Negro</option>
                                    <option value="C">Cafe</option>
                                </select>
                                <span class="help-block" id="span_tipo_ruta"></span>
                            </div>
                            <div class="form-group" id="div-tipo_ruta" >
                                <label for="tipo_ruta">Tipo ruta</label>
                                <select class="form-control" id="tipo_ruta" name="tipo_ruta"  onchange="verificarruta();">
                                    <option value="" disabled selected hidden>Seleccione...</option>
                                    <option value="I">Individual</option>
                                    <option value="C">Cooperativa</option>
                                    <option value="P">Padre</option>
                                    <option value="H">Hijo</option>
                                </select>
                                <span class="help-block" id="span_tipo_ruta"></span>
                            </div>
                            <div id="div_cronograma" class="form-group">
                                <label for="cronograma">Cronograma</label>
                                <button onclick="agregarCronograma();" type="button" class="btn btn-default" id="btnAgregarCronograma"><i class="fa fa-plus"></i></button>
                                <div class="table-responsive">
                                    <table id="cronograma" class="table table-bordered">
                                        <thead>
                                            <tr>
                                                <th>Clonar</th>
                                                <th>Día</th>
                                                <th>Desde</th>
                                                <th>Hasta</th>
                                                <th>Eliminar</th>
                                            </tr>
                                        </thead>
                                        <tbody id="cronograma_body">
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <div class="form-group" style="display:none;" id="div-tipo_ruta_padre" >
                                <label for="tipo_ruta_padre">Ruta Padre</label>
                                <select class="form-control" id="tipo_ruta_padre" name="tipo_ruta_padre">
                                    <option value="" disabled selected hidden>Seleccione...</option>
                                </select>
                                <span class="help-block" id="span_tipo_ruta_padre"></span>
                            </div>
                            <div class="form-group"  id="div-tipo_ruta_atm" >
                                <label for="tipo_ruta_atm">Ruta ATM</label>
                                <select class="form-control" id="tipo_ruta_atm" name="tipo_ruta_atm">
                                    <option value="" disabled selected hidden>Seleccione...</option>
                                </select>
                            </div>
                            {{-- Media vuelta: visible si la cooperativa tiene "Habilitar media vuelta" (o si la ruta ya lo es). La ruta cuenta como media vuelta en Caja Común y se enlaza a la ruta completa de la misma cooperativa. --}}
                            <div class="form-group text-left" id="div-media_vuelta" style="display:none;">
                                <div class="checkbox">
                                    <label>
                                        <input type="checkbox" id="media_vuelta" name="media_vuelta" onchange="toggleMediaVuelta();" {{ (isset($ruta) && $ruta->media_vuelta === true) ? 'checked' : '' }} />
                                        <strong><i class="fa fa-adjust"></i> Media vuelta</strong>
                                    </label>
                                </div>
                                <div id="div-ruta_media_vuelta" style="display:none;">
                                    <label for="ruta_media_vuelta_id">Ruta a la que pertenece la media vuelta</label>
                                    <select class="form-control" id="ruta_media_vuelta_id" name="ruta_media_vuelta_id" style="width:100%;"></select>
                                </div>
                                <span class="help-block" id="span_ruta_media_vuelta"></span>
                            </div>
                                <br/><br/>
                                <h5>Puntos de control de la ruta</h5>
                                <div class="form-group">
                                    <button onclick="cleanFormAgregarPunto();" data-toggle="modal" data-target="#search_modal" class="btn btn-info" type="submit"><i class="fa fa-plus"></i> Agregar punto de control</button>
                                    <ol id="sortable"></ol>
                                </div>
                                <br/>
                               <script>
                                   @if(isset($cooperativa))
                                       id_cooperativa='{{$cooperativa}}';
                                   @endif
                               </script>
                               <div class="form-group">
                               @if(!isset($ruta))
                                 <button onclick="consultarRuta('{{ url('/consulta') }}','guardar', '{{ url('/rutas') }}','{{$tipo_usuario_valor}}',getIdCooperativa());" class="btn btn-primary btn-block" type="button"><i class="fa fa-save"></i> Guardar</button>
                               @else
                                 <button onclick="consultarRuta('{{ url('/rutas').'/'.$ruta->_id }}','modificar','{{ url('/rutas') }}','{{$tipo_usuario_valor}}',getIdCooperativa());" class="btn btn-primary btn-block" type="button"><i class="fa fa-save"></i> Guardar cambios</button>
                               @endif
                               </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
  </div>
</div>

<div class="modal fade" id="search_modal" tabindex="-1" role="dialog" aria-labelledby="modalLabel">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        <h4 class="modal-title" id="modalLabel">Punto de control</h4>
      </div>
      <div class="modal-body">
        <div class="row">
            <div class="col-lg-12 col-md-12 col-sm-12">
                <div class="col-lg-4 col-md-4 col-sm-12">
                    <div class="form-group">
                        @if(isset($cooperativa))
                           <input onkeyup="buscarPuntoControl(this.value,'{{$cooperativa}}');" type="text" name="search" id="search" class="form-control" placeholder="Buscar..."/>
                        @else
                           <input onkeyup="buscarPuntoControl(this.value,getCooperativaId());" type="text" name="search" id="search" class="form-control" placeholder="Buscar..."/>
                        @endif
                    </div>
                    <div class="form-group" id="div-set-punto-control">
                        <select onchange="setPuntoControlMap(this.value);" multiple class="form-control" name="punto_control" id="punto_control"></select>
                    </div>
                    <div class="form-group" id="div-tiempo-llegada">
                        <label for="tiempo-llegada">Tiempo de llegada (minutos)</label>
                        <input name="tiempo-llegada" id="tiempo-llegada" class="form-control" type="number" />
                        <span class="help-block" id="span_tiempo_llegada"></span>
                    </div>
                    <div class="form-group">
                        <label for="adelanto">Multa por adelanto</label>
                        <input name="adelanto" id="adelanto" class="form-control" type="number"/>
                        <span class="help-block" id="span_adelanto"></span>
                    </div>
                    <div class="form-group" id="div-atraso">
                        <label for="atraso">Multa por atraso</label>
                        <input name="atraso" id="atraso" class="form-control" type="number"/>
                        <span class="help-block" id="span_atraso"></span>
                    </div>
                </div>
                <div class="col-lg-8 col-md-8 col-sm-12">
                    <div class="form-group">
                        <div id="punto_control_map"></div>
                    </div>
                </div>
            </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal"><i class="fa fa-close"></i> Cerrar</button>
        <button type="button"  onclick="seleccionar();"  data-dismiss="modal" class="btn btn-primary"><i class="fa fa-play"></i> Aceptar</button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="modificar_punto" tabindex="-1" role="dialog" aria-labelledby="modalLabel">
    <div class="modal-dialog " role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title" id="modalLabel">Editar punto de control</h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <!-- Columna izquierda -->
                    <div class="col-md-6 col-xs-6">
                        <div class="form-group" id="div-tiempo-llegada-modificacion">
                            <label for="tiempo-llegada-modificacion">Tiempo de llegada (minutos)</label>
                            <input type="number" name="tiempo-llegada-modificacion" id="tiempo-llegada-modificacion" class="form-control" />
                            <span class="help-block" id="span_tiempo_llegada_modificacion"></span>
                        </div>
                        <div class="form-group" id="div-atraso-modificacion">
                            <label for="atraso-modificacion">Multa por atraso</label>
                            <input type="number" name="atraso-modificacion" id="atraso-modificacion" class="form-control" />
                            <span class="help-block" id="span_atraso_modificacion"></span>
                        </div>
                        <div class="form-group" id="div-adelanto-modificacion">
                            <label for="adelanto-modificacion">Multa por adelanto</label>
                            <input type="number" name="adelanto-modificacion" id="adelanto-modificacion" class="form-control" />
                            <span class="help-block" id="span_adelanto_modificacion"></span>
                        </div>
                        <div class="form-group" >
                            <div class="checkbox">
                                <label>
                                    <input type="checkbox" name="retorno" id="retorno" />
                                    Punto de Retorno
                                </label>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Tomar marca en</label>
                            <div class="checkbox" style="margin-top:0;">
                                <label style="margin-right:15px;">
                                    <input type="checkbox" name="sentido_marca_ida" id="sentido_marca_ida" onchange="toggleSentidoMarca(this);" />
                                    Ida
                                </label>
                                <label>
                                    <input type="checkbox" name="sentido_marca_regreso" id="sentido_marca_regreso" onchange="toggleSentidoMarca(this);" />
                                    Regreso
                                </label>
                            </div>
                            {{-- Si la unidad pasa varias veces por el punto en el tramo (Ida o Regreso), la marca se toma en esta pasada. Vacío = la más cercana a la hora esperada. --}}
                            <div id="div-pasada_marca" style="display:none;">
                                <label for="pasada_marca">Pasada</label>
                                <select name="pasada_marca" id="pasada_marca" class="form-control">
                                    <option value="">La más cercana a la hora esperada</option>
                                    @for($pasada = 1; $pasada <= \App\Helper\FunctionsHelper::PASADA_MARCA_MAXIMA; $pasada++)
                                    <option value="{{ $pasada }}">{{ $pasada }}ª pasada</option>
                                    @endfor
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <div class="checkbox">
                                <label>
                                    <input type="checkbox" name="aplicar_descuento" id="aplicar_descuento" onchange="toggleDescuentoPunto();" />
                                    Aplicar descuento
                                </label>
                            </div>
                        </div>
                        <div class="form-group" id="div-descuento-modificacion">
                            <label for="descuento-modificacion">Descuento</label>
                            <input type="number" name="descuento-modificacion" id="descuento-modificacion" class="form-control" value="0" disabled />
                            <span class="help-block" id="span_descuento_modificacion"></span>
                        </div>
                    </div>

                    <!-- Columna derecha -->
                    <div class="col-md-6 col-xs-6">
                        <fieldset style="border: 1px solid #ddd; padding: 15px; border-radius: 4px;">
                        <legend style="font-size: 14px; width: auto; margin-bottom: 10px;">Cálculo</legend>
                        <div class="radio">
                            <label>
                            <input type="radio" value="E" id="entrada" name="cal_ptocontrol" checked />
                            Entrada 
                            </label>
                        </div>
                        <div class="radio">
                            <label>
                            <input type="radio" value="S" id="salida" name="cal_ptocontrol" />
                            Salida 
                            </label>
                        </div>
                        </fieldset>

                        <fieldset style="border: 1px solid #ddd; padding: 15px; border-radius: 4px; margin-top: 15px;">
                        <legend style="font-size: 14px; width: auto; margin-bottom: 10px;">Redondeo</legend>
                        <div class="radio">
                            <label>
                            <input type="radio" name="redondeo" id="minimo" value="min" checked>
                                Mínimo
                            </label>
                        </div>
                        <div class="radio">
                            <label>
                            <input type="radio" name="redondeo" id="maximo" value="max">
                                Máximo
                            </label>
                        </div>
                        </fieldset>
                    </div>
                </div>
            </div>

            <div class="modal-footer text-right">
                <button type="button" class="btn btn-default" data-dismiss="modal">
                <i class="fa fa-close"></i> Cerrar
                </button>
                <button type="button" onclick="editarPunto();" data-dismiss="modal" class="btn btn-primary">
                <i class="fa fa-save"></i> Guardar
                </button>
            </div>
        </div>
    </div>
</div>


<div class="modal fade" id="view" tabindex="-1" role="dialog" aria-labelledby="modalLabel">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        <h4 class="modal-title" id="modalLabel">Punto de control</h4>
      </div>
      <div class="modal-body">
        <div class="row">
            <div class="col-lg-12 col-md-12 col-sm-12">
                <div id="view_map"></div>
            </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal"><i class="fa fa-close"></i> Cerrar</button>
      </div>
    </div>
  </div>
</div>
@endsection

@section('scripts')
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>
    <script>
        $( function() {
            $( "#sortable" ).sortable();
            $( "#sortable" ).disableSelection();
        } );
    </script>
    <script>
        var puntoControlMap;
        var actualPuntoControliD;
        var actualPuntoControlLiId;
        var map;
        var marker;
        var circle;
        var viewMap;
        var viewMarker;
        var viewCircle;
        var line;
        var line_2;

        var polygonMap = []; //  arreglo global para polígonos
        var circleMap = [];

        function initMap() {
            @if(!isset($rutas))
            map = new google.maps.Map(document.getElementById('map'), {
                center: {lat: -2.1613905698142006, lng: -79.91300582885742},
                scrollwheel: true,
                zoom: 12,
                mapTypeId: "OSM",
                mapTypeControl: true,
                streetViewControl: true
            });
            map.mapTypes.set("OSM", new google.maps.ImageMapType({
                getTileUrl: function(coord, zoom) {
                    var tilesPerGlobe = 1 << zoom;
                    var x = coord.x % tilesPerGlobe;
                    if (x < 0) x = tilesPerGlobe + x;
                    return "http://tile.openstreetmap.org/" + zoom + "/" + x + "/" + coord.y + ".png";
                },
                tileSize: new google.maps.Size(256, 256),
                name: "OpenStreetMap",
                maxZoom: 18
            }));
            @endif

            viewMap = new google.maps.Map(document.getElementById('view_map'), {
                center: {lat: -34.397, lng: 150.644},
                scrollwheel: true,
                zoom: 14,
                mapTypeId: "OSM",
                mapTypeControl: true,
                streetViewControl: true
            });
            viewMap.mapTypes.set("OSM", new google.maps.ImageMapType({
                getTileUrl: function(coord, zoom) {
                    var tilesPerGlobe = 1 << zoom;
                    var x = coord.x % tilesPerGlobe;
                    if (x < 0) x = tilesPerGlobe + x;
                    return "http://tile.openstreetmap.org/" + zoom + "/" + x + "/" + coord.y + ".png";
                },
                tileSize: new google.maps.Size(256, 256),
                name: "OpenStreetMap",
                maxZoom: 18
            }));

            puntoControlMap = new google.maps.Map(document.getElementById('punto_control_map'), {
                center: {lat: -34.397, lng: 150.644},
                scrollwheel: true,
                zoom: 14,
                mapTypeId: "OSM",
                mapTypeControl: true,
                streetViewControl: true
            });
            puntoControlMap.mapTypes.set("OSM", new google.maps.ImageMapType({
                getTileUrl: function(coord, zoom) {
                    var tilesPerGlobe = 1 << zoom;
                    var x = coord.x % tilesPerGlobe;
                    if (x < 0) x = tilesPerGlobe + x;
                    return "http://tile.openstreetmap.org/" + zoom + "/" + x + "/" + coord.y + ".png";
                },
                tileSize: new google.maps.Size(256, 256),
                name: "OpenStreetMap",
                maxZoom: 18
            }));

            google.maps.event.addDomListener(window, "resize", function() {
                google.maps.event.trigger(puntoControlMap, "resize");
                google.maps.event.trigger(viewMap, "resize");
            });

            marker = new google.maps.Marker({ map: puntoControlMap });
            circle = new google.maps.Circle({
                strokeColor: '#00942b',
                strokeOpacity: 0.8,
                strokeWeight: 2,
                fillColor: '#50ff88',
                fillOpacity: 0.35,
                map: puntoControlMap
            });
            viewMarker = new google.maps.Marker({ map: viewMap });
            viewCircle = new google.maps.Circle({
                strokeColor: '#00942b',
                strokeOpacity: 0.8,
                strokeWeight: 2,
                fillColor: '#50ff88',
                fillOpacity: 0.35,
                map: viewMap
            });

            line = new google.maps.Polyline({
                geodesic: true,
                strokeColor: '#2ecc71',
                strokeOpacity: 1.0,
                strokeWeight: 4
            });
            line.setMap(map);
            line_2 = new google.maps.Polyline({
                geodesic: true,
                strokeColor: '#FFF',
                strokeOpacity: 1.0,
                strokeWeight: 2
            });
            line_2.setMap(map);

            map.addListener('zoom_changed', function() {
                if (map.getZoom() >= 15 && map.getZoom() < 18) {
                    line.setOptions({ strokeWeight: 13 });
                    line_2.setOptions({ strokeWeight: 2 });
                } else if (map.getZoom() >= 18) {
                    line.setOptions({ strokeWeight: 20 });
                    line_2.setOptions({ strokeWeight: 3 });
                }
            });

            @if(isset($ruta) and $ruta->recorrido != null)
                var array_recorrido=[];
                var array_for=[];
                actual_id='{{$ruta->_id}}';
                document.getElementById('color_ruta').value='{{$ruta->color}}';
                @foreach($ruta->recorrido as $recorrido)
                    @foreach($recorrido as $campo)
                        array_for.push('{{$campo}}');
                    @endforeach
                    array_recorrido.push({
                        'lat':parseFloat(array_for[0]),
                        'lng':parseFloat(array_for[1])
                    });
                    array_for=[];
                @endforeach
                generateRoute(array_recorrido);
                map.setCenter(array_recorrido[0]);
            @endif

            @if(isset($ruta) and $ruta->puntos_control!=null and isset($puntos_control))
                var array_puntos=[];
                @foreach($ruta->puntos_control as $punto_control)
                    @foreach($puntos_control as $punto)
                        if('{{$punto_control["id"]}}'== '{{$punto["_id"]}}')
                            array_puntos.push({
                                id:'{{$punto_control["id"]}}',
                                adelanto:'{{$punto_control["adelanto"]}}',
                                atraso:'{{$punto_control["atraso"]}}',
                                tiempo_llegada:'{{$punto_control["tiempo_llegada"]}}',
                                secuencia:'{{$punto_control["secuencia"]}}',
                                descripcion:'{{$punto["descripcion"]}}',
                                latitud:'{{$punto["latitud"]}}',
                                longitud:'{{$punto["longitud"]}}',
                                radio:'{{$punto["radio"]}}',
                                tipo_mar:'{{$punto["tipo_mar"]}}',
                                calculo:'{{$punto_control["calculo"]}}',
                                redondeo:'{{$punto_control["redondeo"]}}',
                                retorno:'{{$punto_control["retorno"]}}',
                                aplicar_descuento:'{{ isset($punto_control["aplicar_descuento"]) ? $punto_control["aplicar_descuento"] : 0 }}',
                                descuento:'{{ isset($punto_control["descuento"]) ? $punto_control["descuento"] : 0 }}',
                                sentido_marca:'{{ isset($punto_control["sentido_marca"]) ? $punto_control["sentido_marca"] : "" }}',
                                pasada_marca:'{{ isset($punto_control["pasada_marca"]) ? $punto_control["pasada_marca"] : "" }}',
                                poligono:`{!! isset($punto["poligono"]) ? json_encode($punto["poligono"]) : '' !!}`
                            });
                    @endforeach
                @endforeach

                for(var i=0;i<array_puntos.length;i++){
                    for(var j=0;j<array_puntos.length;j++){
                        if(parseInt(array_puntos[j].secuencia) == i+1){
                            getPuntosControlHtml(array_puntos[j]);
                        }
                    }
                }
            @endif

            google.maps.event.addDomListener(window, "resize", function() {
                var center = puntoControlMap.getCenter();
                google.maps.event.trigger(puntoControlMap, "resize");
                puntoControlMap.setCenter(center); 
            });
        }

        //  Dibuja polígonos con banderita roja
        function drawPolygonOnMap(mapTarget, bloque, poligono){
            if(typeof poligono==="string" && poligono.trim()!==""){
                try{ poligono=JSON.parse(poligono); }catch(e){ return; }
            }
            if(!Array.isArray(poligono)) return;
            if(polygonMap[bloque]) polygonMap[bloque].setMap(null);

            var coords=poligono.map(p=>({lat:parseFloat(p.lat),lng:parseFloat(p.lng)})).filter(p=>!isNaN(p.lat)&&!isNaN(p.lng));
            if(coords.length<3) return;

            polygonMap[bloque]=new google.maps.Polygon({
                paths:coords,
                strokeColor:"#00942b",
                strokeOpacity:0.8,
                strokeWeight:2,
                fillColor:"#00942b",
                fillOpacity:0.25,
                map:mapTarget
            });

            //  bandera en centroide
            /*
            let sumLat=0,sumLng=0;
            coords.forEach(c=>{sumLat+=c.lat;sumLng+=c.lng;});
            const center={lat:sumLat/coords.length,lng:sumLng/coords.length};
            const icon={url:'{{url("/images/flag.png")}}',scaledSize:new google.maps.Size(25,25)};
            new google.maps.Marker({map:mapTarget,position:center,icon:icon});
            */
        }

        //  Detecta si punto es polígono o círculo
        function setPuntoControlMap(id){
            var url="{{ url('/puntos-de-control') }}/"+id;
            $.get(url,function(data){
                marker.setMap(null);
                circle.setMap(null);

                if(data.tipo_mar==2 && data.poligono){
                    drawPolygonOnMap(puntoControlMap,id,data.poligono);
                }else{
                    marker.setPosition({lat:parseFloat(data.latitud),lng:parseFloat(data.longitud)});
                    circle.setCenter(marker.getPosition());
                    circle.setRadius(parseFloat(data.radio));
                    marker.setMap(puntoControlMap);
                    circle.setMap(puntoControlMap);
                    puntoControlMap.setCenter(marker.getPosition());
                }
            },"json");
        }

        function verifyGoogleMSG(){
            var googlemaps=document.getElementById('map');
            if(googlemaps!=null&&googlemaps!=undefined){
                var googlemapmsg=googlemaps.getElementsByTagName('div');
                if(googlemapmsg[googlemapmsg.length-3]!=null&&googlemapmsg[googlemapmsg.length-3]!=undefined)
                    googlemapmsg[googlemapmsg.length-3].style="";
            }
        }
        setInterval(verifyGoogleMSG,100,null);
    </script>

    
    <script>
        window.onload = function () { 
            $('#menu_toggle').trigger('click');
            verificarruta();
        }

        // ============================
        // Estado y utilidades
        // ============================
        var list_json=[];
        var list=document.getElementsByName('puntos_control[]');
        var circleMap=[];
        var polygonMap=[]; //  para polígonos pintados en el mapa principal
        var id_indice_aux=0;
        var indice_puntos=0;

        function safeFloat(v, def=null) {
            var n = parseFloat(v);
            return (isNaN(n) || !isFinite(n)) ? def : n;
        }

        // ============================
        // Cronograma (sin cambios)
        // ============================
        function agregarCronograma(dia = 1, desde = null, hasta = null) {
            var idDesde = 'desde' + $('#cronograma_body tr').length;
            var idHasta = 'hasta' + $('#cronograma_body tr').length;
            var idDia = 'dia' + $('#cronograma_body tr').length;
            var html = '<tr>'
            +   '<td><button onclick="agregarCronograma($(\'#' + idDia + '\').val(), $(\'#' + idDesde + '\').val(), $(\'#' + idHasta + '\').val());" class="btn btn-success" type="button"><i class="fa fa-clone"></i></button></td>'
            +   '<td><select id="' + idDia + '" class="form-control" name="dia[]">'
                    + '<option' + ((dia == 0)?' selected':'') + ' value="0">Domingo</option>' 
                    + '<option' + ((dia == 1)?' selected':'') + ' value="1">Lunes</option>'
                    + '<option' + ((dia == 2)?' selected':'') + ' value="2">Martes</option>'
                    + '<option' + ((dia == 3)?' selected':'') + ' value="3">Miércoles</option>'
                    + '<option' + ((dia == 4)?' selected':'') + ' value="4">Jueves</option>'
                    + '<option' + ((dia == 5)?' selected':'') + ' value="5">Viernes</option>'
                    + '<option' + ((dia == 6)?' selected':'') + ' value="6">Sábado</option>'
                + '</select></td>'
            +   '<td><input id="' + idDesde + '" name="desde[]" type="text" class="form-control" value="' + ((desde == null)?'':desde) + '" /></td>'
            +   '<td><input id="' + idHasta + '" name="hasta[]" type="text" class="form-control" value="' + ((hasta == null)?'':hasta) + '" /></td>'
            +   '<td><button onclick="$(this).parent().parent().remove();" class="btn btn-danger" type="button"><i class="fa fa-trash-o"></i></button></td>'
            + '</tr>';
            var options = { datepicker:false, format:'H:i' };
            $('#cronograma_body').append(html);
            $('#' + idDesde).datetimepicker(options);
            $('#' + idHasta).datetimepicker(options);
        }

        @if (isset($ruta) && isset($ruta->cronogramas))
            @foreach($ruta->cronogramas as $cronograma)
            agregarCronograma({{ $cronograma->dia }}, '{{ $cronograma->desde->format('H:i') }}', '{{ $cronograma->hasta->format('H:i') }}');
            @endforeach
        @endif

        // ============================
        // Mostrar/ocultar secciones (sin cambios)
        // ============================
        function verificarruta(){
            var eTipoRuta = document.getElementById('tipo_ruta');
            if (eTipoRuta) {
            var tipo_ruta= eTipoRuta.value;
            var div_tipo_ruta_padre=document.getElementById('div-tipo_ruta_padre');
            var div_tipo_ruta_atm=document.getElementById('div-tipo_ruta_atm');
            var tipo_ruta_padre=document.getElementById('tipo_ruta_padre');

            div_tipo_ruta_atm.style="display:none;";
            if(tipo_ruta=='H'){
                div_tipo_ruta_padre.style="";
                if (masc) $('#div_cronograma').show();
            }
            else if(tipo_ruta == 'I' && masc) {
                $('#div_cronograma').show();
            }
            else{
                if (tipo_ruta_padre != null) tipo_ruta_padre.value="";
                div_tipo_ruta_padre.style="display:none;";
                div_tipo_ruta_atm.style="";
                $('#div_cronograma').hide();
            }
            }
        }

        var coop = document.getElementById('cooperativa_id').value;
        if (coop != undefined && coop != null && coop != '') {
            $('#cooperativa_id').trigger('change');
        }
        function getCooperativaId(){ return document.getElementById('cooperativa_id').value; }

        // ============================
        // Ruta (sin cambios)
        // ============================
        function generateRoute(path) {
            var array_aux = [];
            var heatmapData = [];
            for (var i = 0; i < path.length; i++) {
            array_aux.push({lat:parseFloat(path[i].lat),lng:parseFloat(path[i].lng)});
            heatmapData.push(new google.maps.LatLng(parseFloat(path[i].lat),parseFloat(path[i].lng)));
            }
            if (array_aux.length > 0) {
            line.setPath(array_aux);
            line_2.setPath(array_aux);
            map.setCenter(array_aux[0]);
            map.setZoom(13);
            }
            // heatmap opcional si lo necesitas
        }

        // ============================
        // Importar KML: toma el recorrido (LineString) del archivo y lo deja listo para guardar
        // ============================
        function parseKmlCoordinates(texto) {
            // "lng,lat[,alt] lng,lat[,alt] ..." -> [{lat,lng}], descartando basura (p. ej. "-79.96)")
            var puntos = [];
            (texto || '').trim().split(/\s+/).forEach(function (tupla) {
                var partes = tupla.split(',');
                if (partes.length < 2) return;
                var lng = safeFloat(partes[0].replace(/[^0-9.\-]/g, ''));
                var lat = safeFloat(partes[1].replace(/[^0-9.\-]/g, ''));
                if (lat === null || lng === null || Math.abs(lat) > 90 || Math.abs(lng) > 180) return;
                puntos.push({ lat: lat, lng: lng });
            });
            return puntos;
        }

        function importarKml(input) {
            var span = document.getElementById('span_kml');
            var archivo = input.files && input.files[0];
            if (!archivo) return;
            span.textContent = 'Leyendo archivo...';

            var reader = new FileReader();
            reader.onload = function (e) {
                input.value = ''; // permite volver a elegir el mismo archivo
                var xml = new DOMParser().parseFromString(e.target.result, 'text/xml');
                if (xml.getElementsByTagName('parsererror').length > 0) {
                    span.textContent = '';
                    alert('El archivo no es un KML válido.');
                    return;
                }

                // Recorrido: todas las LineString del archivo, en orden.
                var puntos = [];
                var lineas = xml.getElementsByTagName('LineString');
                for (var i = 0; i < lineas.length; i++) {
                    var coords = lineas[i].getElementsByTagName('coordinates')[0];
                    if (coords) puntos = puntos.concat(parseKmlCoordinates(coords.textContent));
                }
                // Si no hay LineString, se arma el recorrido con los Point en orden.
                if (puntos.length === 0) {
                    var pts = xml.getElementsByTagName('Point');
                    for (var j = 0; j < pts.length; j++) {
                        var c = pts[j].getElementsByTagName('coordinates')[0];
                        if (c) puntos = puntos.concat(parseKmlCoordinates(c.textContent));
                    }
                }

                // Quitar puntos repetidos consecutivos (el equipo detenido genera muchos).
                puntos = puntos.filter(function (p, k) {
                    return k === 0 || p.lat !== puntos[k - 1].lat || p.lng !== puntos[k - 1].lng;
                });

                if (puntos.length < 2) {
                    span.textContent = '';
                    alert('El KML no contiene un recorrido (LineString) con coordenadas válidas.');
                    return;
                }

                // Mismo formato que devuelve "Consultar" ({lat, lng, fecha}); es lo que se envía al guardar.
                array_ruta = puntos.map(function (p) { return { lat: p.lat, lng: p.lng, fecha: '' }; });
                generateRoute(array_ruta);

                var bounds = new google.maps.LatLngBounds();
                puntos.forEach(function (p) { bounds.extend(p); });
                map.fitBounds(bounds);

                // Descripción sugerida desde el KML ("Ruta: XXX" en la descripción del documento), solo si está vacía.
                var descripcion = document.getElementById('descripcion');
                if (descripcion && descripcion.value.trim() === '') {
                    var doc = xml.getElementsByTagName('Document')[0];
                    var descNodo = doc ? doc.getElementsByTagName('description')[0] : null;
                    var m = descNodo ? /Ruta:\s*([^<\n]+?)\s*(?:<br>|$)/i.exec(descNodo.textContent) : null;
                    if (m) descripcion.value = m[1].trim();
                }

                span.textContent = 'KML importado: ' + archivo.name + ' (' + array_ruta.length + ' puntos).';
            };
            reader.onerror = function () {
                span.textContent = '';
                alert('No se pudo leer el archivo.');
            };
            reader.readAsText(archivo);
        }

        // ============================
        // Búsqueda de puntos de control (sin cambios visibles)
        // ============================
        function buscarPuntoControl(descripcion, id_cooperativa) {
            var params = { search: descripcion, cooperativa_id:id_cooperativa };
            var url = "{{ url('/puntos-de-control/search-json') }}";
            $('#punto_control').empty();
            $.post(url , params ,function( data ) {
            for (var i = 0; i < data.length; i++) {
                $('#punto_control').append($('<option>', {
                value : data[i]._id,
                text : data[i].descripcion
                }));
            }
            if (data.length > 0) {
                document.getElementById('punto_control').value = data[0]._id;
                setPuntoControlMap(data[0]._id); // ⬅️ más abajo maneja círculos vs polígonos
            } else {
                marker.setMap(null);
                circle.setMap(null);
            }
            }, "json");
        }

        // ============================
        // Edición del punto (sin cambios)
        // ============================
        function toggleDescuentoPunto(){
            var aplicar = $('#aplicar_descuento').is(':checked');
            var input = $('#descuento-modificacion');
            input.prop('disabled', !aplicar);
            if(!aplicar){
                input.val('0');
            }
        }

        // Ida / Regreso son excluyentes: se puede marcar uno o ninguno
        function toggleSentidoMarca(chk){
            if (chk.checked) {
                var otro = (chk.id === 'sentido_marca_ida') ? '#sentido_marca_regreso' : '#sentido_marca_ida';
                $(otro).prop('checked', false);
            }
            actualizarPasadaMarca();
        }

        // La pasada solo aplica si el punto tiene Ida o Regreso marcado.
        function actualizarPasadaMarca(){
            var conSentido = getSentidoMarcaSeleccionado() !== '';
            $('#div-pasada_marca').toggle(conSentido);
            if (!conSentido) $('#pasada_marca').val('');
        }

        // '' o un número de 1 a 10 (como texto).
        function normalizarPasadaMarca(pasada_marca){
            var n = parseInt(pasada_marca, 10);
            return (n >= 1 && n <= {{ \App\Helper\FunctionsHelper::PASADA_MARCA_MAXIMA }}) ? String(n) : '';
        }

        function getSentidoMarcaSeleccionado(){
            if ($('#sentido_marca_ida').is(':checked')) return 'i';
            if ($('#sentido_marca_regreso').is(':checked')) return 'r';
            return '';
        }

        function etiquetaSentidoMarca(sentido_marca, pasada_marca){
            var pasada = normalizarPasadaMarca(pasada_marca);
            pasada = pasada ? ' ' + pasada + 'ª' : '';
            if (sentido_marca === 'i') return ' [IDA' + pasada + ']';
            if (sentido_marca === 'r') return ' [REGRESO' + pasada + ']';
            return '';
        }

        function setDataPuntoControl(adelanto,atraso,puntoControlId,id,tiempo_llegada, calculo="E", redondeo="min",retorno="0", aplicar_descuento="0", descuento="0", sentido_marca="", pasada_marca=""){
            document.getElementById('adelanto-modificacion').value=adelanto;
            document.getElementById('atraso-modificacion').value=atraso;
            document.getElementById('tiempo-llegada-modificacion').value=tiempo_llegada;

            $('input[name="cal_ptocontrol"][value="' + calculo + '"]').prop('checked', true);
            $('input[name="redondeo"][value="' + redondeo + '"]').prop('checked', true);
            $('#retorno').prop('checked', retorno === '1');
            $('#aplicar_descuento').prop('checked', aplicar_descuento === '1');
            $('#descuento-modificacion').val(descuento);
            toggleDescuentoPunto();
            $('#sentido_marca_ida').prop('checked', sentido_marca === 'i');
            $('#sentido_marca_regreso').prop('checked', sentido_marca === 'r');
            $('#pasada_marca').val(normalizarPasadaMarca(pasada_marca));
            actualizarPasadaMarca();

            actualPuntoControliD=id;
            actualPuntoControlLiId=puntoControlId;
        }

        function editarPunto(){
            if(actualPuntoControliD!=null && actualPuntoControlLiId!=null ){
            var adelanto=document.getElementById('adelanto-modificacion').value;
            var atraso=document.getElementById('atraso-modificacion').value;
            var tiempo_llegada=document.getElementById('tiempo-llegada-modificacion').value;
            var calculo=document.querySelector('input[name="cal_ptocontrol"]:checked').value;
            var redondeo=document.querySelector('input[name="redondeo"]:checked').value;
            var retorno = $('#retorno').is(':checked') ? 1 : 0;
            var aplicar_descuento = $('#aplicar_descuento').is(':checked') ? 1 : 0;
            var descuento = $('#descuento-modificacion').val();
            var sentido_marca = getSentidoMarcaSeleccionado();
            var pasada_marca = sentido_marca !== '' ? normalizarPasadaMarca($('#pasada_marca').val()) : '';

            if(adelanto==''||adelanto==null)adelanto='0';
            if(atraso==''||atraso==null)atraso='0';
            if(tiempo_llegada ==''||tiempo_llegada==null)tiempo_llegada='0';
            if(descuento == '' || descuento == null)descuento='0';

            if(parseFloat(tiempo_llegada)>=0  && parseFloat(adelanto)>=0 && parseFloat(atraso)>=0 && parseFloat(descuento)>=0){
                var value= JSON.stringify({
                    id: actualPuntoControliD,
                    adelanto: adelanto,
                    atraso: atraso,
                    tiempo_llegada:tiempo_llegada,
                    secuencia: '',
                    calculo:calculo,
                    redondeo:redondeo,
                    retorno:retorno,
                    aplicar_descuento:aplicar_descuento,
                    descuento:descuento,
                    sentido_marca:sentido_marca,
                    pasada_marca:pasada_marca
                });
                $('#'+actualPuntoControlLiId).find('input[id="puntos_control"]').val(value);
                let texto = $('#'+actualPuntoControlLiId).find('span').text();
                let values = texto.split('|');
                let descripcionPunto = (values[3] || '').replace(/ \[(IDA|REGRESO)( \d+ª)?\]$/, '');
                $('#'+actualPuntoControlLiId).find('span').text('AT: ' + atraso + '|AD: + ' + adelanto + '|T: ' + tiempo_llegada + '|' + descripcionPunto + etiquetaSentidoMarca(sentido_marca, pasada_marca));
                $('#'+actualPuntoControlLiId).find('button[id="set_data_punto"]').attr('onclick',
                "setDataPuntoControl('"+adelanto+"','"+atraso+"','"+actualPuntoControlLiId+"','"+actualPuntoControliD+"','"+tiempo_llegada+"','"+calculo+"','"+redondeo+"','"+retorno+"','"+aplicar_descuento+"','"+descuento+"','"+sentido_marca+"','"+pasada_marca+"');");
            } else {
                alert("Error: Todos los datos ingresados deben ser mayores o iguales a cero.");
            }
            } else {
            alert("Ocurrió un error, no se pudo actualizar el punto de control.");
            }
        }

        // ============================
        // Helpers de dibujo (círculo / polígono)
        // ============================
        function drawCircleOnMap(latitud, longitud, radio){
            var lat = safeFloat(latitud);
            var lng = safeFloat(longitud);
            var rad = safeFloat(radio, 25);

            if (lat === null || lng === null) {
            console.log(" Coordenadas inválidas para círculo:", latitud, longitud);
            return;
            }
            circleMap[indice_puntos]=new google.maps.Circle({
            strokeColor: '#00942b',
            strokeOpacity: 0.8,
            strokeWeight: 2,
            fillColor: '#50ff88',
            fillOpacity: 0.35,
            map: map,
            center: { lat: lat, lng: lng },
            radius: rad
            });
            map.setCenter({lat: lat, lng: lng});
        }

        function drawPolygonOnMap(bloque, poligono){
            // poligono puede venir como string JSON o como array
            if (typeof poligono === "string" && poligono.trim() !== "") {
            try { poligono = JSON.parse(poligono); } catch (e) {
                console.log("Error al parsear polígono:", poligono);
                return;
            }
            }
            if (!Array.isArray(poligono)) {
            console.log("Polígono inválido:", poligono);
            return;
            }

            // limpiar polígono previo en ese índice
            if (polygonMap[bloque]) polygonMap[bloque].setMap(null);

            var coords = poligono
            .map(function(p){ return { lat: safeFloat(p.lat), lng: safeFloat(p.lng) }; })
            .filter(function(p){ return p.lat !== null && p.lng !== null; });

            if (coords.length < 3) {
            console.log(" Polígono requiere al menos 3 coordenadas válidas.");
            return;
            }

            polygonMap[bloque] = new google.maps.Polygon({
            paths: coords,
            strokeColor: "#00942b",
            strokeOpacity: 0.8,
            strokeWeight: 2,
            fillColor: "#00942b",
            fillOpacity: 0.25,
            editable: false,
            map: map
            });

            // bandera roja en centroide
            /*
            var sumLat=0, sumLng=0;
            coords.forEach(function(c){ sumLat += c.lat; sumLng += c.lng; });
            var center = { lat: sumLat/coords.length, lng: sumLng/coords.length };

            new google.maps.Marker({
            map: map,
            position: center,
            icon: {
                url: '{{url("/images/flag.png")}}',
                scaledSize: new google.maps.Size(25, 25),
                labelOrigin: new google.maps.Point(4, 25)
            }
            });
            map.setCenter(center);
            */
        }

        // Muestra un punto de control en el mapa según su tipo
        function verPuntoControl(latitud, longitud, radio, tipo_mar, poligono){
            var t = (typeof tipo_mar === 'undefined' || tipo_mar === null) ? 1 : parseInt(tipo_mar,10);
            if (t === 2) {
            drawPolygonOnMap(indice_puntos, poligono);
            } else {
            drawCircleOnMap(latitud, longitud, radio);
            }
        }

        // Selección visual en la lista (actualiza estilos y centra)
        function viewPuntoControlOnMap(latitud, longitud, indice, tipo_mar, poligono) {
            var t = (typeof tipo_mar === 'undefined' || tipo_mar === null) ? 1 : parseInt(tipo_mar, 10);

            if (t === 2) {
                // Es un polígono: centrar en su centroide
                // Asegurarse de que el polígono venga como array
                if (typeof poligono === "string" && poligono.trim() !== "") {
                    try { poligono = JSON.parse(poligono); } 
                    catch (e) { 
                        console.log("Polígono inválido:", e); 
                        return; 
                    }
                }

                if (Array.isArray(poligono) && poligono.length >= 3) {
                    // Dibujar el polígono
                    drawPolygonOnMap(indice, poligono);

                    // Calcular centroide
                    let sumLat = 0, sumLng = 0, count = 0;
                    poligono.forEach(function(p) {
                        const lat = parseFloat(p.lat);
                        const lng = parseFloat(p.lng);
                        if (!isNaN(lat) && !isNaN(lng)) {
                            sumLat += lat;
                            sumLng += lng;
                            count++;
                        }
                    });

                    if (count > 0) {
                        const center = { lat: sumLat / count, lng: sumLng / count };
                        map.setCenter(center);
                        map.setZoom(16);

                    
                    } else {
                        console.warn(" No se pudo calcular centroide: coordenadas inválidas");
                    }
                } else {
                    console.warn(" Polígono vacío o inválido:", poligono);
                }
            } 
            else {
                // Tipo punto (círculo normal)
                for (var i = 0; i < 14; i++) {
                    if (circleMap[i] != null) {
                        if (i == indice)
                            circleMap[i].setOptions({ strokeColor: '#0000FF', fillColor: '#2E64FE' });
                        else
                            circleMap[i].setOptions({ strokeColor: '#00942b', fillColor: '#50ff88' });
                    }
                }

                var lat = safeFloat(latitud), lng = safeFloat(longitud);
                if (lat !== null && lng !== null) {
                    map.setCenter({ lat: lat, lng: lng });
                    map.setZoom(16);
                }
            }
        }


        // ============================
        // Modales de mapas (sin cambios)
        // ============================
        $('#search').on('shown.bs.modal', function (e) {
            google.maps.event.trigger(puntoControlMap,'resize');
        });
        $('#view').on('shown.bs.modal', function (e) {
            google.maps.event.trigger(viewMap,'resize');
            viewMap.setCenter(viewMarker.getPosition());
        });

        // ============================
        // Vista previa del punto (AJAX) — ahora soporta polígono
        // ============================
        function setPuntoControlMap(id){
            var url = "{{ url('/puntos-de-control') }}/" + id;
            $.get(url, function (data) {
            // limpiar anteriores
            marker.setMap(null);
            circle.setMap(null);

            // tipo_mar: 2 = polígono
            if (parseInt(data.tipo_mar,10) === 2 && data.poligono) {
                // Dibuja polígono en el mapa del modal de búsqueda (puntoControlMap)
                // Reutilizamos la lógica de drawPolygon pero en este mapa:
                var pol = data.poligono;
                if (typeof pol === "string" && pol.trim() !== "") {
                try { pol = JSON.parse(pol); } catch(e){ pol = null; }
                }
                if (Array.isArray(pol)) {
                // construir coords válidas
                var coords = pol
                    .map(function(p){ return { lat: safeFloat(p.lat), lng: safeFloat(p.lng) }; })
                    .filter(function(p){ return p.lat !== null && p.lng !== null; });

                if (coords.length >= 3) {
                    // polígono temporal en puntoControlMap
                    var tempPoly = new google.maps.Polygon({
                    paths: coords,
                    strokeColor: "#00942b",
                    strokeOpacity: 0.8,
                    strokeWeight: 2,
                    fillColor: "#00942b",
                    fillOpacity: 0.25,
                    editable: false,
                    map: puntoControlMap
                    });

                    // bandera y centrado
                    /*
                    var sumLat=0, sumLng=0;
                    coords.forEach(function(c){ sumLat += c.lat; sumLng += c.lng; });

                    var center = { lat: sumLat/coords.length, lng: sumLng/coords.length };
                    new google.maps.Marker({
                    map: puntoControlMap,
                    position: center,
                    icon: { url: '{{url("/images/flag.png")}}', scaledSize: new google.maps.Size(25,25) }
                    });
                    puntoControlMap.setCenter(center);
                    */
                }
                }
                return;
            }

            // tipo_mar: 1 = círculo
            var lat = safeFloat(data.latitud);
            var lng = safeFloat(data.longitud);
            var rad = safeFloat(data.radio, 25);

            if (lat === null || lng === null) {
                console.log(" Punto de control sin coordenadas válidas (tipo_mar=1 esperado).");
                return;
            }

            marker.setPosition({ lat: lat, lng: lng });
            circle.setCenter(marker.getPosition());
            circle.setRadius(rad);
            marker.setMap(puntoControlMap);
            circle.setMap(puntoControlMap);
            puntoControlMap.setCenter(marker.getPosition());
            }, 'json');
        }

        // ============================
        // Alta de punto desde selector (sin tocar la data de Blade)
        // ============================
        function seleccionar() {
            var id = document.getElementById('punto_control').value;
            var adelanto = document.getElementById('adelanto').value;
            var atraso = document.getElementById('atraso').value;
            var tiempo_llegada = document.getElementById('tiempo-llegada').value;
            if(adelanto==null||adelanto=='') adelanto='0';
            if(atraso == null||atraso=='') atraso = '0';
            if(tiempo_llegada==null||tiempo_llegada=='') tiempo_llegada='0';

            if (id != null) {
            if (list.length == 18) {
                alert('Error: Una ruta no puede tener más de 14 puntos de control.');
                return;
            } else {
                var aux, cont=1;
                for (var i = 0; i < list.length; i++) {
                aux = JSON.parse(list[i].value);
                if (aux.id == id) {
                    if(cont==2){
                    alert('No puede ingresar un mismo punto de control más de dos veces.');
                    return;
                    } else cont++;
                }
                }
            }

            if(parseFloat(tiempo_llegada)>=0 && parseFloat(adelanto)>=0 && parseFloat(atraso)>=0){
                var id_punto_aux=[];
                var punto_control=null;

                @foreach($puntos_control as $punto_control)
                punto_control ='{{$punto_control["_id"]}}';
                if(punto_control == id) {
                    id_punto_aux.push({
                    latitud:'{{$punto_control["latitud"]}}',
                    longitud:'{{$punto_control["longitud"]}}',
                    descripcion:'{{$punto_control["descripcion"]}}',
                    radio:'{{$punto_control["radio"]}}',
                    // Si existen en tus datos, puedes exponerlos aquí:
                    tipo_mar:'{{$punto_control["tipo_mar"] ?? 1}}',
                    poligono:`{!! isset($punto_control["poligono"]) ? json_encode($punto_control["poligono"]) : '' !!}`
                    });
                }
                @endforeach

                var puntoControlId = 'punto_control_' + id+'_'+id_indice_aux;

                var value= JSON.stringify({
                id:  id,
                adelanto: adelanto,
                atraso: atraso,
                tiempo_llegada: tiempo_llegada,
                secuencia: '',
                calculo:'E',
                redondeo:'min',
                retorno:0,
                aplicar_descuento:0,
                descuento:0,
                sentido_marca:'',
                pasada_marca:''
                });

                if (id_punto_aux.length != 0) {
                var pc = id_punto_aux[0];
                var html = '<li class="ui-state-default" id="' + puntoControlId + '">' +
                '<div class="punto-control">' +
                    '<input type="hidden" name="puntos_control[]" id="puntos_control" value=\'' + value + '\' />' +
                    '<span>AT: ' + atraso + '|AD: ' + adelanto + '|T: ' + tiempo_llegada + '|' + pc.descripcion + '</span><br/>' +

                    // 🔹 Botón seguro con data-* en lugar de backticks
                    '<button ' +
                    'type="button" class="btn btn-info btn-sm" ' +
                    'data-latitud="' + (pc.latitud ?? '') + '" ' +
                    'data-longitud="' + (pc.longitud ?? '') + '" ' +
                    'data-tipo-mar="' + (pc.tipo_mar ?? 1) + '" ' +
                    'data-poligono=\'' + (pc.poligono ? JSON.stringify(pc.poligono) : "[]") + '\' ' +
                    'onclick="(function(btn){ ' +
                        'const lat = btn.dataset.latitud; ' +
                        'const lng = btn.dataset.longitud; ' +
                        'const tipo = parseInt(btn.dataset.tipoMar || 1); ' +
                        'const pol = btn.dataset.poligono ? JSON.parse(btn.dataset.poligono) : []; ' +
                        'viewPuntoControlOnMap(lat, lng, ' + indice_puntos + ', tipo, pol); ' +
                    '})(this);">' +
                        '<i class="fa fa-eye"></i>' +
                    '</button>' +

                    '<button onclick="removePuntoControl(\'' + puntoControlId + '\', \'' + indice_puntos + '\');" type="button" class="btn btn-danger btn-sm"><i class="fa fa-power-off"></i></button>' +
                    '<button id="set_data_punto" data-toggle="modal" data-target="#modificar_punto" ' +
                    'onclick="setDataPuntoControl(\'' + adelanto + '\', \'' + atraso + '\', \'' + puntoControlId + '\', \'' + id + '\', \'' + tiempo_llegada + '\', \'E\', \'min\', \'0\', \'0\', \'0\', \'\');" ' +
                    'type="button" class="btn btn-default btn-sm"><i class="fa fa-edit"></i></button>' +
                '</div>' +
                '</li>';


                $('#sortable').append(html);
                // pintar según tipo
                verPuntoControl(pc.latitud, pc.longitud, pc.radio, pc.tipo_mar, pc.poligono);
                indice_puntos++;
                id_indice_aux++;
                }
            } else {
                alert("Error: Todos los datos ingresados deben ser mayores o iguales a cero.");
            }
            }
        }

        // ============================
        // Construcción de la lista desde datos existentes
        // ============================
        function getPuntosControlHtml(param_punto){
            console.log(param_punto)
            var puntoControlId = 'punto_control_' + param_punto.id+'_'+id_indice_aux;

            // Asegurar defaults si no vienen
            var tipoMar = (typeof param_punto.tipo_mar === 'undefined' || param_punto.tipo_mar === null) ? 1 : param_punto.tipo_mar;
            var polig = param_punto.poligono ? param_punto.poligono : '';
            var sentidoMarca = (param_punto.sentido_marca === 'i' || param_punto.sentido_marca === 'r') ? param_punto.sentido_marca : '';
            var pasadaMarca = sentidoMarca !== '' ? normalizarPasadaMarca(param_punto.pasada_marca) : '';

            var html = '<li class="ui-state-default" id="' + puntoControlId + '">' +
            '<div class="punto-control">' +
                '<input type="hidden" name="puntos_control[]" id="puntos_control" value=\'' + JSON.stringify({
                id: param_punto.id,
                adelanto: param_punto.adelanto,
                atraso: param_punto.atraso,
                tiempo_llegada: param_punto.tiempo_llegada,
                secuencia: '',
                calculo:param_punto.calculo,
                redondeo:param_punto.redondeo,
                retorno:param_punto.retorno,
                aplicar_descuento:(typeof param_punto.aplicar_descuento !== 'undefined' ? param_punto.aplicar_descuento : 0),
                descuento:(typeof param_punto.descuento !== 'undefined' ? param_punto.descuento : 0),
                sentido_marca:sentidoMarca,
                pasada_marca:pasadaMarca,

                }) + '\' />' +
                '<span>AT: ' + param_punto.atraso + '|AD: ' + param_punto.adelanto + '|T: ' + param_punto.tiempo_llegada + '|' + param_punto.descripcion + etiquetaSentidoMarca(sentidoMarca, pasadaMarca) + '</span><br/>' +

                // ✅ Botón corregido sin backticks ni comillas anidadas
                '<button ' +
                'type="button" class="btn btn-info btn-sm" ' +
                'data-latitud="' + (param_punto.latitud ?? '') + '" ' +
                'data-longitud="' + (param_punto.longitud ?? '') + '" ' +
                'data-tipo-mar="' + tipoMar + '" ' +
                'data-poligono=\'' + (polig ? JSON.stringify(polig) : "[]") + '\' ' +
                'onclick="(function(btn){ ' +
                    'const lat = btn.dataset.latitud; ' +
                    'const lng = btn.dataset.longitud; ' +
                    'const tipo = parseInt(btn.dataset.tipoMar || 1); ' +
                    'const pol = btn.dataset.poligono ? JSON.parse(btn.dataset.poligono) : []; ' +
                    'viewPuntoControlOnMap(lat, lng, ' + indice_puntos + ', tipo, pol); ' +
                '})(this);">' +
                    '<i class="fa fa-eye"></i>' +
                '</button>' +

                '<button onclick="removePuntoControl(\'' + puntoControlId + '\', \'' + indice_puntos + '\');" type="button" class="btn btn-danger btn-sm"><i class="fa fa-power-off"></i></button>' +
                '<button id="set_data_punto" data-toggle="modal" data-target="#modificar_punto" ' +
                'onclick="setDataPuntoControl(\'' + param_punto.adelanto + '\', \'' + param_punto.atraso + '\', \'' + puntoControlId + '\', \'' + param_punto.id + '\', \'' + param_punto.tiempo_llegada + '\', \'' + param_punto.calculo + '\', \'' + param_punto.redondeo + '\', \'' + param_punto.retorno + '\', \'' + (typeof param_punto.aplicar_descuento !== 'undefined' ? param_punto.aplicar_descuento : 0) + '\', \'' + (typeof param_punto.descuento !== 'undefined' ? param_punto.descuento : 0) + '\', \'' + sentidoMarca + '\', \'' + pasadaMarca + '\');" ' +
                'type="button" class="btn btn-default btn-sm"><i class="fa fa-edit"></i></button>' +
            '</div>' +
            '</li>';


            $('#sortable').append(html);
            verPuntoControl(param_punto.latitud, param_punto.longitud, param_punto.radio, tipoMar, polig);
            indice_puntos++;
            id_indice_aux++;
        }

        // ============================
        // Eliminar punto (sin cambios)
        // ============================
        function removePuntoControl(id,i){
            $('#' + id).remove();
            if (circleMap[i]!=null) circleMap[i].setMap(null);
            if (polygonMap[i]!=null) polygonMap[i].setMap(null);
        }

        // ============================
        // Varios (sin cambios)
        // ============================
        var id_cooperativa=null;
        @if(isset($cooperativa))
            id_cooperativa='{{$cooperativa}}';
        @endif

        $('#div-unidad').empty();
        $('#div-tipo_ruta_padre').empty();
        $('#div-tipo_ruta').empty();

        function getIdCooperativa(){ return id_cooperativa; }

        $('#fecha_inicio').datetimepicker();
        $('#fecha_fin').datetimepicker();
        $('#search_modal').on('shown.bs.modal', function (e) {
            google.maps.event.trigger(puntoControlMap, "resize");
            if (marker && marker.getPosition()) {
            puntoControlMap.setCenter(marker.getPosition());
            }
        });
        $('#div_cronograma').hide();
        var tipo = null;
        @if (isset($ruta))
            tipo = '{{ $ruta->tipo_ruta }}';
        @endif

        $('#todo_usuario').click(function () {
            var checked = $('#todo_usuario').is(':checked');
            $("#usuario_id").find("option").each(function() {
            $(this).prop('selected', checked);
            $('#usuario_id').trigger('chosen:updated');
            });
            if (!checked) $('#div_usuarios').show();
            else $('#div_usuarios').hide();
        });

        @if(isset($ruta) && isset($ruta->todo_usuario))
            @if($ruta->todo_usuario)
            $('#todo_usuario').prop('checked', true);
            $('#div_usuarios').hide();
            @else
            $('#div_usuarios').show();
            @endif
        @endif

        function llenarUnidades(url, tipo_usuario_valor, id_cooperativa){
            var cooperativa_id;

            if(tipo_usuario_valor=='1')
            cooperativa_id = document.getElementById('cooperativa_id').value;
            else
            cooperativa_id=id_cooperativa;

            var div_unidad=  $('#div-unidad'); div_unidad.empty();
            var tipo_ruta_padre=  $('#div-tipo_ruta_padre'); tipo_ruta_padre.empty();
            var tipo_ruta_atm=  $('#div-tipo_ruta_atm'); tipo_ruta_atm.empty();
            var usuarios=$('#div_usuarios'); usuarios.empty();
            var tipo_ruta=  $('#div-tipo_ruta'); tipo_ruta.empty();

            $.post(url, { cooperativa_id:cooperativa_id, opcion:'getUnidades' }, function( data ) {
            var coo = data.cooperativa;
            masc = (coo.mascara == 'S');
            div_unidad.append(
                '<label for="unidad_id">Unidad</label>'+
                '<select class="form-control" id="unidad_id" name="unidad_id">'+
                ' <option value="" disabled selected hidden>Seleccione...</option>'+
                ' </select>'+
                ' <span class="help-block" id="span_unidad"></span>'
            );
            var select=$('#unidad_id');
            for (var i = 0, len = data.unidades.length; i < len; i++)
                select.append('<option  value=\''+ data.unidades[i]._id + '\'> '+  data.unidades[i].descripcion +'</option>');
            }, "json");

            $.post(url, { cooperativa_id:cooperativa_id, opcion:'getRutasPadres' }, function( data ) {
            tipo_ruta.append(
                '<label for="tipo_ruta">Tipo ruta</label>'+
                '<select class="form-control" id="tipo_ruta" name="tipo_ruta"  onchange="verificarruta();">'+
                '<option value="" disabled selected hidden>Seleccione...</option>'+
                '<option value="I">Individual</option>'+
                '<option value="C">Cooperativa</option>'+
                '<option value="P">Padre</option>'+
                '<option value="H">Hijo</option>'+
                ' </select>'+
                ' <span class="help-block" id="span_tipo_ruta"></span>'
            );
            if (tipo != null) $('#tipo_ruta').val(tipo);
            $('#tipo_ruta').trigger('change');
            tipo_ruta_padre.append(
                '<label for="tipo_ruta_padre">Ruta Padre</label>'+
                '<select class="form-control" id="tipo_ruta_padre" name="tipo_ruta_padre">'+
                '<option value="" disabled selected hidden>Seleccione...</option>'+
                ' </select>'+
                ' <span class="help-block" id="span_tipo_ruta_padre"></span>'
            );
            var select=$('#tipo_ruta_padre');
            for (var i = 0, len = data.rutaspadres.length; i < len; i++)
                select.append('<option  value=\''+ data.rutaspadres[i]._id + '\'> '+  data.rutaspadres[i].descripcion +'</option>');
            }, "json");

            $.post(url, { cooperativa_id:cooperativa_id, opcion:'getRutasATM' }, function( data ) {
            tipo_ruta_atm.append(
                '<label for="tipo_ruta_atm">Ruta ATM</label>'+
                '<select class="form-control" id="tipo_ruta_atm" name="tipo_ruta_atm">'+
                '<option value="" disabled selected hidden>Seleccione...</option>'+
                ' </select>'
            );
            var select=$('#tipo_ruta_atm');
            for (var i = 0, len = data.rutasatm.length; i < len; i++)
                select.append('<option  value=\''+ data.rutasatm[i]._id + '\'> '+  data.rutasatm[i].descripcion +'</option>');
            @if(isset($ruta) && isset($ruta->ruta_atm))
                var select_tipo_ruta_atm=document.getElementById('tipo_ruta_atm');
                select_tipo_ruta_atm.value='{{$ruta->ruta_atm}}';
            @endif
            }, "json");

            $.post(url, { cooperativa_id:cooperativa_id, opcion:'getUserCompartido' }, function( data ) {
            usuarios.append(
                '<select class="form-control" data-placeholder="Usuarios Compartido" multiple name="usuarios[]"  id="usuario_id">'+
                ' </select>'+
                ' <span class="help-block" id="span_unidad"></span>'
            );
            var select=$('#usuario_id');
            $('#usuario_id').chosen({ width : '100%' });
            for (var i = 0, len = data.usuarios.length; i < len; i++){
                select.append('<option  value=\''+ data.usuarios[i]._id + '\'> '+  data.usuarios[i].name +'</option>');
                $('#usuario_id').trigger('chosen:updated');
            }

            @if(isset($ruta) && isset($ruta->usuarios_ruta))
                var usuarios_select=[];
                @if($ruta->usuarios_ruta != null)
                @foreach ($ruta->usuarios_ruta as $usuario)
                    usuarios_select.push('{{ $usuario }}');
                @endforeach
                $('#usuario_id').val(usuarios_select).trigger('chosen:updated');
                @endif
            @endif
            },"json");
        }
    </script>

    <script src="{{ asset('js/ruta.js') }}"></script>

    <script>
        // ============================
        // Media vuelta: check + ruta completa (padre) de la misma cooperativa con select2
        // ============================
        var rutaEditadaId = {!! json_encode(isset($ruta) ? (string) $ruta->_id : null) !!};
        var esMediaVueltaActual = {!! json_encode(isset($ruta) && $ruta->media_vuelta === true) !!};
        var rutaMediaVueltaActual = {!! json_encode(isset($ruta) && $ruta->media_vuelta === true ? (string) $ruta->ruta_media_vuelta_id : null) !!};

        function cooperativaMediaVuelta() {
            var select = document.getElementById('cooperativa_id');
            return (select && select.value) ? select.value : id_cooperativa;
        }

        function toggleMediaVuelta() {
            $('#div-ruta_media_vuelta').toggle($('#media_vuelta').is(':checked'));
            $('#div-media_vuelta').removeClass('has-error');
            $('#span_ruta_media_vuelta').empty();
        }

        function cargarRutasMediaVuelta() {
            var cooperativa = cooperativaMediaVuelta();
            var $div = $('#div-media_vuelta');
            var $select = $('#ruta_media_vuelta_id');
            if (!cooperativa) { $div.hide(); return; }
            $.post("{{ url('/rutas') }}", {
                cooperativa_id: cooperativa,
                opcion: 'getRutasMediaVuelta',
                ruta_id: rutaEditadaId || ''
            }, function (data) {
                var seleccionada = $select.val() || rutaMediaVueltaActual;
                if ($select.hasClass('select2-hidden-accessible')) $select.select2('destroy');
                $select.empty().append(new Option('', '', false, false));
                (data.rutas || []).forEach(function (ruta) {
                    var marcar = ruta.id === seleccionada;
                    $select.append(new Option(ruta.text, ruta.id, marcar, marcar));
                });
                $select.select2({ width: '100%', placeholder: 'Buscar ruta...', allowClear: true });
                // Visible si la cooperativa la habilita, o si la ruta ya es media vuelta (para poder quitarla).
                $div.toggle(data.habilitada === true || esMediaVueltaActual);
                toggleMediaVuelta();
            }, 'json');
        }

        $(function () {
            cargarRutasMediaVuelta();
            $(document).on('change', '#cooperativa_id', function () {
                $('#ruta_media_vuelta_id').val(null);
                rutaMediaVueltaActual = null;
                cargarRutasMediaVuelta();
            });
        });
    </script>

    <script src="https://maps.googleapis.com/maps/api/js?key=&libraries=places,geometry,visualization&callback=initMap"
    async defer></script>




@endsection
