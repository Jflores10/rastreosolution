{{-- Filtros de cooperativa, grupo, unidades y conductor (Control de Producción y Días Trabajados). --}}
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
