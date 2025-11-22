@extends('layouts.base')

@section('contenido')
<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Inventario y Asignaciones</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <a href="{{ route('registro_equipo.create') }}" class="btn btn-sm btn-primary me-2">
            <i class="fas fa-plus me-1"></i>Agregar nuevo
        </a>
        <button class="btn btn-sm btn-outline-primary me-2" data-bs-toggle="modal" data-bs-target="#modalReportes">
            <i class="fas fa-file-export me-1"></i>Generar Reporte
        </button>
        <button class="btn btn-sm btn-outline-dark" type="button" onclick="abrirScannerQR()">
            <i class="fas fa-qrcode me-1"></i>Escanear QR
        </button>
    </div>
</div>

<!-- Barra de filtros -->
<div class="card shadow mb-4">
    <div class="card-header text-white bg-orange d-flex justify-content-between align-items-center">
        <h6 class="mb-0">
            <i class="fas fa-filter me-2"></i>Filtros de Inventario
        </h6>
        <a href="/inventario?categoria=" class="btn btn-sm btn-outline-light">
            <i class="fas fa-times me-1"></i>Limpiar filtros
        </a>
    </div>

    <div id="filtrosInventario">
        <div class="card-body">
            <form method="GET" action="/inventario" id="formFiltros">
                <div class="row g-3 align-items-end">
                    <!-- Buscar -->
                    <div class="col-md-2">
                        <label class="form-label">Buscar</label>
                        <input type="text" name="buscar" id="buscarInventario"
                               class="form-control form-control-sm"
                               placeholder="Buscar..."
                               value="{{ request('buscar') }}">
                    </div>

                    <!-- Categoría -->
                    <div class="col-md-2">
                        <label class="form-label">Categoría</label>
                        <select name="categoria" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="" {{ $categoria == '' ? 'selected' : '' }}>Todos</option>
                            <option value="Equipo" {{ $categoria == 'Equipo' ? 'selected' : '' }}>Equipo</option>
                            <option value="Insumo" {{ $categoria == 'Insumo' ? 'selected' : '' }}>Insumo</option>
                        </select>
                    </div>

                    <!-- Tipo -->
                    <div class="col-md-2">
                        <label class="form-label">Tipo</label>
                        <select name="tipo" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Todos</option>
                            @if($categoria == 'Insumo')
                                @foreach($nombresInsumos as $nombre)
                                    <option value="{{ $nombre }}" {{ request('tipo') == $nombre ? 'selected' : '' }}>
                                        {{ $nombre }}
                                    </option>
                                @endforeach
                            @else
                                @foreach($tipos as $tipo)
                                    <option value="{{ $tipo }}" {{ request('tipo') == $tipo ? 'selected' : '' }}>
                                        {{ $tipo }}
                                    </option>
                                @endforeach
                            @endif
                        </select>
                    </div>

                    <!-- Estado -->
                    <div class="col-md-2">
                        <label class="form-label">Estado</label>
                        <select name="estado" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Todos</option>
                            @foreach($estados as $estado)
                                <option value="{{ $estado->nombre }}" {{ request('estado') == $estado->nombre ? 'selected' : '' }}>
                                    {{ $estado->nombre }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Usuario asignado -->
                    <div class="col-md-2">
                        <label class="form-label">Usuario asignado</label>
                        <select name="usuario" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Todos</option>
                            <option value="Sin asignar" {{ request('usuario') == 'Sin asignar' ? 'selected' : '' }}>Sin asignar</option>
                            @foreach($usuarios as $usuario)
                                <option value="{{ $usuario }}" {{ request('usuario') == $usuario ? 'selected' : '' }}>
                                    {{ $usuario }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Proveedor -->
                    <div class="col-md-2">
                        <label class="form-label">Proveedor</label>
                        <select name="proveedor" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Todos</option>
                            @foreach($proveedores as $prov)
                                <option value="{{ $prov->nombre }}" {{ request('proveedor') == $prov->nombre ? 'selected' : '' }}>
                                    {{ $prov->nombre }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Sucursal -->
                    <div class="col-md-2">
                        <label class="form-label">Sucursal</label>
                        <select name="sucursal" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Todas</option>
                            @foreach($sucursales as $sucursal)
                                <option value="{{ $sucursal->nombre }}" {{ request('sucursal') == $sucursal->nombre ? 'selected' : '' }}>
                                    {{ $sucursal->nombre }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Precio mínimo -->
                    <div class="col-md-2">
                        <label class="form-label">Precio mínimo</label>
                        <input type="number" name="precio_min" class="form-control form-control-sm"
                               value="{{ request('precio_min') }}" onchange="this.form.submit()">
                    </div>

                    <!-- Precio máximo -->
                    <div class="col-md-2">
                        <label class="form-label">Precio máximo</label>
                        <input type="number" name="precio_max" class="form-control form-control-sm"
                               value="{{ request('precio_max') }}" onchange="this.form.submit()">
                    </div>

                    <!-- Filtrar por -->
                    <div class="col-md-2">
                        <label class="form-label">Filtrar por</label>
                        <select name="fecha_tipo" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="registro" {{ request('fecha_tipo') == 'registro' ? 'selected' : '' }}>Fecha de Registro</option>
                            <option value="compra" {{ request('fecha_tipo') == 'compra' ? 'selected' : '' }}>Fecha de Compra</option>
                        </select>
                    </div>

                    <!-- Desde -->
                    <div class="col-md-2">
                        <label class="form-label">Desde</label>
                        <input type="date" name="fecha_desde" class="form-control form-control-sm"
                               value="{{ request('fecha_desde') }}" onchange="this.form.submit()">
                    </div>

                    <!-- Hasta -->
                    <div class="col-md-2">
                        <label class="form-label">Hasta</label>
                        <input type="date" name="fecha_hasta" class="form-control form-control-sm"
                               value="{{ request('fecha_hasta') }}" onchange="this.form.submit()">
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Tabla de Inventario con asignaciones -->
<form method="POST" action="{{ route('inventario.asignaciones') }}">
    @csrf
    <div class="card shadow">
        <div class="card-header text-white bg-orange d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">Inventario</h5>
            <div class="d-flex">
                <select id="tipoAsignacion" name="tipo_asignacion" class="form-select me-2 w-auto">
                    <option value="usuario">Asignar a Usuario</option>
                    <option value="sucursal">Asignar a Sucursal</option>
                    <option value="ninguno">Quitar asignación</option>
                </select>
                <select id="selectorAsignacion" name="destino_id" class="form-select w-auto"></select>
                <button type="submit" class="btn btn-success ms-2">
                    <i class="fas fa-check me-2"></i>Aplicar a seleccionados
                </button>
            </div>
        </div>

        <div class="card-body table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th><input type="checkbox" id="selectAll"></th>
                        <th>Categoría</th>
                        <th>Tipo / Nombre</th>

                        @if($categoria == 'Equipo' || $categoria == '')
                            <th>Marca / Modelo</th>
                        @endif

                        @if($categoria == 'Insumo' || $categoria == '')
                            <th>Cantidad</th>
                        @endif

                        <th>Precio</th>
                        <th>Sucursal</th>
                        <th>Estado</th>
                        <th>Usuario asignado</th>
                        <th>Proveedor</th>
                        <th>{{ request('fecha_tipo') == 'compra' ? 'Fecha de Compra' : 'Fecha de Registro' }}</th>
                    </tr>
                </thead>
                <tbody>
                    {{-- Equipos --}}
                    @if($categoria == 'Equipo' || $categoria == '')
                        @foreach($equipos as $equipo)
                            @if(request('estado') == 'Baja' || ($equipo->estadoEquipo->nombre != 'Baja'))
                                <tr onclick="window.location='{{ route('inventario.equipo', $equipo->id) }}'" style="cursor:pointer;">
                                    <td>
                                        <input type="checkbox" name="items[]" value="{{ $equipo->id }}"
                                               onclick="event.stopPropagation();">
                                    </td>
                                    <td><span class="badge bg-primary">Equipo</span></td>
                                    <td>{{ $equipo->tipoEquipo->nombre ?? '-' }}</td>

                                    @if($categoria == 'Equipo' || $categoria == '')
                                        <td>{{ $equipo->marca }} {{ $equipo->modelo }}</td>
                                    @endif

                                    @if($categoria == 'Insumo' || $categoria == '')
                                        <td>-</td>
                                    @endif

                                    <td>{{ number_format($equipo->precio, 0, ',', '.') }} CLP</td>
                                    <td>{{ $equipo->sucursal->nombre ?? '-' }}</td>
                                    <td>
                                        @php
                                            $estadoNombre = $equipo->estadoEquipo->nombre ?? 'Sin estado';
                                            $color = match($estadoNombre) {
                                                'Disponible' => 'bg-success',
                                                'Asignado'   => 'bg-primary',
                                                'Mantención' => 'bg-warning',
                                                'Baja'       => 'bg-danger',
                                                'En tránsito'=> 'bg-secondary',
                                                default      => 'bg-info',
                                            };
                                        @endphp
                                        <span class="badge {{ $color }}">{{ $estadoNombre }}</span>
                                    </td>
                                    <td>{{ $equipo->usuarioAsignado?->usuario?->nombre ?? '-' }}</td>
                                    <td>{{ $equipo->proveedor->nombre ?? 'N/A' }}</td>
                                    <td>{{ request('fecha_tipo') == 'compra'
                                        ? ($equipo->fecha_compra ? \Carbon\Carbon::parse($equipo->fecha_compra)->format('d-m-Y') : '-')
                                        : \Carbon\Carbon::parse($equipo->fecha_registro)->format('d-m-Y') }}</td>
                                </tr>
                            @endif
                        @endforeach
                    @endif

                    {{-- Insumos --}}
                    @if($categoria == 'Insumo' || $categoria == '')
                        @foreach($insumos as $insumo)
                            @if(request('estado') == 'Baja' || ($insumo->estadoEquipo->nombre != 'Baja'))
                                <tr onclick="window.location='{{ route('inventario.insumo', $insumo->id) }}'" style="cursor:pointer;">
                                    <td>
                                        <input type="checkbox" name="items[]" value="{{ $insumo->id }}"
                                               onclick="event.stopPropagation();">
                                    </td>
                                    <td><span class="badge bg-success">Insumo</span></td>
                                    <td>{{ $insumo->nombre }}</td>

                                    @if($categoria == 'Equipo' || $categoria == '')
                                        <td>-</td>
                                    @endif

                                    @if($categoria == 'Insumo' || $categoria == '')
                                        <td>{{ $insumo->cantidad }}</td>
                                    @endif

                                    <td>{{ number_format($insumo->precio, 0, ',', '.') }} CLP</td>
                                    <td>{{ $insumo->sucursal->nombre ?? '-' }}</td>
                                    <td>
                                        @php
                                            $estadoNombre = $insumo->estadoEquipo->nombre ?? 'Sin estado';
                                            $color = match($estadoNombre) {
                                                'Disponible' => 'bg-success',
                                                'Asignado'   => 'bg-primary',
                                                'Mantención' => 'bg-warning',
                                                'Baja'       => 'bg-danger',
                                                'En tránsito'=> 'bg-secondary',
                                                default      => 'bg-info',
                                            };
                                        @endphp
                                        <span class="badge {{ $color }}">{{ $estadoNombre }}</span>
                                    </td>
                                    <td>{{ $insumo->usuarioAsignado?->usuario?->nombre ?? '-' }}</td>
                                    <td>{{ $insumo->proveedor->nombre ?? 'N/A' }}</td>
                                    <td>{{ request('fecha_tipo') == 'compra'
                                        ? ($insumo->fecha_compra ? \Carbon\Carbon::parse($insumo->fecha_compra)->format('d-m-Y') : '-')
                                        : \Carbon\Carbon::parse($insumo->fecha_registro)->format('d-m-Y') }}</td>
                                </tr>
                            @endif
                        @endforeach
                    @endif
                </tbody>
            </table>
        </div>
    </div>
</form>

<!-- Autocomplete del buscador + asignaciones -->
@push('scripts')
<script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
<link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">

<script>
document.addEventListener('DOMContentLoaded', function () {
    const $input = $('#buscarInventario');
    if ($input.length && typeof $.ui !== 'undefined') {
        $input.autocomplete({
            minLength: 2,
            delay: 150,
            source: function (request, response) {
                $.ajax({
                    url: "{{ route('inventario.autocomplete') }}",
                    data: { q: request.term, categoria: "{{ $categoria }}" },
                    success: function (data) {
                        response(data);
                    }
                });
            },
            select: function (event, ui) {
                $input.val(ui.item.value);
                $('#formFiltros').submit();
            }
        });
    }

    // Selector dinámico de asignación
    const tipoAsignacion = document.getElementById('tipoAsignacion');
    const selectorAsignacion = document.getElementById('selectorAsignacion');
    const usuarios = @json($usuarios);
    const sucursales = @json($sucursales);

    function cargarOpciones(tipo) {
        selectorAsignacion.innerHTML = '';
        if (tipo === 'ninguno') {
            let opt = document.createElement('option');
            opt.value = '';
            opt.textContent = '---';
            selectorAsignacion.appendChild(opt);
            return;
        }
        let opciones = tipo === 'usuario' ? usuarios : sucursales;
        opciones.forEach(op => {
            let opt = document.createElement('option');
            opt.value = op.id ?? op;
            opt.textContent = op.nombre ?? op;
            selectorAsignacion.appendChild(opt);
        });
    }

    cargarOpciones('usuario');
    tipoAsignacion.addEventListener('change', e => {
        cargarOpciones(e.target.value);
    });

    // SelectAll
    document.getElementById('selectAll')?.addEventListener('change', function(e) {
        document.querySelectorAll('input[name="items[]"]').forEach(cb => cb.checked = e.target.checked);
    });
});
</script>
@endpush

@endsection