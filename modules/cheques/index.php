<?php
include $_SERVER['DOCUMENT_ROOT'].'/contable/includes/header.php';
include $_SERVER['DOCUMENT_ROOT'].'/contable/includes/sidebar.php';
?>

<style>
/* Anchos fijos: al ordenar o cambiar de página las columnas no se mueven (los % están en 'columns').
   El '>' es a propósito: Responsive mide con una copia de la tabla que no debe quedar fija */
.dataTables_wrapper > #tablaCheques { table-layout: fixed; }
#tablaCheques { font-size: 0.9rem; }
#tablaCheques thead th, #tablaCheques td { white-space: nowrap; }
/* Textos largos: una sola línea cortada con "…" (completo al pasar el mouse), para que todas
   las filas tengan la misma altura. El max-width es para que Responsive no los mida enteros */
#tablaCheques td.resumen { max-width: 110px; overflow: hidden; text-overflow: ellipsis; }
#tablaCheques .acciones-cheque { gap: 2px; }
#tablaCheques .acciones-cheque .btn { padding: 0.15rem 0.35rem; font-size: 0.8rem; }

/* Filtro con buscador: lo elegido en una línea cortada con "…" */
#filtrosCheques .ts-wrapper.single .ts-control { flex-wrap: nowrap; overflow: hidden; }
#filtrosCheques .ts-wrapper.single .ts-control > .item {
    display: block; min-width: 0; max-width: 100%;
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}
#filtrosCheques .ts-dropdown .option { white-space: normal; }
</style>

<div class="content">
    
<!-- CABECERA DEL MÓDULO UNIFICADA -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="fw-bold text-dark mb-0">
        <i class="bi bi-bank text-secondary me-2"></i>Gestión de Cheques
    </h5>
    <button class="btn btn-dark d-flex align-items-center" onclick="abrirModal()">
        <i class="bi bi-plus-circle me-2"></i>Nuevo Cheque
    </button>
