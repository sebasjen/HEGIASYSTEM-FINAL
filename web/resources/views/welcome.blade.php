@extends('layouts.app')

@section('title', 'Panel de control')

@section('content')

@if (session('sync_status'))
    <div class="notice notice-success" role="status">{{ session('sync_status') }}</div>
@endif

@if (session('sync_error'))
    <div class="notice notice-warning" role="alert">{{ session('sync_error') }}</div>
@endif

@php
    $productos = \Illuminate\Support\Facades\DB::table('producto')
        ->where('activo', 1);

    $total = (clone $productos)->count();

    $disponibles = (clone $productos)
        ->where('cantidad_disponible', '>', 0)->count();

    $bajo = (clone $productos)
        ->whereBetween('cantidad_disponible', [1, 5])->count();

    $agotados = (clone $productos)
        ->where('cantidad_disponible', 0)->count();

    $existenciasTotales = (clone $productos)->sum('cantidad_disponible');
    $inventario = \Illuminate\Support\Facades\DB::table('producto as p')
        ->leftJoin('categoria as c', 'c.id_categoria', '=', 'p.id_categoria')
        ->leftJoin('unidad_medida as u', 'u.id_unidad', '=', 'p.id_unidad')
        ->leftJoin('ubicacion as ub', 'ub.id_producto', '=', 'p.id_producto')
        ->where('p.activo', 1)
        ->select(
            'p.sku',
            'p.nombre_comercial',
            'p.cantidad_disponible',
            'c.nombre as categoria',
            'u.simbolo as unidad',
            'ub.numero_pasillo as pasillo',
            'ub.codigo_estante as estante'
        )
        ->orderBy('p.sku')
        ->get();

    $categorias = \Illuminate\Support\Facades\DB::table('categoria')
        ->where('activo', 1)
        ->orderBy('nombre')
        ->pluck('nombre');

    $porCategoria = \Illuminate\Support\Facades\DB::table('categoria as c')
        ->leftJoin('producto as p', function ($join) {
            $join->on('p.id_categoria', '=', 'c.id_categoria')
                ->where('p.activo', '=', 1);
        })
        ->where('c.activo', 1)
        ->selectRaw('c.nombre, COALESCE(SUM(p.cantidad_disponible), 0) as existencias')
        ->groupBy('c.id_categoria', 'c.nombre')
        ->orderByDesc('existencias')
        ->get();

    $maxCategoria = max(1, (int) ($porCategoria->max('existencias') ?? 0));
@endphp

<div class="page-heading">
    <div>
        <span class="eyebrow">Resumen de inventario</span>
        <h1>Panel de control</h1>
        <p class="subtitle">
            {{ number_format($existenciasTotales) }} unidades en {{ $total }} productos activos.
        </p>
    </div>

    <div class="report-actions">
        <form method="POST" action="{{ route('catalog.sync') }}">
            @csrf
            <button type="submit" class="btn">Sincronizar ahora</button>
        </form>
        <span class="muted">Automática cada 5 minutos</span>
        <button type="button" class="btn" id="export-inventory">Exportar CSV</button>
        <span id="export-status" class="muted" aria-live="polite"></span>
        <a href="{{ route('stock.index') }}" class="btn">Explorar inventario</a>
    </div>
</div>

<div class="dashboard-welcome">
    <span class="dashboard-mascot" data-hegia-mascot aria-hidden="true"></span>
    <div>
        <strong>¡Hola! Soy HegiaBot</strong>
        <p>Pregúntame por productos, existencias o ubicaciones.</p>
    </div>
</div>

<div class="stats-grid">

    <div class="stat-card">
        <div class="stat-card-top">
            <div class="stat-label">Productos activos</div>
            <span class="stat-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="1.7"
                     stroke-linecap="round" stroke-linejoin="round">
                    <path d="m12 3 9 5-9 5-9-5 9-5z"/>
                    <path d="M3 8v9l9 5 9-5V8M12 13v9"/>
                </svg>
            </span>
        </div>
        <div class="stat-number blue">{{ $total }}</div>
        <p class="stat-caption">En el catálogo del almacén</p>
    </div>

    <div class="stat-card">
        <div class="stat-card-top">
            <div class="stat-label">Con existencias</div>
            <span class="stat-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="1.8"
                     stroke-linecap="round" stroke-linejoin="round">
                    <path d="m5 12 4 4L19 6"/>
                    <circle cx="12" cy="12" r="9"/>
                </svg>
            </span>
        </div>
        <div class="stat-number green">{{ $disponibles }}</div>
        <p class="stat-caption">Productos disponibles</p>
    </div>

    <div class="stat-card">
        <div class="stat-card-top">
            <div class="stat-label">Stock bajo</div>
            <span class="stat-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="1.8"
                     stroke-linecap="round" stroke-linejoin="round">
                    <path d="m10.3 3.9-8 14a2 2 0 0 0 1.7 3h16a2 2 0 0 0 1.7-3l-8-14a2 2 0 0 0-3.4 0z"/>
                    <path d="M12 9v4m0 4h.01"/>
                </svg>
            </span>
        </div>
        <div class="stat-number orange">{{ $bajo }}</div>
        <p class="stat-caption">Requieren reposición</p>
    </div>

    <div class="stat-card">
        <div class="stat-card-top">
            <div class="stat-label">Agotados</div>
            <span class="stat-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="1.8"
                     stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="9"/>
                    <path d="m9 9 6 6m0-6-6 6"/>
                </svg>
            </span>
        </div>
        <div class="stat-number red">{{ $agotados }}</div>
        <p class="stat-caption">Sin existencias</p>
    </div>

