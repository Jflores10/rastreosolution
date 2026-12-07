@extends('layouts.app')
@section('title')
Reportes
@endsection
@section('styles')
<style>
	.table>tbody>tr>td, .table>tbody>tr>th, .table>tfoot>tr>td, .table>tfoot>tr>th, .table>thead>tr>td, .table>thead>tr>th
	{
		padding :3px;
	}
	.btn {
		padding : 3.5px 3px;
	}
</style>
@endsection
@section('content')

<div class="page-title">
    <div class="title_left">
        <h3>Despachos</h3>
    </div>
</div>
<div class="clearfix"></div>
<div class="row">
    <div class="col-md-12 col-sm-12 col-xs-12">
        <div class="x_panel">
            <div class="x_title">
                <h2>Reportes de despachos</h2>
                <div class="clearfix"></div>
            </div>
            <div class="x_content">
                <br/>
                    <div class="col-lg-12 col-md-12 col-sm-12">
                        <div class="form-group text-right">
                            <div class="btn-group" role="group" aria-label="...">
                                <button onclick="finalizarTodosv2();" type="button" class="btn btn-success">Recalcular Despachos</button>
                                <button onclick="excelCompleto();" type="button" class="btn btn-primary">Generar por unidades</button>
                                <button onclick="excelUnaHoja();" type="button" class="btn btn-info">Generar por hoja</button>
                                <button onclick="excelPorRutas();" type="button" class="btn btn-default">Generar por rutas</button>
                                <button onclick="excelPorRutasSinVueltas();" type="button" class="btn btn-primary">Generar por rutas (sin vueltas)</button>
                                <button onclick="excelMultas();" type="button" class="btn btn-default">Tiempos</button>
                                <button onclick="construirImpresionMulta();" type="button" class="btn btn-default">TicketMultas</button>
                            </div>
                        </div>
                        
                        <form id="form" method="POST" action="{{ url('/reportes') }}">
                            {{ csrf_field() }}
                            <br/>
                            <div class="col-lg-6 col-md-6 col-sm-12">
                                <div class="form-group" id="div-cooperativa">
                                    <select data-placeholder="Cooperativa" class="form-control" id="cooperativa_id" name="cooperativa_id">
                                        @foreach ($cooperativas as $cooperativa)
                                            <option value="{{ $cooperativa->_id }}" data-algoritmo="{{ json_encode($cooperativa->distancia_haversine)}}">{{ $cooperativa->descripcion }}</option>
                                        @endforeach
                                    </select>
                                    <span class="help-block" id="span_cooperativa"></span>
                                </div>

                                <div class="form-group" id="div-unidad">
                                    <label>Unidades</label>
                                    <div class="checkbox">
                                        <label><input type="checkbox" id="seleccionar_unidades" /> Todas</label>
                                    </div>
                                    <div id="div_unidades">
                                    	<select data-placeholder="Unidades" multiple class="form-control select2" id="unidad_id" name="unidad_id[]">
                                    	</select>
                                    </div>
                                    <span class="help-block" id="span_unidad"></span>
                                </div>

                                <div class="form-group" id="div-ruta">
                                	<label>Rutas</label>
                                    <div class="checkbox">
                                        <label><input type="checkbox" id="seleccionar_rutas" /> Todas</label>
                                    </div>
                                    <select data-placeholder="Rutas" multiple name="ruta_id[]" class="form-control select2" id="ruta_id" name="ruta_id">
                                    </select>
                                    <span class="help-block" id="span_ruta"></span>
                                </div>
                            </div>

                            <div class="col-lg-6 col-md-6 col-sm-12">
                                <div class="col-lg-3 col-md-3 col-sm-12">
                                    <div class="form-group">
                                        <div class="radio">
                                            <label for="hoy">
                                                <input type="radio" id="hoy" name="filtro_fecha" /> Hoy
                                            </label>
                                        </div>
                                        <div class="radio">
                                            <label for="ayer">
                                                <input type="radio" id="ayer" name="filtro_fecha" /> Ayer
                                            </label>
                                        </div>
                                        <div class="radio">
                                            <label for="personalizado">
                                                <input type="radio" id="personalizado" name="filtro_fecha" /> Personalizado
                                            </label>
                                        </div>
                                        <hr>
                                        <div class="form-group">
                                            <div class="radio">
                                                <label for="gps">
                                                    <input type="radio" value="gps" id="gps" name="tip_calculo" checked /> Dispositivo GPS
                                                </label>
                                            </div>
                                            
                                            <div class="radio">
                                                <label for="algoritmo">
                                                    <input type="radio" value="algoritmo" id="algoritmo" name="tip_calculo" />Algoritmo
                                                </label>
                                            </div>
                                            
                                        </div>

                                        
                                    </div>
                                    
                                </div>
                             
                                <div class="col-lg-3 col-md-3 col-sm-12">
                                    <div class="form-group" id="div-fecha-inicio">
                                        <input placeholder="Desde" name="desde" id="fecha_inicio" autocomplete="off" autocorrect="off" class="form-control" type="text" />
                                        <span class="help-block" id="span_fecha_inicio"></span>
                                    </div>

                                    <div class="form-group" id="div-fecha-fin">
                                        <input placeholder="Hasta" name="hasta" id="fecha_fin" autocomplete="off" autocorrect="off" class="form-control" type="text" />
                                        <span class="help-block" id="span_fecha_fin"></span>
                                    </div>
                                    <br>
                                    <input type="hidden" id="filter" name="filter[]"/>
                                    <div class="form-group text-center">
                                        <input onclick="search();" type="button" value="Buscar" class="btn btn-primary" />
                                    </div>
                                </div>
                            </div>
                            <div class="modal fade" id="modal" tabindex="-1" role="dialog" aria-labelledby="modalLabel">
                            <div class="modal-dialog" role="document">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                                        <h4 class="modal-title" id="modalLabel">Filtro de datos</h4>
                                    </div>
                                    <div class="modal-body">
                                        <div class="row">
                                            <div class="col-lg-12 col-sm-12 col-md-12">
                                                <label><input checked type="checkbox" name="filtros[]" value="C" /> Conductor</label>
                                                <label><input checked type="checkbox" name="filtros[]" value="CONT" /> Contador marca</label>
                                                <label><input checked type="checkbox" name="filtros[]" value="P" /> Pasajeros</label>
                                                <label><input checked type="checkbox" name="filtros[]" value="R" /> Reloj</label>
                                                <label><input checked type="checkbox" name="filtros[]" value="CI" /> Contador inicial</label>
                                                <label><input checked type="checkbox" name="filtros[]" value="M" /> Marca</label>
                                                <label><input checked type="checkbox" name="filtros[]" value="ATAD" /> Atrasos y adelantos</label>
                                                <label><input checked type="checkbox" name="filtros[]" value="CF" /> Contador final</label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button id="generar" type="button"  class="btn btn-primary">Generar</button>
                                    </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                <br/>
                <div id="report">
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modal_errorATM" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        <h4 class="modal-title" id="myModalLabel">Error ATM</h4>
      </div>
      <div class="modal-body">
        <div class="row">
          <div class="col-lg-12">
            <div class="form-group">
            <label>Error</label>
            <textarea type="text" readonly name="errorATM" id="errorATM" class="form-control"></textarea>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