</div>

    <!-- FILTROS -->
    <div class="card p-3 shadow-sm mb-3 border-0" id="filtrosCheques">
        <div class="row g-2">
            <div class="col-6 col-md-2">
                <label class="small fw-bold text-muted" for="f_desde">Pago/Vto. desde</label>
                <input type="date" id="f_desde" class="form-control form-control-sm">
            </div>
            <div class="col-6 col-md-2">
                <label class="small fw-bold text-muted" for="f_hasta">Pago/Vto. hasta</label>
                <input type="date" id="f_hasta" class="form-control form-control-sm">
            </div>
            <div class="col-md-3">
                <label class="small fw-bold text-muted" for="f_caja">Caja</label>
                <select id="f_caja" class="form-select form-select-sm"></select>
            </div>
            <div class="col-md-2">
                <label class="small fw-bold text-muted" for="f_tipo">Tipo</label>
                <select id="f_tipo" class="form-select form-select-sm">
                    <option value="">-- Todos --</option>
                    <option value="TERCERO">Físico - Tercero</option>
                    <option value="PROPIO">Físico - Propio</option>
                    <option value="ECHEQ_TERCERO">Echeq - Tercero</option>
                    <option value="ECHEQ_PROPIO">Echeq - Propio</option>
                </select>
            </div>
            <div class="col-md-3 d-flex justify-content-end align-items-end">
                <button type="button" class="btn btn-sm btn-dark me-2 px-3" onclick="aplicarFiltros()">Filtrar</button>
                <button type="button" class="btn btn-sm btn-outline-secondary px-3" onclick="limpiarFiltros()" title="Limpiar Filtros">Limpiar</button>
            </div>
        </div>
    </div>

    <!-- Pestañas de Navegación de Estados -->
    <ul class="nav nav-tabs mb-3" id="tabCheques" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active fw-semibold text-dark" id="recibidos-tab" data-bs-toggle="tab" data-bs-target="#recibidos" type="button" role="tab" onclick="filtrarPestaña('RECIBIDOS')">
                <i class="bi bi-download me-1 text-secondary"></i> Recibidos <span class="badge bg-secondary ms-1" id="cant-recibidos">0</span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link fw-semibold text-dark" id="emitidos-tab" data-bs-toggle="tab" data-bs-target="#emitidos" type="button" role="tab" onclick="filtrarPestaña('EMITIDOS')">
                <i class="bi bi-upload me-1 text-secondary"></i> Emitidos <span class="badge bg-secondary ms-1" id="cant-emitidos">0</span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link fw-semibold text-dark" id="cedidos-tab" data-bs-toggle="tab" data-bs-target="#cedidos" type="button" role="tab" onclick="filtrarPestaña('ENDOSADO')">
                <i class="bi bi-arrow-left-right me-1 text-secondary"></i> Cedidos/Endosados <span class="badge bg-secondary ms-1" id="cant-cedidos">0</span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link fw-semibold text-dark" id="finalizados-tab" data-bs-toggle="tab" data-bs-target="#finalizados" type="button" role="tab" onclick="filtrarPestaña('FINALIZADOS')">
                <i class="bi bi-check-circle me-1 text-secondary"></i> Cobrados / Pagados <span class="badge bg-secondary ms-1" id="cant-finalizados">0</span>
            </button>
        </li>
    </ul>

    <div class="card p-3 shadow-sm">
        <div class="table-responsive">
            <table id="tablaCheques" class="table table-bordered table-striped w-100">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Emisión</th>
                        <th>Pago/Vto.</th>
                        <th>N° Cheque</th>
                        <th>Importe</th>
                        <th>Tipo</th>
                        <th>Estado</th>
                        <th>Beneficiario</th>
                        <th>Caja</th>
                        <th>Observaciones</th>
                        <th>Dias</th>
                        <th>Usuario</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tfoot class="table-light fw-bold">
                    <tr>
                        <th colspan="4" class="text-end">Total General:</th>
                        <th id="totalImporte" class="text-end text-dark">$ 0,00</th>
                        <th colspan="8"></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<!-- MODAL DE CARGA / EDICIÓN -->
<div class="modal fade" id="modalCheque" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="tituloModal">Registrar Cheque</h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="formCheque" enctype="multipart/form-data">
                    <input type="hidden" name="id" id="id">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Tipo de Cheque</label>
                            <select name="tipo" id="tipo" class="form-select" required onchange="adaptarFormularioPorEstado()">
                                <option value="TERCERO">Físico - Tercero</option>
                                <option value="PROPIO">Físico - Propio</option>
                                <option value="ECHEQ_TERCERO">Echeq - Tercero</option>
                                <option value="ECHEQ_PROPIO">Echeq - Propio</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Estado Actual</label>
                            <select name="estado" id="estado" class="form-select" required onchange="adaptarFormularioPorEstado()">
                                <option value="RECIBIDO">📥 RECIBIDO (En cartera)</option>
                                <option value="EMITIDO">📤 EMITIDO (Pendiente de cobro)</option>
                                <option value="ENDOSADO">🔄 ENDOSADO / CEDIDO</option>
                                <option value="COBRADO">🟢 COBRADO</option>
                                <option value="PAGADO">🔴 PAGADO</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Nro. de Cheque</label>
                            <input type="text" name="nro_cheque" id="nro_cheque" class="form-control" placeholder="Ej: 0048259" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Fecha Emisión</label>
                            <input type="date" name="fecha_emision" id="fecha_emision" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Fecha de Pago (Vto.)</label>
                            <input type="date" name="fecha_pago" id="fecha_pago" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Importe ($)</label>
                            <input type="number" step="0.01" name="importe" id="importe" class="form-control fw-bold" value="0.00" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-bold" id="labelBeneficiario">Beneficiario</label>
                            <div class="alta-rapida-wrap">
                                <select name="beneficiario" id="beneficiario" class="form-select" required></select>
                                <button type="button" class="btn btn-outline-secondary" id="btnNuevoProveedor" data-alta-rapida="proveedor" data-valor="nombre" title="Nuevo proveedor"><i class="bi bi-plus-lg"></i></button>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">Caja afectada</label>
                            <select name="caja_id" id="caja_id" class="form-select"></select>
                            <div class="form-text"><i class="bi bi-info-circle me-1"></i>Solo informativo: no aplica ningún descuento sobre la caja.</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Observaciones</label>
                            <textarea name="observaciones" id="observaciones" class="form-control" rows="2" placeholder="Notas internas..."></textarea>
                        </div>
                        
                        <div class="col-12 mt-3">
                            <label class="form-label fw-bold">Foto / Comprobante del Cheque</label>
                            <input type="file" id="archivo" name="archivo" class="form-control" accept="image/*,application/pdf">
                            <div id="archivo_actual" class="mt-2"></div>
                        </div>
                    </div>
                    <div class="mt-4 d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-dark" id="btnGuardar">Guardar Cheque</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include $_SERVER['DOCUMENT_ROOT'].'/contable/includes/footer.php'; ?>