</div>

<section class="panel inventory-report">
    <div class="panel-heading">
        <div>
            <h2>Reporte visual de existencias</h2>
            <p class="panel-description">Unidades disponibles en cada categoría.</p>
        </div>
        <span class="count-chip">{{ number_format($existenciasTotales) }} unidades</span>
    </div>
    <div class="category-chart">
        @foreach($porCategoria as $categoria)
            @php
                $porcentaje = (int) round((($categoria->existencias / $maxCategoria) * 100));
            @endphp
            <div class="category-chart-row">
                <div class="category-chart-label">
                    <strong>{{ $categoria->nombre }}</strong>
                    <span>{{ number_format($categoria->existencias) }} unidades</span>
                </div>
                <div class="category-chart-track"
                     role="img"
                     aria-label="{{ $categoria->nombre }}: {{ $categoria->existencias }} unidades, {{ $porcentaje }} por ciento del máximo">
                    <div class="category-chart-bar" style="width:{{ $porcentaje }}%"></div>
                </div>
            </div>
        @endforeach
    </div>
    <div class="stock-distribution">
        <div>
            <span class="distribution-dot available"></span>
            <span>Disponibles</span>
            <strong>{{ $disponibles }}</strong>
        </div>
        <div>
            <span class="distribution-dot low"></span>
            <span>Stock bajo</span>
            <strong>{{ $bajo }}</strong>
        </div>
        <div>
            <span class="distribution-dot empty"></span>
            <span>Agotados</span>
            <strong>{{ $agotados }}</strong>
        </div>
    </div>
</section>

