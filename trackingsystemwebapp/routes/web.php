<?php



Auth::routes();

// Íconos de tipos de unidad (listado y mapa). Se define antes del resource para que no lo capture "show".
Route::get('tipos-de-unidades/icono/{nombre}', 'TipoUnidadController@icono')
    ->where('nombre', '[A-Za-z0-9]+');

// Imagen de los puntos de control imaginarios (mapa de homev2).
Route::get('puntos-de-control/imagen/{nombre}', 'PuntoControlController@imagen')
    ->where('nombre', '[A-Za-z0-9]+');


Route::group(['middleware' => ['auth', 'usuario']], function () {
    Route::get('sesiones', 'SesionController@index');
    // El home anterior (home.blade.php) ya no se usa: el dominio, /home y /homeUniCoop llevan a homev2.
    Route::get('/', 'HomeController@irHomeV2');
    Route::post('/home', 'HomeController@search');
    Route::post('/homev2', 'HomeController@search');

    Route::get('/home', 'HomeController@irHomeV2');

    Route::get('/homev2', 'HomeController@index2');
    Route::get('/estadisticas-contador-diario', 'HomeController@estadisticasContadorDiario');

    Route::get('/puntos', 'HomeController@cargarPuntosControl');
    Route::get('/puntos-atm', 'HomeController@cargarPuntosControlATM');
    Route::get('/homeUniCoop', 'HomeController@irHomeUniCoop2');
    Route::get('/homeUniCoop2', 'HomeController@getVistaNueva2');

    
    Route::get('/dashboard', 'DashboardController@index');
    Route::group(['prefix' => 'dashboard'], function () {
        Route::match(['get', 'post'], '/general/{id}', 'DashboardController@recargarPorCooperativa');
        Route::match(['get', 'post'], '/de', 'DashboardController@recargarDespachosEstados');
        Route::match(['get', 'post'], '/ed', 'DashboardController@recargarExportacionDespachos');
        Route::match(['get', 'post'], '/ct', 'DashboardController@recargarCortesTubo');
        Route::match(['get', 'post'], '/vg', 'DashboardController@recargarVelocidadGeneral');
        Route::match(['get', 'post'], '/vu', 'DashboardController@recargarVelocidadUnidad');
    });

    Route::get('/ubicacion', 'HomeController@ubicacion');

    Route::get('/getRecorrido/{id}', 'UnidadController@getRecorrido');


    Route::group(['prefix' => 'tipos-de-unidades'], function () {
        Route::match(['get', 'post'], '/search', 'TipoUnidadController@search');
    });
    Route::resource('tipos-de-unidades', 'TipoUnidadController');


    Route::group(['prefix' => 'cooperativas'], function () {
        Route::match(['get', 'post'], '/search', 'CooperativaController@search');
        Route::post('/getCooperativas', 'CooperativaController@getCooperativas');
    });
    Route::resource('cooperativas', 'CooperativaController');


    Route::group(['prefix' => 'conductores'], function () {
        Route::match(['get', 'post'], '/search', 'ConductorController@search');
    });
    Route::resource('conductores', 'ConductorController');


    Route::group(['prefix' => 'usuarios'], function () {
        Route::match(['get', 'post'], '/search', 'UsuarioController@search');
        Route::post('/eliminar/{id}', 'UsuarioController@eliminar');
    });
    Route::resource('usuarios', 'UsuarioController');


    Route::group(['prefix' => 'puntos-de-control'], function () {
        Route::match(['get', 'post'], '/search', 'PuntoControlController@search');
        Route::post('/search-json', 'PuntoControlController@searchJSON');
    });
    Route::resource('puntos-de-control', 'PuntoControlController');
    Route::post('puntos-de-control-bloques', 'PuntoControlController@store_bloque');
    Route::put('puntos-de-control-bloques/{id}', 'PuntoControlController@update_bloque');
    Route::post('puntos-de-control/sync', 'PuntoControlController@actualizarBloques');
    Route::get('puntos-de-control/list-imaginarios/{id}', 'PuntoControlController@getPuntosImaginarios');


    Route::group(['prefix' => 'puntos-de-control-atm'], function () {
        Route::match(['get', 'post'], '/search', 'PuntoControlATMController@search');
    });
    Route::resource('puntos-de-control-atm', 'PuntoControlATMController');


    Route::group(['prefix' => 'unidades'], function () {
        Route::match(['get', 'post'], '/search', 'UnidadController@search');
        Route::get('/', 'UnidadController@index');
        Route::get('{cooperativa}/lista', 'UnidadController@cargarPorCooperativa')->name('unidades.lista');
        Route::get('{id}/respaldo', 'UnidadController@respaldo');
        Route::get('{id}/tramas', 'UnidadController@tramas');
        Route::get('{id}/tramas/excel', 'UnidadController@tramasExcel');
        Route::post('{id}/respaldo/vincular', 'UnidadController@vincular');
        Route::post('{id}/respaldo/desvincular', 'UnidadController@desvincular');
    });
    Route::resource('unidades', 'UnidadController');

    // Grupos de unidades por cooperativa (cooperativas con "maneja_grupos")
    Route::get('grupos/unidades/{cooperativa}', 'GrupoController@unidades');
    Route::resource('grupos', 'GrupoController', ['except' => ['create', 'edit']]);

    Route::group(['prefix' => 'historico'], function () {
        Route::get('/', 'HistoricoController@index');
    });
    Route::resource('historicos', 'HistoricoController');

    Route::group(['prefix' => 'despachos'], function () {
        Route::get('/{cooperativa}/unidades', 'DespachoController@getUnidades');
        Route::get('/{unidad_id}/{cooperativa_id}/ultimo_despacho', 'DespachoController@getUltimoDespacho');
        Route::get('/{cooperativa}/conductores', 'DespachoController@getConductores');
        Route::get('/{cooperativa}/rutas', 'DespachoController@getRutas');
        Route::get('/{id}/finish', 'DespachoController@end');
        Route::post('/{id}/cancel', 'DespachoController@cancel');
        Route::post('/{id}/revertirCancelacion', 'DespachoController@revertirCancelacion');
        Route::post('/{id}/pdf-whatsapp', 'DespachoController@guardarPdfWhatsapp');
        Route::post('/{id}/whatsapp', 'DespachoController@enviarTicketWhatsapp');
        Route::get('/error/{id}', 'DespachoController@errorATM');
        Route::post('/reenviarATM/{id}', 'DespachoController@reenviarATM');
        Route::get('/frecuencias', 'DespachoController@frecuencias');
        Route::get('/cancelados', 'DespachoController@canceladas');
        Route::get('/search', 'DespachoController@find');
        Route::get('/reporte-pdf', 'DespachoController@reportePdf');
        Route::post('/cortetubo', 'DespachoController@cortetubo');
        Route::post('/{id}/despachomasivo', 'DespachoController@despachomasivo');
        Route::post('/despachosfinalizar', 'ReporteController@finalizarTodo');
        Route::post('/despachosfinalizar/despacho', 'DespachoController@finalizarTodo');
        Route::post('/despachosfinalizar/v2', 'DespachoController@finalizarTodov2');

        Route::post('/eliminar', 'DespachoController@eliminarTodo');
        Route::post('/cancelarTodo', 'DespachoController@cancelarTodo');
        Route::get('/info/{id}', 'DespachoController@infoPrint');
        Route::get('/ticketalbosao/{id}', 'DespachoController@showAlbosau');
        Route::get('/{id}/finishv2', 'DespachoController@end_v2');


    });
    Route::resource('/despachos', 'DespachoController');

    Route::get('reproductor/{despachoId}', 'DespachoController@reproductor')->name('despachos.reproductor');

    Route::post('/reportes', 'ReporteController@search');
    Route::get('/reportes/cargar/{id}', 'ReporteController@cargar');
    Route::get('/reportes', 'ReporteController@index');
    Route::post('/reportes/una-hoja', 'ReporteController@reporteGeneral');
    Route::post('/reportes/general', 'ReporteController@generarReporte');
    Route::post('/reportes/rutas', 'ReporteController@reportePorRutas');
    Route::post('/reportes/rutasnovueltas', 'ReporteController@reportePorRutasNoVueltas');
    Route::get('/reportes/multasrutas', 'ReporteController@reportePorRutasCobros');
    Route::get('/reportes/multasticket', 'ReporteController@searchTicketMulta');
    Route::post('/reportes/diario', 'ReporteController@generarReporteDiario');
    Route::post('/reportes/multas', 'ReporteController@generarReportePorUnidad');
    Route::post('/reportes/multasunidades', 'ReporteController@generarReportePorUnidad_DosUnidades');


    Route::group(['prefix' => 'rutas'], function () {
        Route::match(['get', 'post'], '/search', 'RutaController@search');
        Route::get('/', 'RutaController@index');
        Route::get('/{cooperativa}/listar', 'RutaController@listar');
    });
    Route::resource('rutas', 'RutaController');

    Route::group(['prefix' => 'rutas-atm'], function () {
        Route::match(['get', 'post'], '/search', 'RutaATMController@search');
        Route::get('/', 'RutaATMController@index');
    });

    Route::resource('rutas-atm', 'RutaATMController');

    Route::post('/consulta', 'RutaController@consulta');
    Route::get('/rutasclone/{id}', 'RutaController@clonar');

    Route::get('/perfil-usuario', 'PerfilUsuarioController@index');
    Route::resource('perfil-usuario', 'PerfilUsuarioController');

    Route::get('tramas', 'HomeController@tramas');
    Route::get('consola', 'HomeController@consola');
    Route::get('en-linea/{ruta}', 'HomeController@en_linea');
    Route::get('en-linea', 'HomeController@showEnLinea');
    Route::get('despachos-en-linea', 'DespachoEnLineaController@index');
    Route::get('despachos-en-linea/{ruta}/datos', 'DespachoEnLineaController@datos');
    Route::get('pasajeros-en-linea', 'PasajerosEnLineaController@index');
    Route::get('pasajeros-en-linea/datos', 'PasajerosEnLineaController@datos');
    Route::get('caja-comun', 'CajaComunController@index');
    Route::get('caja-comun/filtros/{cooperativa}', 'CajaComunController@filtros');
    Route::get('control-produccion', 'ControlProduccionController@index');
    Route::get('dias-trabajados', 'DiasTrabajadosController@index');

    Route::group(['prefix' => 'puntos-virtuales'], function () {
        Route::get('search', 'PuntoVirtualController@search')->name('puntos-virtuales.search');
    });
    Route::resource('puntos-virtuales', 'PuntoVirtualController', ['except' => ['show']]);
    Route::group(['prefix' => 'logs'], function () {
        Route::get('/', 'LogController@index')->name('logs.index');
        Route::get('/search', 'LogController@search')->name('logs.search');
    });

    Route::get('/configuracion-notificaciones', 'ConfiguracionNotificacionesController@index')->name('configuracion-notificaciones.index');
    Route::post('/configuracion-notificaciones', 'ConfiguracionNotificacionesController@store')->name('configuracion-notificaciones.store');
    Route::get('/configuraciones/aplicacion', 'ConfiguracionAppController@index')->name('configuracion-aplicacion.index');
    Route::post('/configuraciones/aplicacion', 'ConfiguracionAppController@update')->name('configuracion-aplicacion.update');
    Route::get('/notificaciones/devices-tokens', 'DeviceTokenController@index')->name('devices-tokens.index');
    Route::get('notification-types/get/{id}', 'NotificationTypeController@getJson');
    Route::post('notification-types/update', 'NotificationTypeController@updatePost');
    Route::post('notification-types/delete/{id}', 'NotificationTypeController@destroyPost');
    Route::resource('notification-types', 'NotificationTypeController', array('except' => array('create', 'edit', 'show')));
    Route::get('fotos', 'PhotoUnidadController@index')->name('fotos.index');
    Route::post('fotos/{id}/marcar', 'PhotoUnidadController@marcar')->name('fotos.marcar');
    Route::get('fotos/{id}/imagen', 'PhotoUnidadController@showImage')->name('fotos.imagen');

    Route::group(['prefix' => 'reportes-unidades'], function () {
        Route::get('puertas', 'ReportePuertasController@index')->name('puertas.index');
        Route::get('velocidad', 'ReporteVelocidadController@index')->name('velocidad.index');
        Route::get('cortetubo', 'ReporteCorteTubo@index')->name('cortetubo.index');
    });

    Route::match(['get', 'post'], '/importar', 'DespachoController@importar')->name('importar');

    Route::get('/liquidacion', 'LiquidacionController@index');

    Route::get('/bitacora', 'BitacoraController@index');
    Route::get('/bitacora/finalizados', 'BitacoraController@finalizados');
    Route::get('/bitacora/search', 'BitacoraController@find');
    Route::post('/bitacora/unidades', 'BitacoraController@getBitacorasUnidades');
    Route::get('/bitacora/{cooperativa}/unidades', 'BitacoraController@getUnidades');
    Route::resource('/bitacora', 'BitacoraController');
    Route::delete('{id}/sorteo', 'SorteoApiController@eliminarSorteo');
    Route::match(['get', 'post'], 'sorteos', 'SorteoApiController@index');
    Route::get('sorteo', 'SorteoApiController@cargarSorteo');
    Route::get('sorteos/imprimir', 'SorteoApiController@imprimir');

    Route::post('/unidad/conteo', 'UnidadController@resetConteo');

    Route::match(['get', 'post'], 'historico-atm', 'HistoricoController@historicoAtm');
    Route::post('historico/unidades-meta', 'HistoricoController@getUnidadesMeta');
    Route::post('historico/unidades-contadores', 'HistoricoController@getUnidadesContadores');
    Route::post('historico/exportar', 'HistoricoController@exportarHistorico');
    Route::post('historico/unidades-estadisticas', 'HistoricoController@getUnidadesCooperativaEstadisticas');
    Route::post('historico/estadisticas-contador-diario', 'HistoricoController@getEstadisticasContadorDiario');
   
    Route::match(['get', 'post'], 'comandos', 'ComandosController@index');
    Route::get('/comandos/unidades/{id}', 'ComandosController@unidades_by_cooperativa');
    Route::post('/comandos', 'ComandosController@store');
    Route::post('/comandos/update', 'ComandosController@update');

    Route::get('/comandos/get/{id}', 'ComandosController@show');
    Route::post('/comandos/delete/{id}', 'ComandosController@destroy');

    Route::get('/comandos/enviar/{id}', 'ComandosController@enviar_comando');
    Route::get('/es-puntoscontrol', 'RecorridoController@index');
    Route::post('/es-puntoscontrol/listar', 'RecorridoController@listar');

    Route::get('/radares', 'HomeController@osm');
    Route::get('/poi', 'HomeController@poi');

    Route::post('/get_address', 'HomeController@getAddress');
    Route::post('/unidades/direccion-tiempo-real', 'HomeController@direccionTiempoReal');













});

Route::get('/usuarioSuspendido', 'UsuarioController@usuarioSuspendido');

Route::get('logout', '\App\Http\Controllers\Auth\LoginController@logout');

Route::get('/reproductor', function () {
    return view('panel.reproductor');
});

// Usa LocationIQ (cuota de pago): solo usuarios con sesión. Lo llaman home/homev2 y los reportes.
Route::get('/geocoding/reverse', 'HomeController@reverseProxy')->name('geocoding.reverse')->middleware('auth');
Route::post('/api/internal/push-by-unidad', 'InternalPushController@pushByUnidad');
Route::post('/api/internal/finish-despacho', 'InternalDespachoController@finish');
Route::post('/api/internal/registrar-direccion', 'InternalPushController@registrarDireccion');
    