<?php require_once $_SERVER['DOCUMENT_ROOT'].'/contable/includes/empresa.php'; ?>

<script>
// Beneficiario de los cheques recibidos: la razón social de Configuración → Empresa
const BENEFICIARIO_EMPRESA = <?= json_encode(empresaDatos()['razon_social']) ?>;

let tabla;
let modalCheque;
let pestañaActual = 'RECIBIDOS';
let listaProveedores = [];
let buscadorCaja = null; // buscador del filtro Caja

// Celda resumida: el corte con "…" lo hace el CSS (.resumen) y el title muestra el texto completo
function textoResumido(d, type) {
    if (type !== 'display') return d || '';
    if (!d) return '-';
    let texto = $('<div>').text(d).html().replace(/"/g, '&quot;');
    return `<span title="${texto}">${texto}</span>`;
}

document.addEventListener("DOMContentLoaded", function() {
    modalCheque = new bootstrap.Modal(document.getElementById('modalCheque'));

    obtenerProveedores();
    cargarCajas();

    tabla = $('#tablaCheques').DataTable({
        dom: '<"d-flex justify-content-between align-items-center mb-2"Bf>rtip',
        buttons: [
            {
                extend: 'excelHtml5',
                text: ' Excel',
                className: 'btn btn-success btn-sm',
                exportOptions: {
                    columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11]
                }
            },
            {
                extend: 'print',
                text: ' Imprimir',
                className: 'btn btn-secondary btn-sm',
                exportOptions: {
                    columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11]
                }
            },
            { 
                 extend: 'colvis', 
                 text: 'Columnas', 
                 className: 'btn btn-sm btn-secondary' 
            },
        ],
        ajax: {
            url: '/contable/ajax/cheques.php?accion=listar',
            type: 'GET',
            data: function(d) {
                d.pestana = pestañaActual;
                d.f_desde = $('#f_desde').val();
                d.f_hasta = $('#f_hasta').val();
                d.f_caja = $('#f_caja').val();
                d.f_tipo = $('#f_tipo').val();
            },
            dataSrc: function(json) {
                if (json.contadores) {
                    $('#cant-recibidos').text(json.contadores.recibidos || 0);
                    $('#cant-emitidos').text(json.contadores.emitidos || 0);
                    $('#cant-cedidos').text(json.contadores.cedidos || 0);
                    $('#cant-finalizados').text(json.contadores.finalizados || 0);
                }
                return json.data;
            }
        },
        // Al abrir: por días (vencidos y más próximos primero); a igual cantidad, el más nuevo arriba
        order: [[10, 'asc'], [0, 'desc']],
        autoWidth: false,
        responsive: true,
        // responsivePriority: si no entra todo, se oculta primero el número más alto (sin número = 10000)
        columns: [
            { data: 'id', width: '5.5%', className: 'text-center' },
            { 
                data: 'fecha_emision',
                responsivePriority: 10001,
                width: '9%',
                render: function(d, type){
                    if (type === 'sort' || type === 'type') return d || ''; // ordena por la fecha real (AAAA-MM-DD)
                    if(!d) return '-';
                    let p = d.split('-');
                    return p.length === 3 ? `${p[2]}-${p[1]}-${p[0]}` : d;
                }
            },
            { 
                data: 'fecha_pago',
                width: '9%',
                render: function(d, type){
                    if (type === 'sort' || type === 'type') return d || ''; // ordena por la fecha real (AAAA-MM-DD)
                    if(!d) return '-';
                    let p = d.split('-');
                    return p.length === 3 ? `${p[2]}-${p[1]}-${p[0]}` : d;
                }
            },
            { data: 'nro_cheque', width: '9%' },
            { 
                data: 'importe',
                width: '13%',
                className: 'text-end fw-semibold',
                render: function(d, type) {
                    if (type === 'sort' || type === 'type') return Number(d) || 0; // ordena por el monto
                    return '$ ' + Number(d).toLocaleString('es-AR', { minimumFractionDigits: 2 });
                }
            },
            { 
                data: 'tipo',
                width: '10%',
                render: function(d) {
                    switch(d) {
                        case 'TERCERO': return 'Físico - Tercero';
                        case 'PROPIO': return 'Físico - Propio';
                        case 'ECHEQ_TERCERO': return 'Echeq - Tercero';
                        case 'ECHEQ_PROPIO': return 'Echeq - Propio';
                        default: return d;
                    }
                }
            },
            {
                // Solo visible en Cobrados / Pagados: en las demás la pestaña ya indica el estado
                data: 'estado',
                name: 'estado',
                responsivePriority: 4,
                visible: false,
                width: '9%',
                render: function(d) {
                    let texto = d ? d.toUpperCase() : 'RECIBIDO';
                    let colorLed = 'bg-warning';
                    if(texto === 'COBRADO' || texto === 'PAGADO') colorLed = 'bg-success';
                    else if(texto === 'EMITIDO') colorLed = 'bg-info';
                    else if(texto === 'ENDOSADO' || texto === 'CEDIDO') colorLed = 'bg-primary';
                    
                    return `
                        <div class="d-inline-flex align-items-center text-secondary fw-semibold" style="font-size: 0.9rem;">
                            <span class="rounded-circle ${colorLed}" style="width: 8px; height: 8px; display: inline-block; margin-right: 8px;"></span>
                            ${texto}
                        </div>
                    `;
                }
            },
            { data: 'beneficiario', width: '12%', className: 'resumen', responsivePriority: 3, render: textoResumido },
            {
                data: 'caja_nombre',
                responsivePriority: 2, // si no entra todo, Días y Caja son lo último en ocultarse
                width: '10%',
                className: 'resumen',
                render: textoResumido
            },
            { data: 'observaciones', width: '12%', className: 'resumen', responsivePriority: 10003, render: textoResumido },
            {
                data: 'fecha_pago', // Columna días restantes
                width: '6%',
                responsivePriority: 1,
                className: 'text-center fw-bold',
                render: function(d, type, row) {
                    // Para ordenar se devuelve el número de días; los que muestran "-" van después de todos
                    let ordena = (type === 'sort' || type === 'type');
                    if (!d) return ordena ? 999999 : '-';
                    if (row.estado === 'COBRADO' || row.estado === 'PAGADO') return ordena ? 999999 : '<span class="text-muted">-</span>';

                    let fechaPago = new Date(d + 'T00:00:00');
                    let hoy = new Date();
                    hoy.setHours(0,0,0,0);

                    let diferenciaTiempo = fechaPago.getTime() - hoy.getTime();
                    let diasDiferencia = Math.ceil(diferenciaTiempo / (1000 * 60 * 60 * 24));
                    if (ordena) return diasDiferencia;

                    if (diasDiferencia < 0) return `<span class="badge bg-warning text-dark px-2 py-1">- ${Math.abs(diasDiferencia)}</span>`;
                    if (diasDiferencia <= 7) return `<span class="badge bg-danger text-white px-2 py-1">${diasDiferencia}</span>`;
                    return `<span class="text-dark">${diasDiferencia}</span>`;
                }
            },
            {
                     data: 'usuario_nombre',
                     responsivePriority: 10002,
                     width: '8%',
                     visible: true, // ◄ AHORA SÍ QUEDA OCULTA DE LA PANTALLA
                    render: function(d) {
                return d ? `<span class="badge bg-light text-dark border fw-normal"><i class="bi bi-person"></i> ${d}</span>` : '<span class="text-muted">Sistema</span>';
                  }
            },
            {
                data: null,
                orderable: false,
                width: '14%',
                responsivePriority: 5,
                render: function(d) {
                    let btnArchivo = d.archivo ? `<a href="/contable/uploads/cheques/${d.archivo}" target="_blank" class="btn btn-sm btn-outline-dark" title="Ver Adjunto Cheque"><i class="bi bi-file-earmark-pdf"></i></a>` : '';
                    return `
                        <div class="d-inline-flex acciones-cheque">
                            ${btnArchivo}
                            <button class="btn btn-sm btn-outline-secondary" title="Ver Cheque" onclick='verCheque(${JSON.stringify(d)})'>
                                <i class="bi bi-eye"></i>
                            </button>
                            <button class="btn btn-sm btn-outline-primary" title="Editar Cheque" onclick='editarCheque(${JSON.stringify(d)})'>
                                <i class="bi bi-pencil"></i>
                            </button>
                            <button class="btn btn-sm btn-outline-danger" title="Eliminar Cheque" onclick="eliminarCheque(${d.id})">
                                <i class="bi bi-trash3"></i>
                            </button>
                        </div>
                    `;
                }
            }
        ],
        footerCallback: function(row, data, start, end, display) {
            let api = this.api();
            let intVal = function(i) {
                return typeof i === 'string' ? i.replace(/[\$,]/g, '') * 1 : typeof i === 'number' ? i : 0;
            };

            // Suma todos los cheques de la pestaña que cumplen los filtros y el buscador, no solo la página visible
            let total = api
                .column(4, { search: 'applied' })
                .data()
                .reduce(function(a, b) {
                    return intVal(a) + intVal(b);
                }, 0);

            $('#totalImporte').html('$ ' + total.toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
        }
    });

    $(window).on('resize', function () {
        tabla.columns.adjust().responsive.recalc();
    });

    // MAYÚSCULAS AUTOMÁTICAS EN INPUTS Y TEXTAREAS
    $(document).on('input', 'input[type="text"], textarea', function(){
        this.value = this.value.toUpperCase();
    });
});

