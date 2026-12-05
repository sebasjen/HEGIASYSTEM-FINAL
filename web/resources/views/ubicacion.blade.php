
@extends('layouts.app')

@section('title', 'Ubicaciones')

@section('content')

<div class="page-heading">
    <div>
        <span class="eyebrow">Almacén</span>
        <h1>Ubicación de productos</h1>
        <p class="subtitle">
            Localiza rápidamente un producto por SKU o nombre comercial.
        </p>
    </div>
</div>

<section class="panel search-panel">
    <div class="panel-heading">
        <div>
            <h2>Localizar producto</h2>
            <p class="panel-description">
                Consulta el pasillo y estante registrados.
            </p>
        </div>
    </div>
    <form action="{{ url('/ubicacion') }}" method="GET">
        <div class="search-grid">
            <div class="form-field">
                <label for="location-sku">Código SKU</label>
                <input type="text" name="sku"
                       id="location-sku"
                       value="{{ request('sku') }}"
                       placeholder="Ej: HEG-001"
                       autocomplete="off">
            </div>

            <div class="form-field">
                <label for="location-name">Nombre comercial</label>
                <input type="text" name="q"
                       id="location-name"
                       value="{{ request('q', request('nombre')) }}"
                       placeholder="Ej: Cemento"
                       autocomplete="off">
            </div>

            <div class="search-actions">
                <button type="submit">Buscar ubicación</button>
                @if(request()->filled('sku') || request()->filled('q') || request()->filled('nombre'))
                    <a href="{{ url('/ubicacion') }}" class="btn-secondary">
                        Limpiar
                    </a>
                @endif
            </div>
        </div>
    </form>
</section>

@if(!empty($aviso))

    <div class="notice notice-warning" role="status">
        {{ $aviso }}
    </div>

@endif

@if(($modo ?? null) === 'lista')

    <section class="panel">
        <div class="panel-heading">
            <div>
                <h2>Productos encontrados</h2>
                <p class="panel-description">
                    Coincidencias para “{{ $termino }}”.
                </p>
            </div>
            <span class="count-chip">
                {{ $coincidencias->count() }} resultados
            </span>
        </div>

        <div class="table-responsive">

            <table>

                <thead>
                    <tr>
                        <th>SKU</th>
                        <th>Producto</th>
                        <th>Acción</th>
                    </tr>
                </thead>

                <tbody>

                    @foreach($coincidencias as $coincidencia)

                        <tr>
                            <td class="sku">{{ $coincidencia->sku }}</td>
                            <td>
                                <div class="product-cell">
                                    @include('components.product-illustration', ['sku' => $coincidencia->sku])
                                    <span class="product-name">{{ $coincidencia->nombre_comercial }}</span>
                                </div>
                            </td>
                            <td>
                                <a class="blue"
                                   href="{{ url('/ubicacion') }}?sku={{ urlencode($coincidencia->sku) }}">
                                    Ver ubicación
                                </a>
                            </td>
                        </tr>

                    @endforeach

                </tbody>

            </table>

        </section>

    </div>

@endif

@if(($modo ?? null) === 'detalle' && $producto)

    <section class="panel">

        <div class="panel-heading">
            <div class="product-heading">
                @include('components.product-illustration', ['sku' => $producto->sku, 'size' => 'large'])
                <div>
                    <span class="status status-ok">Producto encontrado</span>
                    <h2 style="margin:14px 0 5px">{{ $producto->nombre_comercial }}</h2>
                    <p class="panel-description">SKU: {{ $producto->sku }}</p>
                </div>
            </div>
            <span class="count-chip">Ubicación</span>
        </div>

        <div class="info-card">

            <div class="stat-label">Ubicación en el almacén</div>

            <h2 class="blue">
                {{ $ubicacion ?? 'Ubicación no registrada' }}
            </h2>

        </div>

        <a class="btn"
           href="{{ route('stock.index', ['sku' => $producto->sku]) }}">
            Consultar stock
        </a>

    </section>

@endif

@endsection
