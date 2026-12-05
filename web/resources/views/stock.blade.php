
@extends('layouts.app')

@section('title', 'Consultar stock')

@section('content')

<div class="page-heading">
    <div>
        <span class="eyebrow">Inventario</span>
        <h1>Consulta de stock</h1>
        <p class="subtitle">
            Encuentra productos por su código SKU o nombre comercial.
        </p>
    </div>
</div>

<section class="panel search-panel">
    <div class="panel-heading">
        <div>
            <h2>Buscar producto</h2>
            <p class="panel-description">
                Ingresa uno de los datos para consultar las existencias.
            </p>
        </div>
    </div>
    <form action="{{ route('stock.index') }}" method="GET">
        <div class="search-grid">
            <div class="form-field">
                <label for="stock-sku">Código SKU</label>
                <input type="text" name="sku"
                       id="stock-sku"
                       value="{{ request('sku') }}"
                       placeholder="Ej: HEG-001"
                       autocomplete="off">
            </div>

            <div class="form-field">
                <label for="stock-name">Nombre comercial</label>
                <input type="text" name="q"
                       id="stock-name"
                       value="{{ request('q') }}"
                       placeholder="Ej: Cemento"
                       autocomplete="off">
            </div>

            <div class="search-actions">
                <button type="submit">Buscar producto</button>
                @if(request()->filled('sku') || request()->filled('q'))
                    <a href="{{ route('stock.index') }}" class="btn-secondary">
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

@if($modo === 'detalle' && $producto)

    <section class="panel">
        <div class="panel-heading">
            <div>
                <h2>Información del producto</h2>
                <p class="panel-description">Detalle de existencias y estado.</p>
            </div>
            <span class="count-chip">Resultado</span>
        </div>

        <div class="detail-grid">
            <div class="detail-card">
                <div class="stat-label">Código SKU</div>
                <h2 class="sku">{{ $producto->sku }}</h2>
            </div>

            <div class="detail-card">
                <div class="stat-label">Producto</div>
                <div class="product-cell product-cell--large">
                    @include('components.product-illustration', ['sku' => $producto->sku, 'size' => 'large'])
                    <h2 class="product-name">{{ $producto->commercialName }}</h2>
                </div>
            </div>

            <div class="detail-card">
                <div class="stat-label">Cantidad disponible</div>
                <div class="stat-number blue">
                    {{ $producto->availableQuantity }}
                </div>
            </div>

            <div class="detail-card">
                <div class="stat-label">Estado</div>
                <div style="margin-top:12px">

                    @if($producto->availableQuantity == 0)
                        <span class="status status-empty">Agotado</span>
                    @elseif($producto->availableQuantity <= 5)
                        <span class="status status-low">Stock bajo</span>
                    @else
                        <span class="status status-ok">Disponible</span>
                    @endif

                </div>
            </div>
        </div>

        <a class="btn"
           href="{{ url('/ubicacion') }}?sku={{ urlencode($producto->sku) }}">
            Consultar ubicación
        </a>

    </section>

@endif

@if($modo === 'lista' && count($coincidencias) > 0)

    <section class="panel">
        <div class="panel-heading">
            <div>
                <h2>Productos encontrados</h2>
                <p class="panel-description">
                    Coincidencias para “{{ $termino }}”.
                </p>
            </div>
            <span class="count-chip">
                {{ count($coincidencias) }} resultados
            </span>
        </div>

        <div class="table-responsive">

            <table>
                <thead>
                    <tr>
                        <th>SKU</th>
                        <th>Producto</th>
                        <th>Stock</th>
                        <th>Acción</th>
                    </tr>
                </thead>

                <tbody>

                    @foreach($coincidencias as $item)

                        <tr>
                            <td class="sku">{{ $item->sku }}</td>
                            <td>
                                <div class="product-cell">
                                    @include('components.product-illustration', ['sku' => $item->sku])
                                    <span class="product-name">{{ $item->commercialName }}</span>
                                </div>
                            </td>
                            <td>{{ $item->availableQuantity }}</td>
                            <td>
                                <a class="blue"
                                   href="{{ route('stock.index', ['sku' => $item->sku]) }}">
                                    Ver detalle
                                </a>
                            </td>
                        </tr>

                    @endforeach

                </tbody>
            </table>

        </section>

    </div>

@endif

@endsection