function obtenerProveedores() {
    $.getJSON('/contable/ajax/get_proveedores.php', function(data) {
        listaProveedores = data;
        adaptarFormularioPorEstado();
    }).fail(function() {
        listaProveedores = [];
    });
}

// Cajas para "Caja afectada" (dato informativo, solo activas) y para el filtro (todas)
function cargarCajas() {
    $.getJSON('/contable/ajax/cajas.php?accion=listar', function(r) {
        let s = $('#caja_id').empty().append('<option value="">-- Sin definir --</option>');
        (r.data || []).filter(c => c.activa != 0).forEach(c => s.append($('<option>').val(c.id).text(c.nombre)));

        let f = $('#f_caja').empty().append('<option value="">-- Todas --</option><option value="SIN_CAJA">-- Sin definir --</option>');
        (r.data || []).forEach(c => f.append($('<option>').val(c.id).text(c.nombre + (c.activa == 0 ? ' (INACTIVA)' : ''))));
        buscadorCaja = new TomSelect(f[0], {
            create: false,
            allowEmptyOption: true,
            render: { item: (data, escape) => `<div title="${escape(data.text)}">${escape(data.text)}</div>` }
        });
    });
}

// Elige la caja del cheque. Si no está en la lista (inactiva o de otro usuario) la agrega,
// para que al guardar otros cambios no se pierda
function elegirCaja(id, nombre) {
    let s = $('#caja_id');
    s.find('option.caja-extra').remove();
    if (id && !s.find(`option[value="${id}"]`).length) {
        s.append($('<option class="caja-extra">').val(id).text(nombre || 'Caja ' + id));
    }
    s.val(id || '');
}