<div class="dashboard-sections">
    <section class="panel">
        <div class="panel-heading">
            <div>
                <h2>Accesos rápidos</h2>
                <p class="panel-description">
                    Tareas frecuentes del almacén.
                </p>
            </div>
        </div>

        <div class="quick-links">
            <a href="{{ route('stock.index') }}" class="quick-link">
                Consultar stock
            </a>
            <a href="{{ url('/ubicacion') }}" class="quick-link">
                Buscar ubicación
            </a>
            <button type="button" class="quick-link report-prompt" data-prompt="Dame un reporte de productos con stock bajo y recomienda cuáles priorizar para reposición.">
                Ver reporte de stock bajo
            </button>
            <button type="button" class="quick-link report-prompt" data-prompt="Compara las existencias por categoría y dame un resumen para un gráfico.">
                Comparar categorías
            </button>
        </div>
    </section>

    <section class="panel">
        <div class="panel-heading">
            <div>
                <h2>Inventario general</h2>
                <p class="panel-description">
                    Busca, filtra, ordena y exporta los productos activos.
                </p>
            </div>
            <span class="count-chip">{{ $total }} productos</span>
        </div>

        <div class="inventory-filters">
            <label>
                <span>Buscar producto</span>
                <input type="search" id="inventory-search" placeholder="Nombre o SKU">
            </label>
            <label>
                <span>Categoría</span>
                <select id="inventory-category">
                    <option value="">Todas</option>
                    @foreach($categorias as $categoriaNombre)
                        <option value="{{ $categoriaNombre }}">{{ $categoriaNombre }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                <span>Estado</span>
                <select id="inventory-status">
                    <option value="">Todos</option>
                    <option value="available">Disponible</option>
                    <option value="low">Stock bajo</option>
                    <option value="empty">Agotado</option>
                </select>
            </label>
            <label>
                <span>Ordenar por</span>
                <select id="inventory-sort">
                    <option value="sku">SKU</option>
                    <option value="name">Nombre</option>
                    <option value="stock-desc">Más existencias</option>
                    <option value="stock-asc">Menos existencias</option>
                </select>
            </label>
        </div>
        <p class="inventory-result-count" id="inventory-result-count" aria-live="polite">
            Mostrando {{ $total }} productos
        </p>

        <div class="table-responsive">
            <table id="inventory-table">
                <thead>
                    <tr>
                        <th>SKU</th>
                        <th>Producto</th>
                        <th>Categoría</th>
                        <th>Cantidad disponible</th>
                        <th>Ubicación</th>
                        <th>Estado</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($inventario as $producto)
                        @php
                            $estadoStock = $producto->cantidad_disponible == 0
                                ? 'empty'
                                : ($producto->cantidad_disponible <= 5 ? 'low' : 'available');
                        @endphp
                        <tr data-sku="{{ strtolower($producto->sku) }}"
                            data-name="{{ strtolower($producto->nombre_comercial) }}"
                            data-category="{{ $producto->categoria }}"
                            data-stock="{{ $producto->cantidad_disponible }}"
                            data-status="{{ $estadoStock }}">
                            <td class="sku">{{ $producto->sku }}</td>
                            <td>
                                <div class="product-cell">
                                    @include('components.product-illustration', ['sku' => $producto->sku])
                                    <span class="product-name">
                                        {{ $producto->nombre_comercial }}
                                    </span>
                                </div>
                            </td>
                            <td>{{ $producto->categoria ?? 'Sin categoría' }}</td>
                            <td>{{ number_format($producto->cantidad_disponible) }} {{ $producto->unidad }}</td>
                            <td>
                                @if($producto->pasillo && $producto->estante)
                                    Pasillo {{ $producto->pasillo }}, {{ $producto->estante }}
                                @else
                                    <span class="muted">Sin ubicación</span>
                                @endif
                            </td>
                            <td>
                                @if($producto->cantidad_disponible == 0)
                                    <span class="status status-empty">Agotado</span>
                                @elseif($producto->cantidad_disponible <= 5)
                                    <span class="status status-low">Stock bajo</span>
                                @else
                                    <span class="status status-ok">Disponible</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="empty-state">
                                    <strong>No hay productos registrados</strong>
                                    El inventario aparecerá aquí cuando tenga datos.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const table = document.getElementById('inventory-table');
    if (!table) return;

    const rows = Array.from(table.querySelectorAll('tbody tr[data-sku]'));
    const search = document.getElementById('inventory-search');
    const category = document.getElementById('inventory-category');
    const status = document.getElementById('inventory-status');
    const sort = document.getElementById('inventory-sort');
    const count = document.getElementById('inventory-result-count');
    const tbody = table.querySelector('tbody');

    function updateInventory() {
        const query = search.value.trim().toLowerCase();
        const selectedCategory = category.value;
        const selectedStatus = status.value;
        const visible = rows.filter(function (row) {
            const matchesQuery = row.dataset.sku.includes(query) || row.dataset.name.includes(query);
            return matchesQuery &&
                (!selectedCategory || row.dataset.category === selectedCategory) &&
                (!selectedStatus || row.dataset.status === selectedStatus);
        });

        const mode = sort.value;
        visible.sort(function (a, b) {
            if (mode === 'name') return a.dataset.name.localeCompare(b.dataset.name);
            if (mode === 'stock-desc') return Number(b.dataset.stock) - Number(a.dataset.stock);
            if (mode === 'stock-asc') return Number(a.dataset.stock) - Number(b.dataset.stock);
            return a.dataset.sku.localeCompare(b.dataset.sku);
        });

        rows.forEach(function (row) { row.hidden = true; });
        visible.forEach(function (row) {
            row.hidden = false;
            tbody.appendChild(row);
        });
        count.textContent = `Mostrando ${visible.length} de ${rows.length} productos`;
    }

    [search, category, status, sort].forEach(function (control) {
        control.addEventListener('input', updateInventory);
        control.addEventListener('change', updateInventory);
    });

    document.getElementById('export-inventory').addEventListener('click', function () {
        const visibleRows = rows.filter(function (row) { return !row.hidden; });
        const csvRows = [['SKU', 'Producto', 'Categoria', 'Stock', 'Ubicacion', 'Estado']];
        visibleRows.forEach(function (row) {
            csvRows.push(Array.from(row.cells).map(function (cell) {
                return `"${cell.innerText.trim().replace(/"/g, '""')}"`;
            }));
        });
        const csv = '\uFEFF' + csvRows.map(function (row) { return row.join(','); }).join('\r\n');
        const url = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8;' }));
        const link = document.createElement('a');
        link.href = url;
        link.download = 'hegiastock-inventario.csv';
        document.body.appendChild(link);
        link.click();
        link.remove();
        document.getElementById('export-status').textContent =
            `${visibleRows.length} productos exportados a CSV`;
        setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
    });

    document.querySelectorAll('.report-prompt').forEach(function (button) {
        button.addEventListener('click', function () {
            const widgetInput = document.getElementById('hb-input');
            const widgetPanel = document.getElementById('hb-panel');
            const widgetToggle = document.getElementById('hb-launcher');
            if (!widgetInput || !widgetPanel) return;
            if (!widgetPanel.classList.contains('hb-open') && widgetToggle) {
                widgetToggle.click();
            }
            widgetInput.value = button.dataset.prompt;
            widgetInput.dispatchEvent(new KeyboardEvent('keydown', {
                key: 'Enter',
                bubbles: true
            }));
        });
    });
});
</script>

@endsection