@endsection

@section('scripts')
    <script>
        window.TICKETS_CONFIG = {
            urlDespachos: '{{ url('/despachos') }}',
            formatos: {!! json_encode((object) \App\Cooperativa::mapaFormatosTicket()) !!}
        };
    </script>
    <script src="{{ asset('js/tickets-despacho.js') }}?v={{ @filemtime(public_path('js/tickets-despacho.js')) }}"></script>
<script>
    
    $(document).ready(function() {
        $('#unidad_id').select2({
            width: '100%',
        });

        $('#ruta_id').select2({
            width: '100%',
        });
    });
    

    window.onload = function () { 
        $('#menu_toggle').trigger('click');
      
    }
    $(document).ready(function() {
        // Obtener el valor del option seleccionado por defecto
        var selectedOption = $('#f option:selected');
        var algoritmo = selectedOption.data('algoritmo');

        // Comprobar si algoritmo es falso o vacío
        if (!algoritmo) {
            // Ocultar el radio de id="algoritmo"
            $('#algoritmo').closest('.radio').hide();
        }

        // También actualizar al cambiar el select
        $('#cooperativa_id').change(function() {
            var selectedOption = $(this).find('option:selected');
            var algoritmo = selectedOption.data('algoritmo');

            if (!algoritmo) {
                $('#algoritmo').closest('.radio').hide();
            } else {
                $('#algoritmo').closest('.radio').show();
            }
        });
    });


	function recalcular(id)
	{
		var url = '{{ url("/despachos") }}' + '/' + id + '/finish';
        $('#progress').modal('show');
        $.get(url, function (data) {
            if(data.error == false){
                var array_path=[];
                for(var i=0; i<data.rutarecorrido.length ; i++)
                {
                    array_path.push({lat:parseFloat(data.rutarecorrido[i].lat),
                        lng:parseFloat(data.rutarecorrido[i].lng)});
                }
                
                ruta = new google.maps.Polyline({
                    geodesic: true,
                    strokeWeight: 20,
                    path:array_path
                });
                var array_corte=[];
                for(var i=0; i<data.recorridos.length ; i++)
                {
                    let latitud=data.recorridos[i].latitud;
                    let longitud=data.recorridos[i].longitud; 

                    var isLocationOnEdge = google.maps.geometry.poly.isLocationOnEdge;
                    //1e-3
                
                    let result=isLocationOnEdge(new google.maps.LatLng(parseFloat(latitud), parseFloat(longitud)), ruta, 0.0010);

                    if(!result){
                        /*console.log('ERROR');
                        console.log(latitud);
                        console.log(longitud);*/
                        array_corte.push({
                            'lat':parseFloat(latitud),
                            'lng':parseFloat(longitud)
                        });
                        
                    }
                }
                /***GUARDAR COORDENADAS Y SI CORTE TUBO */
                if(array_corte.length>0){
                    let url_corte='{{ url("/despachos")}}'+"/cortetubo";
                    var params = {
                        array_corte : array_corte,
                        despacho_id:id
                    };
                    $.post(url_corte,params, function (data) {
                        search();
                        $('#progress').modal('hide');
                    });
                }else{
                    search();
                    $('#progress').modal('hide');
                }
            }else{
                alert('Error al recalcular el despacho');
                search();
                $('#progress').modal('hide');
            }
           
        }, 'json');
	}

    function recalcularv2(id)
	{
		var url = '{{ url("/despachos") }}' + '/' + id + '/finishv2';
        //$('#progress').modal('show');
        $.get(url, function (data) {
            if(data.error == false){
                var array_path=[];
                for(var i=0; i<data.rutarecorrido.length ; i++)
                {
                    array_path.push({lat:parseFloat(data.rutarecorrido[i].lat),
                        lng:parseFloat(data.rutarecorrido[i].lng)});
                }
                
                ruta = new google.maps.Polyline({
                    geodesic: true,
                    strokeWeight: 20,
                    path:array_path
                });
                var array_corte=[];
                for(var i=0; i<data.recorridos.length ; i++)
                {
                    let latitud=data.recorridos[i].latitud;
                    let longitud=data.recorridos[i].longitud; 

                    var isLocationOnEdge = google.maps.geometry.poly.isLocationOnEdge;
                    //1e-3
                
                    let result=isLocationOnEdge(new google.maps.LatLng(parseFloat(latitud), parseFloat(longitud)), ruta, 0.0010);

                    if(!result){
                        /*console.log('ERROR');
                        console.log(latitud);
                        console.log(longitud);*/
                        array_corte.push({
                            'lat':parseFloat(latitud),
                            'lng':parseFloat(longitud)
                        });
                        
                    }
                }
                /***GUARDAR COORDENADAS Y SI CORTE TUBO */
                if(array_corte.length>0){
                    let url_corte='{{ url("/despachos")}}'+"/cortetubo";
                    var params = {
                        array_corte : array_corte,
                        despacho_id:id
                    };
                    $.post(url_corte,params, function (data) {
                        search();
                        $('#progress').modal('hide');
                    });
                }else{
                    search();
                    $('#progress').modal('hide');
                }
            }else{
                alert('Error al recalcular el despacho');
                search();
                $('#progress').modal('hide');
            }
           
        }, 'json');
	}

    function finalizarTodosv2() {
        if (confirm("¿Seguro que desea recalcular los despachos ?")) {

            var form = document.getElementById('form');
            form.action = "{{ url('despachos/despachosfinalizar/v2')}}";
            $('#progress').modal('show');
            $.post(form.action,
                $('#form').serialize() , function (data) {
                    search();
                    //$('#report').empty().append(data);
                    $('#progress').modal('hide');
            });

        }
    }

    function excelMultas() {
        var cooperativa_id=document.getElementById('cooperativa_id').value;
        var form = document.getElementById('form');
        if(cooperativa_id != null && cooperativa_id != undefined){
            form.action = '/reportes/multasunidades';
            form.submit(); 
        }else{
            alert('Seleccione una cooperativa');
        }
    }

    function errorAtm(id)
    {
        var url = '{{ url("/despachos/error") }}' + '/' + id;
        $('#progress').modal('show');
        $('#errorATM').val('');
        $.get(url, function (data) {
            $('#modal_errorATM').modal('show');
            $('#errorATM').val((data.error_ATM == undefined || data.error_ATM == null)?'En proceso de envio...':data.error_ATM);
            $('#progress').modal('hide');
        }, 'json');
    }

    function reenviarATM(id){
        var url = '{{ url("/despachos/reenviarATM") }}' + '/' + id;
        $('#progress').modal('show');
        $.post(url, function (data) {
            if(!data.error){
                $('#progress').modal('hide');
                location.reload(true);
            }else{
                alert('Error al actualizar el despacho');
                $('#progress').modal('hide');
                location.reload(true);
            }
        }, 'json');
    }

    function cargaDatosCooperativa(id)
    {
        $('#unidad_id').empty();
        $('#ruta_id').empty();
        var url = '{{ url("/reportes/cargar") }}' + '/' + id;
        $.get(url, function (data) {
            for (var i = 0; i < data.unidades.length; i++)
            {
                $('#unidad_id').append('<option value="' +  data.unidades[i]._id + '">' + data.unidades[i].descripcion + '</option>');
                $('#unidad_id').trigger('chosen:updated');
            }
            for (var i = 0; i < data.rutas.length; i++)
            {
                $('#ruta_id').append('<option value="' + data.rutas[i]._id + '">' + data.rutas[i].descripcion  + '</option>');
                $('#ruta_id').trigger('chosen:updated');
            }
        }, 'json');
    }

    function search()
    {
        var form = document.getElementById('form');
        form.action = "{{ url('reportes') }}";
        $('#progress').modal('show');
        $.post(form.action,
            $('#form').serialize() , function (data) {
                $('#report').empty().append(data);
                $('#progress').modal('hide');
        });
    }

    function excelUnaHoja()
    {
        var filtros = document.getElementsByName('filtros[]');
        var form = document.getElementById('form');
        var filter = document.getElementById('filter');
        var array = [];
        for (var i = 0; i < filtros.length; i++)
        {
            array.push(filtros[i].value);
        }
        filter.value = array;
        form.action = '/reportes/una-hoja';
        form.submit();
    }

    function excelCompleto()
    {
        $('#modal').modal('show');
        var generar = document.getElementById('generar');
        generar.onclick = function () {
            var form = document.getElementById('form');
            form.action = '/reportes/general';
            form.submit();
            };
    }

    function excelDiario() {
        var form = document.getElementById('form');
        form.action = '/reportes/diario';
        form.submit();
    }

    function excelPorRutas()
    {
        var form = document.getElementById('form');
        form.action = '/reportes/rutas';
        form.submit();
    } 
    
    function excelPorRutasSinVueltas()
    {
        var form = document.getElementById('form');
        form.action = '/reportes/rutasnovueltas';
        form.submit();
    }
    
    function toFloat(value) {
        return (value == '' || isNaN(value)) ? 0 : parseFloat(value);
    }

    function construirImpresionMulta(id)
    {
        var url = '{{ url("/reportes/multasrutas") }}';
        var w=window.open("", "Imprimir", "width=250,height=400");
        $.get(url,{
            unidad_id:$('#unidad_id').val(),
            ruta_id:$('#ruta_id').val(),
            desde:$('#fecha_inicio').val(),
            hasta:$('#fecha_fin').val()
        }, function(data) {
            console.log(data);
            var tabla  = [];
            tabla.push('<!DOCTYPE html>');
            tabla.push('<html>');
            tabla.push('<head>');
            tabla.push('<style>');
            tabla.push('@media print {input : { visibility:hidden !important; }}');
            tabla.push('@page {size: auto;margin: 1;padding:1;}');
            tabla.push('</style>')
            tabla.push('</head>');
            tabla.push('<body style="display:block;overflow:auto;">');
            tabla.push('<div>');
            tabla.push('<input type="button" value="Imprimir" onclick="window.print();" />');
        
            tabla.push('<table style="width:100%;  border-collapse: collapse;">');
            var multaTotal=0.0;
            for (var i = 0; i < data.length; i++)
            {
                if(i==0){
                    tabla.push('<tr>');
                    tabla.push('<td colspan="4">Desde:' + data[i].inicio + '</b></td>');
                    tabla.push('</tr>');
                    tabla.push('<tr>');
                    tabla.push('<td colspan="4">Hasta:' + data[i].fin + '</b></td>');
                    tabla.push('</tr>');
                }
                if(data[i].multas.length != 0){
                    tabla.push('<tr>');
                        
                    tabla.push('<td colspan="4"><b>' + data[i].ruta + '</b></td>');
                    tabla.push('</tr>');
                }
                var multa=0;
                for (var j = 0; j < data[i].multas.length; j++)
                {
                    tabla.push('<tr>');
                    tabla.push('<td style="border: 1px solid #000000; text-align: left;">' + data[i].multas[j].unidad + '</td>');
                    tabla.push('<td style="border: 1px solid #000000; text-align: left;">' + String(data[i].multas[j].conductor || '').split(' ').slice(0, 2).join(' ') + '</td>');
                    tabla.push('<td style="border: 1px solid #000000; text-align: left;">' + data[i].multas[j].salida + '</td>');
                    tabla.push('<td style="border: 1px solid #000000; text-align: left;">' + toFloat(data[i].multas[j].multa).toFixed(2)  + '</td>');
                    tabla.push('</tr>');
                    multa = multa + data[i].multas[j].multa;
                }

                if(data[i].multas.length != 0){
                    tabla.push('<tr>');
                    tabla.push('<td> <br/></td>');
                    tabla.push('</tr>');

                    tabla.push('<tr style="border: 1px solid #000000; text-align: left;">');
                    tabla.push('<td colspan="2"> <b>TOTAL=$' + toFloat(multa).toFixed(2)  + '</b></td>');
                    tabla.push('</tr>');
                }


                multaTotal=multaTotal+multa;
            }

            tabla.push('<tr>');
            tabla.push('<td> <br/> <br/></td>');
            tabla.push('</tr>');

            tabla.push('<tr>');
            tabla.push('<td colspan="2"> <b>TOTAL General=$' + toFloat(multaTotal).toFixed(2) + '</b></td>');
            tabla.push('</tr>');
            
            tabla.push('</tr>');
            tabla.push('</table>');
            tabla.push('</div>');
            tabla.push('</body>');
            tabla.push('</html>');
            html = tabla.join('');
            w.document.body.innerHTML = html;
        }, 'json');
    }

    function construirImpresion_(id)
    {
        var url = '{{ url("/despachos") }}' + '/' + id;
        var w=window.open("", "Imprimir", "width=250,height=400");
        $.get(url, function(data) {
            var tabla  = [];
            tabla.push('<!DOCTYPE html>');
            tabla.push('<html>');
            tabla.push('<head>');
            tabla.push('<style>');
            tabla.push('@media print {input : { visibility:hidden !important; }}');
            tabla.push('@page {size: auto;margin: 1;padding:1;}');
            tabla.push('</style>')
            tabla.push('</head>');
            tabla.push('<body style="display:block;overflow:auto;">');
            tabla.push('<div>');
            tabla.push('<input type="button" value="Imprimir" onclick="window.print();" />');
            tabla.push('<table style="width:100%;">');
            tabla.push('<tr>');
            tabla.push('<td>' + (data.conductor.nombre_mostrar || data.conductor.nombre) + '</td>');
            tabla.push('<td>' + new Date(data.fecha).format('d/m/Y') + '</td>');
            tabla.push('</tr>');
            tabla.push('<tr>');
           // tabla.push('<td>' + ((data.ruta.tipo_ruta==='H')?data.ruta.rutapadre.descripcion:data.ruta.descripcion) + '</td>');
            tabla.push('<td>' + data.ruta.descripcion + '</td>');
            tabla.push('<td>' + data.unidad.descripcion + '</td>');
            tabla.push('</tr>');
            tabla.push('<tr>');
            var fechaImpresion = new Date(data.created_at);
            tabla.push('<td>' + fechaImpresion.format('H:i') + '</td>');
            tabla.push('<td>' + ((data.unidad.contador_inicial != null)?data.unidad.contador_inicial:'-') + '/' + ((data.primero != null)?data.primero.contador_inicial:'-')  + '</td>');
            tabla.push('</tr>');
            tabla.push('</table>');
            tabla.push('<table style="width:100%; text-align:center;">');
            tabla.push('<th>M</th><th>A-|A+</th><th>H</th><th>Pt.</th>');
            for (var i = 0; i < data.puntos_control.length; i++)
            {
                tabla.push('<tr style="line-height : 0.7;">');
                if (data.anterior != null)
                {
                    if (data.anterior.puntos_control[i] != null && data.anterior.puntos_control[i].marca != null)
                    {
                        var horaAnterior = new Date(data.anterior.puntos_control[i].marca);
                        tabla.push('<td> ' + horaAnterior.format('H:i') + '</td>');
                        var tt=(data.anterior.puntos_control[i].intervalo>0)?"+"+data.anterior.puntos_control[i].intervalo:data.anterior.puntos_control[i].intervalo;
                        tabla.push('<td>' + tt + '</td>');
                    }
                    else
                    {
                        tabla.push('<td>-</td>');
                        tabla.push('<td>-</td>');
                    }
                }
                else
                {
                    tabla.push('<td>-</td>');
                    tabla.push('<td>-</td>');
                }
                var horaPeruano = new Date(data.puntos_control[i].tiempo_esperado.date);
                horaPeruano.setHours(horaPeruano.getHours() + 10);
                tabla.push('<td>' + new Date(horaPeruano).format('H:i') + '</td>');
                tabla.push('<td>' + ((data.ruta.puntos_control[i] != null)?data.ruta.puntos_control[i].secuencia:'-') + '</td>');
                tabla.push('</tr>');
            }
            tabla.push('</table><br/>');
            tabla.push('<table style="width:100%; text-align:center;">');
            tabla.push('<tr>');
            if (data.anterior != null)
            {
                tabla.push('<td>' + data.anterior.contador_inicial + '/' + data.anterior.contador_final + '</td>');
            }
            else
                tabla.push('<td>-/-</td>');
            tabla.push('<td>' + data.contador_inicial + '</td>');
            tabla.push('</tr>');
            tabla.push('</table>');
            tabla.push('<b>Descuento: $ ' + ((data.anterior == null)?'-':toFloat(data.anterior.multa).toFixed(2)) + '</b><br/>');
            tabla.push('<b>Corte de tubo: ' + ((data.anterior == null)?'-':data.anterior.corte_tubo) + '</b><br/>');
            tabla.push('</div>');
            tabla.push('</body>');
            tabla.push('</html>');
            html = tabla.join('');
            w.document.body.innerHTML = html;
        }, 'json');
    }
    
    $(function () {
        $('#cooperativa_id').chosen({
            width : '100%'
        }).change(function () {
            cargaDatosCooperativa($(this).val());
        });
    
        $('#fecha_inicio').datetimepicker();
        $('#fecha_fin').datetimepicker(
        );
        $('#hoy').click(function () {
                const date = new Date();
                const year = date.getFullYear();
                const month = String(date.getMonth() + 1).padStart(2, '0');
                const day = String(date.getDate()).padStart(2, '0');
                const hours =  "00";//String(date.getHours()).padStart(2, '0');
                const minutes = "00";//String(date.getMinutes()).padStart(2, '0');

                const hours2 =  "23";//String(date.getHours()).padStart(2, '0');
                const minutes2 = "59";//String(date.getMinutes()).padStart(2, '0');

                const formattedDate = `${year}/${month}/${day} ${hours}:${minutes}`;
                const formattedDate2 = `${year}/${month}/${day} ${hours2}:${minutes2}`;
                $('#fecha_inicio').val(formattedDate);
                $('#fecha_fin').val(formattedDate2);
                $('#fecha_inicio').prop('readonly', true);
                $('#fecha_fin').prop('readonly', true);
            });
            $('#ayer').click(function () {
                const date = new Date();
                date.setDate(date.getDate() - 1);
                const year = date.getFullYear();
                const month = String(date.getMonth() + 1).padStart(2, '0');
                const day = String(date.getDate()).padStart(2, '0');
                const hours = "00";//String(date.getHours()).padStart(2, '0');
                const minutes = "00";//String(date.getMinutes()).padStart(2, '0');

                const hours2 =  "23";//String(date.getHours()).padStart(2, '0');
                const minutes2 = "59";//String(date.getMinutes()).padStart(2, '0');

                const formattedDate = `${year}/${month}/${day} ${hours}:${minutes}`;
                const formattedDate2 = `${year}/${month}/${day} ${hours2}:${minutes2}`;
                $('#fecha_inicio').val(formattedDate);
                $('#fecha_fin').val(formattedDate2);
                $('#fecha_inicio').prop('readonly', true);
                $('#fecha_fin').prop('readonly', true);
            });
            $('#personalizado').click(function () {
                $('#fecha_inicio').prop('readonly', false);
                $('#fecha_fin').prop('readonly', false);
            });
            $('#hoy').trigger('click');
            $('#seleccionar_unidades').click(function () {
                 let allSelected = $(this).is(':checked');
                if (allSelected) {
                    // Seleccionar todos
                    let values = [];
                    $('#unidad_id option').each(function () {
                        values.push($(this).val());
                    });
                    $('#unidad_id').val(values).trigger('change');
                } else {
                    // Deseleccionar todos
                    $('#unidad_id').val(null).trigger('change');
                }
               
                if (checked)
                    $('#div_unidades').hide();
                else
                    $('#div_unidades').show();
            });
            $('#seleccionar_rutas').click(function () {
                let allSelected = $(this).is(':checked');

                if (allSelected) {
                    // Seleccionar todos
                    let values = [];
                    $('#ruta_id option').each(function () {
                        values.push($(this).val());
                    });
                    $('#ruta_id').val(values).trigger('change');
                } else {
                    // Deseleccionar todos
                    $('#ruta_id').val(null).trigger('change');
                }
            });
    });
    
    @if (isset($rutas) && isset($unidades) && isset($cooperativa_id) && isset($desde) && isset($hasta))
        $('#cooperativa_id').val('{{ $cooperativa_id }}');
        $('#cooperativa_id').trigger('chosen:updated');
        cargaDatosCooperativa($('#cooperativa_id').val());
        var rutas = [];
        var unidades = [];
        document.getElementById('fecha_inicio').value = '{{ $desde }}';
        document.getElementById('fecha_fin').value = '{{ $hasta }}';
        @foreach ($rutas as $ruta)
            rutas.push('{{ $ruta }}');
        @endforeach
        @foreach ($unidades as $unidad)
            unidades.push('{{ $unidad }}');
        @endforeach
        $('#ruta_id').val(rutas).trigger('chosen:updated');
        $('#unidad_id').val(unidades).trigger('chosen:updated');
        if ({{ $unidades->count() }} == unidades.length){
            $('#seleccionar_unidades').prop('checked', true);
            $('#div_unidades').hide();
        }
    @else 
        cargaDatosCooperativa($('#cooperativa_id').val());
    @endif
</script>

<script src="https://maps.googleapis.com/maps/api/js?key=&libraries=places,geometry"
    async defer></script>
@endsection