// Alta rápida (botón "+"): el proveedor recién creado llega como opción elegida.
// Se suma a la lista para que no desaparezca si después se cambia el Tipo o el Estado.
$(document).on('change', '#beneficiario', function() {
    let nombre = $(this).val();
    if (nombre && $('#estado').val() !== 'RECIBIDO' && !listaProveedores.some(p => p.nombre === nombre)) {
        listaProveedores.push({ nombre: nombre });
    }
});

window.aplicarFiltros = function() {
    let desde = $('#f_desde').val(), hasta = $('#f_hasta').val();
    if (desde && hasta && desde > hasta) {
        Swal.fire({ title: 'Revisá las fechas', text: 'La fecha "desde" es posterior a la fecha "hasta".', icon: 'warning', confirmButtonColor: '#212529' });
        return;
    }
    tabla.ajax.reload();
}

window.limpiarFiltros = function() {
    $('#f_desde, #f_hasta, #f_tipo').val('');
    if (buscadorCaja) buscadorCaja.setValue('', true); // vuelve a "-- Todas --"
    tabla.ajax.reload();
}

function filtrarPestaña(pestaña) {
    pestañaActual = pestaña;
    // Esa pestaña mezcla dos estados: hace falta la columna para distinguirlos
    tabla.column('estado:name').visible(pestaña === 'FINALIZADOS');
    tabla.ajax.reload();
}

