
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Iniciar sesión | HegiaStock</title>

    <script src="{{ asset('js/theme.js') }}"></script>

    <link rel="stylesheet"
          href="{{ asset('css/hegiastock.css') }}">

</head>

<body class="login-page">

<div class="login-theme-control">
    <button type="button"
            class="theme-toggle"
            data-theme-toggle
            aria-label="Cambiar a modo oscuro"
            aria-pressed="false">
        ☾ Modo oscuro
    </button>
</div>

<div class="login-wrapper">

    <div class="login-brand">
        <h1>Hegia<span>Stock</span></h1>
        <p>Gestión inteligente de inventario</p>
    </div>

    <div class="login-card">

        <h2>Bienvenido</h2>

        <p class="subtitle">
            Ingresa tus credenciales para continuar.
        </p>

        @if($errors->any())
            <div class="login-error">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ url('/login') }}">

            @csrf

            <label for="usuario">Nombre de usuario</label>

            <input type="text"
                   id="usuario"
                   name="nombre_usuario"
                   placeholder="Ingresa tu usuario"
                   autocomplete="username"
                   required autofocus>

            <label for="password">Contraseña</label>

            <input type="password"
                   id="password"
                   name="password"
                   placeholder="Ingresa tu contraseña"
                   autocomplete="current-password"
                   required>

            <button type="submit">
                Iniciar sesión
            </button>

        </form>

        <p class="login-note">
            Acceso exclusivo para personal autorizado
        </p>

    </div>

    <div class="login-footer">
        Inversiones Hegiapesa S.A.C. · 2026
    </div>

</div>

</body>
</html>
