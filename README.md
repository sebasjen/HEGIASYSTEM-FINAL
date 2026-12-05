
# HegiaStock - HegiaBot

## Descripción del proyecto

HegiaStock es un sistema de gestión y consulta de inventario
orientado a Inversiones Hegiapesa S.A.C.

HegiaBot es un asistente de inteligencia artificial integrado
en el sistema web que permite consultar información del
inventario mediante preguntas en lenguaje natural.

Proyecto académico de Inteligencia Artificial.
Universidad Nacional de Cañete.
Escuela Profesional de Ingeniería de Sistemas.

## Funcionalidades

- Inicio de sesión de usuarios.
- Panel de control del inventario.
- Consulta de stock disponible.
- Consulta de ubicación física de productos.
- Identificación de productos con stock bajo.
- Resumen general del inventario.
- Fotografías locales para los productos de demostración.
- Asistente conversacional integrado.
- Conversaciones con contexto por sesión.

## Tecnologías utilizadas

- Laravel y PHP 8.2.
- Python 3.11.
- FastAPI y Uvicorn.
- Google Gemini API.
- Model Context Protocol (MCP).
- MySQL mediante XAMPP.
- HTML, CSS y JavaScript.

## Arquitectura

Usuario -> Interfaz Laravel -> FastAPI -> Gemini
-> Servidor MCP -> TiDB Cloud (stock y ventas).

Las ubicaciones físicas todavía se consultan en la base
MySQL local; TiDB Cloud aún no contiene esos datos.

## Herramientas MCP

| Herramienta | Función |
|---|---|
| consultar_stock | Consultar existencias actuales en TiDB |
| consultar_ubicacion | Consultar pasillo y estante en MySQL local |
| productos_stock_bajo | Identificar productos con pocas existencias en TiDB |
| resumen_inventario | Obtener indicadores de inventario de TiDB |

## Requisitos

- Git.
- Python 3.11.
- PHP 8.2 o compatible.
- Composer.
- XAMPP con MySQL.
- Una clave API de Google Gemini.

## Instalación

### 1. Clonar el repositorio

    git clone https://github.com/sebasjen/bodegafinal.git
    cd bodegafinal

### 2. Base de datos

Iniciar MySQL desde XAMPP.

Importar database/schema.sql para crear la estructura.

Importar database/datos_demo.sql para cargar los datos
de demostración.

La configuración local utiliza la base hegiastock
y el puerto MySQL 3306 (puerto predeterminado de XAMPP).

Crear un usuario de base de datos exclusivo para el
agente, con permisos SELECT sobre las tablas producto
y ubicacion.

Configurar una cuenta de acceso a la aplicación web
con una contraseña almacenada mediante bcrypt.

### 3. Configurar el agente Python

    cd agente
    python -m venv .venv
    .\.venv\Scripts\Activate.ps1
    python -m pip install -r requirements.txt
    Copy-Item .env.example .env

Completar las credenciales de MySQL y Gemini en el
archivo agente/.env.

Para consultar stock y rankings de ventas, configurar
SALES_DB_HOST, SALES_DB_PORT, SALES_DB_USER,
SALES_DB_PASSWORD y SALES_DB_NAME para la base de TiDB
que contiene las tablas de productos y ventas. Usar una cuenta de solo lectura
con SELECT únicamente en productos, pedidos,
detalle_pedido e inventario. Los informes distinguen
pedidos pagados, entregados y salidas de inventario;
las salidas no se presentan como ventas confirmadas.

Para conectar el agente local con TiDB Cloud, configura
esas variables en `agente/.env` con los datos que muestra
la opción **Connect** de TiDB Cloud y asigna
`SALES_DB_SSL_CA` a la ruta del certificado raíz TLS.
Descarga el certificado indicado por TiDB Cloud para tu
tipo de clúster (por ejemplo, ISRG Root X1 para Starter
o Essential, o el certificado CA del clúster Dedicated).
El agente verifica el certificado y el
nombre del host antes de consultar una base de datos
remota. Añade a la lista de acceso de TiDB únicamente la
IP pública actual de tu computadora y usa un usuario que
solo tenga permisos `SELECT` sobre esas cuatro tablas.
No compartas ni publiques el archivo `agente/.env`.

El script `agente/configurar_tidb.py` puede crear la cuenta
de solo lectura y completar esas variables automáticamente.
Desde una terminal de VS Code, ejecuta `python configurar_tidb.py`
en la carpeta `agente`. El script solicita la contraseña root
sin mostrarla, detecta la base y valida los permisos antes de
guardar credenciales de agente en `agente/.env`.

Si la cuenta root no está disponible, un usuario conectado al
SQL Editor con los permisos `CREATE USER` y `GRANT OPTION` puede
crear una cuenta separada con permisos `SELECT` limitados a las
cuatro tablas de ventas. Después, `python verificar_usuario_tidb.py`
comprueba la conexión TLS y guarda sus credenciales en `agente/.env`.
Usa una contraseña única para esa cuenta y no la reutilices.

El panel y el agente deben estar ejecutándose localmente
para esta prueba. La dirección `127.0.0.1:8001` solo
funciona desde tu computadora; todavía no conecta el
agente a la página pública de Vercel.

### 4. Ejecutar el agente

    python -m uvicorn agente:app --host 127.0.0.1 --port 8001

Documentación de la API:

http://127.0.0.1:8001/docs

### 5. Configurar Laravel

Abrir una segunda terminal desde la raíz del proyecto.

    cd web
    composer install
    Copy-Item .env.example .env
    php artisan key:generate

Configurar las variables de conexión a MySQL:

    DB_CONNECTION=mysql
    DB_HOST=127.0.0.1
    DB_PORT=3306
    DB_DATABASE=hegiastock
    SESSION_DRIVER=file
    CACHE_STORE=file

Completar DB_USERNAME y DB_PASSWORD con las
credenciales locales correspondientes.

### 6. Ejecutar la aplicación web

    php -S 127.0.0.1:8000 -t public

Ingresar desde el navegador:

http://127.0.0.1:8000

Mantener el agente Python y Laravel ejecutándose
simultáneamente.

## Ejemplos de preguntas

- ¿Cuánto cemento tenemos?
- ¿Dónde está ubicado el taladro eléctrico?
- ¿Qué productos tienen stock bajo?
- Dame un resumen del inventario.
- ¿Y dónde está ubicado?

## Seguridad

- Credenciales almacenadas en archivos .env.
- Archivos privados excluidos mediante .gitignore.
- Usuario de base de datos de solo lectura para el agente.
- Consultas SQL parametrizadas.
- Acceso al chat mediante autenticación.
- Protección CSRF.
- Validación de mensajes.
- Restricción de preguntas fuera del contexto del inventario.
- El asistente no puede modificar las existencias.

## Datos de demostración

La base de datos contiene 20 productos de demostración
con información de existencias y ubicaciones físicas.

## Documentación

La carpeta docs contiene la documentación académica,
la ficha del asistente y los casos de prueba.

Las fuentes y licencias de las fotografías están en
web/public/images/products/CREDITS.txt.

## Finalidad

Demostrar la integración de inteligencia artificial
generativa y herramientas MCP con una aplicación web
y una base de datos relacional.