function adaptarFormularioPorEstado() {
    let estado = $('#estado').val();
    let tipo = $('#tipo').val();
    let $selectBeneficiario = $('#beneficiario');
    
    $selectBeneficiario.empty();

    if (estado === 'RECIBIDO') {
        $('#labelBeneficiario').text('Beneficiario (Nosotros)');
        $selectBeneficiario.append($('<option selected>').val(BENEFICIARIO_EMPRESA).text(BENEFICIARIO_EMPRESA));
        $selectBeneficiario.prop('disabled', true);
        $('#btnNuevoProveedor').hide(); // el beneficiario es la empresa: no hay proveedor que crear
    } else {
        $('#labelBeneficiario').text('Beneficiario / Destinatario (Proveedor)');
        $selectBeneficiario.prop('disabled', false);
        $('#btnNuevoProveedor').show();
        $selectBeneficiario.append('<option value="">-- Seleccionar Proveedor --</option>');
        
        listaProveedores.forEach(function(prov) {
            $selectBeneficiario.append(`<option value="${prov.nombre}">${prov.nombre}</option>`);
        });

        if ($('#id').val() === '' && tipo.includes('PROPIO') && estado === 'RECIBIDO') {
            $('#estado').val('EMITIDO');
        }
    }
}

window.abrirModal = function() {
    $('#formCheque').find('input, textarea, select').prop('disabled', false);
    $('#btnGuardar').show();
    $('#tituloModal').text('Registrar Nuevo Cheque');
    $('#formCheque')[0].reset();
    $('#id').val('');
    $('#archivo').show().val('');
    $('#archivo_actual').html('');
    
    elegirCaja('');
    $('#tipo').val('TERCERO');
    $('#estado').val('RECIBIDO');
    
    adaptarFormularioPorEstado();
    modalCheque.show();
}

