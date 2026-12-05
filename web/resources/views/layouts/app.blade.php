
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Inicio') | HegiaStock</title>

    <script src="{{ asset('js/theme.js') }}"></script>

    <link rel="stylesheet"
          href="{{ asset('css/hegiastock.css') }}">
</head>

<body>

    <aside class="sidebar">

        <div class="brand">
            Hegia<span>Stock</span>
        </div>

        <div class="brand-description">
            Gestión inteligente de inventario
        </div>

        <div class="menu-label">MENÚ PRINCIPAL</div>

        <nav aria-label="Navegación principal">
            <a href="{{ url('/') }}"
               class="nav-link {{ request()->is('/') ? 'active' : '' }}">
                ◈ &nbsp; Panel de control
            </a>

            <a href="{{ url('/stock') }}"
               class="nav-link {{ request()->is('stock') ? 'active' : '' }}">
                ▦ &nbsp; Consultar stock
            </a>

            <a href="{{ url('/ubicacion') }}"
               class="nav-link {{ request()->is('ubicacion') ? 'active' : '' }}">
                ◎ &nbsp; Ubicaciones
            </a>

        </nav>

        <div class="sidebar-footer">
            Inversiones Hegiapesa S.A.C.<br>
            Sistema de inventario · 2026
        </div>

    </aside>

    <main class="main-content">

        <header class="topbar">
            <span class="topbar-context">Gestión de almacén</span>
            <div class="topbar-actions">
                <button type="button"
                        class="theme-toggle"
                        data-theme-toggle
                        aria-label="Cambiar a modo oscuro"
                        aria-pressed="false">
                    ☾ Modo oscuro
                </button>

                <span class="user-name">
                    {{ auth()->user()->nombre_usuario }}
                </span>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <button type="submit" class="logout-button">
                        Cerrar sesión
                    </button>
                </form>
            </div>
        </header>

        <section class="content">
            @yield('content')
        </section>

    </main>

@auth
    <div class="hegia-mascot-floater" aria-hidden="true">
        <span class="hegia-mascot-avatar" data-hegia-mascot></span>
    </div>
    @include('components.asistente')
@endauth

</body>
</html>