window.verCheque = function(data) {
    window.editarCheque(data);
    $('#tituloModal').text('Detalle de Cheque (Solo Lectura)');
    $('#formCheque').find('input, textarea, select').prop('disabled', true);
    $('#btnGuardar').hide();
    $('#btnNuevoProveedor').hide();
}

window.editarCheque = function(data) {
    $('#formCheque').find('input, textarea, select').prop('disabled', false);
    $('#btnGuardar').show();
    $('#tituloModal').text('Editar Cheque');
    $('#formCheque')[0].reset();
    
    $('#id').val(data.id);
    $('#tipo').val(data.tipo);
    $('#estado').val(data.estado);
    $('#nro_cheque').val(data.nro_cheque);
    $('#fecha_emision').val(data.fecha_emision);
    $('#fecha_pago').val(data.fecha_pago);
    $('#importe').val(data.importe);
    $('#observaciones').val(data.observaciones);
    elegirCaja(data.caja_id, data.caja_nombre);
    
    if(data.archivo){
        $('#archivo_actual').html(`<a href="/contable/uploads/cheques/${data.archivo}" target="_blank" class="btn btn-sm btn-dark">Ver archivo actual</a>`);
    }else{
        $('#archivo_actual').html('');
    }
    $('#archivo').val('');
    
    adaptarFormularioPorEstado();
    $('#beneficiario').val(data.beneficiario);
    
    modalCheque.show();
}

$('#formCheque').submit(function(e) {
    e.preventDefault();
    
    let formData = new FormData(this);
    
    if ($('#estado').val() === 'RECIBIDO') {
        formData.set('beneficiario', BENEFICIARIO_EMPRESA);
    } else {
        formData.set('beneficiario', $('#beneficiario').val());
    }
    
    $.ajax({
        url: '/contable/ajax/cheques.php?accion=guardar',
        method: 'POST',
        data: formData,
        contentType: false,
        processData: false,
        dataType: 'json',
        success: function(resp) {
            if(resp.success) {
                tabla.ajax.reload();
                modalCheque.hide();
            } else {
                Swal.fire({
                    title: 'Error',
                    text: resp.error,
                    icon: 'error',
                    confirmButtonColor: '#212529'
                });
            }
        },
        error: function(jqXHR, textStatus, errorThrown) {
            console.error("Error en la petición AJAX:", textStatus, errorThrown);
        }
    });
});

// SWEETALERT2 CON CONTROL DE ELIMINACIÓN CRÍTICA EXIGIDA
window.eliminarCheque = function(id) {
    Swal.fire({
        title: '¿Estás completamente seguro?',
        text: 'Esta acción eliminará el cheque del sistema de forma permanente. Para proceder, escribe "ELIMINAR" abajo:',
        icon: 'warning',
        input: 'text',
        inputPlaceholder: 'Escribe ELIMINAR aquí...',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#212529',
        confirmButtonText: 'Sí, eliminar cheque',
        cancelButtonText: 'Cancelar',
        reverseButtons: true,
        inputValidator: (value) => {
            if (!value) {
                return 'Debes ingresar la palabra de confirmación.';
            }
            if (value !== 'ELIMINAR') {
                return 'La palabra no coincide. Debe ser exactamente ELIMINAR.';
            }
        }
    }).then((result) => {
        if (result.isConfirmed) {
            $.post('/contable/ajax/cheques.php?accion=eliminar', { id }, function(resp) {
                tabla.ajax.reload();
                Swal.fire({
                    title: 'Eliminado',
                    text: 'El cheque ha sido removido con éxito.',
                    icon: 'success',
                    confirmButtonColor: '#212529'
                });
            }, 'json');
        }
    });
}
</script>