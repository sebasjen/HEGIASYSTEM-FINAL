import getpass
import os
import secrets
import tempfile
from pathlib import Path

import mysql.connector
from dotenv import set_key

TIDB_HOST = "gateway01.us-east-1.prod.aws.tidbcloud.com"
TIDB_PORT = 4000
TIDB_USER_PREFIX = "2kdLVT819KLfGmg"
REQUIRED_COLUMNS = {
    "productos": {"id_producto", "nombre", "EstadoRegistro"},
    "pedidos": {
        "id_pedido", "EstadoRegistro", "estado_pago", "estado",
        "stock_reintegrado", "codigo_pedido",
    },
    "detalle_pedido": {
        "id_producto", "id_pedido", "EstadoRegistro", "cantidad",
    },
    "inventario": {
        "id_producto", "EstadoRegistro", "tipo_movimiento",
        "observacion", "cantidad",
    },
}
TABLES = tuple(REQUIRED_COLUMNS)
CA_CERT = Path.home() / "Downloads" / "isrgrootx1.pem"
ENV_FILE = Path(__file__).with_name(".env")


def quote_identifier(value: str) -> str:
    return "`" + value.replace("`", "``") + "`"


def qualify_username(username: str) -> str:
    qualified = f"{TIDB_USER_PREFIX}.{username}"
    if len(qualified) > 32:
        raise ValueError("El nombre de usuario de TiDB supera 32 caracteres.")
    return qualified


def discover_sales_schema(cursor) -> str:
    cursor.execute(
        """
        SELECT TABLE_SCHEMA, TABLE_NAME, COLUMN_NAME
        FROM information_schema.COLUMNS
        WHERE LOWER(TABLE_NAME) IN (
            'productos', 'pedidos', 'detalle_pedido', 'inventario'
        )
          AND TABLE_SCHEMA NOT IN (
              'information_schema', 'mysql', 'performance_schema', 'sys'
          )
        """
    )

    columns_by_schema = {}
    for schema, table, column in cursor.fetchall():
        columns_by_schema.setdefault(schema, {}).setdefault(
            table.lower(), set()
        ).add(column.lower())

    candidates = [
        schema for schema, tables in columns_by_schema.items()
        if all(
            {column.lower() for column in required}.issubset(
                tables.get(table, set())
            )
            for table, required in REQUIRED_COLUMNS.items()
        )
    ]

    if not candidates:
        raise RuntimeError(
            "No se encontró una base con las tablas y columnas que requiere "
            "el agente de ventas."
        )
    if len(candidates) > 1:
        raise RuntimeError(
            "Hay varias bases con las tablas de ventas; no se eligió ninguna."
        )

    return candidates[0]


def _connect(user: str, password: str, database: str | None = None):
    options = {
        "host": TIDB_HOST,
        "port": TIDB_PORT,
        "user": user,
        "password": password,
        "charset": "utf8mb4",
        "connection_timeout": 10,
        "ssl_ca": str(CA_CERT),
        "ssl_verify_cert": True,
        "ssl_verify_identity": True,
    }
    if database:
        options["database"] = database
    return mysql.connector.connect(**options)


def _guardar_configuracion(configuracion: dict[str, str]) -> None:
    ENV_FILE.parent.mkdir(parents=True, exist_ok=True)
    with tempfile.NamedTemporaryFile(
        mode="w",
        encoding="utf-8",
        dir=ENV_FILE.parent,
        delete=False,
    ) as archivo_temporal:
        ruta_temporal = Path(archivo_temporal.name)

    try:
        if ENV_FILE.is_file():
            ruta_temporal.write_text(ENV_FILE.read_text(encoding="utf-8"), encoding="utf-8")
        for clave, valor in configuracion.items():
            set_key(str(ruta_temporal), clave, valor)
        os.replace(ruta_temporal, ENV_FILE)
    finally:
        ruta_temporal.unlink(missing_ok=True)


def configurar() -> None:
    if not CA_CERT.is_file():
        raise FileNotFoundError(
            f"No se encontró el certificado CA esperado: {CA_CERT}"
        )

    usuario_root = qualify_username("root")
    print(f"Clúster: {TIDB_HOST}:{TIDB_PORT}; usuario: {usuario_root}")
    password_root = getpass.getpass("Contraseña root nueva de TiDB: ")
    if not password_root:
        raise ValueError("La contraseña root no puede estar vacía.")

    conexion_root = _connect(usuario_root, password_root)
    cursor_root = conexion_root.cursor()
    usuario_calificado = qualify_username("bot_" + secrets.token_hex(4))
    password_agente = secrets.token_hex(32)
    creado = False

    try:
        base_datos = discover_sales_schema(cursor_root)
        nombre_citado = quote_identifier(base_datos)
        usuario_citado = f"'{usuario_calificado}'@'%'"
        cursor_root.execute(
            f"CREATE USER {usuario_citado} IDENTIFIED BY '{password_agente}'"
        )
        creado = True

        for tabla in TABLES:
            cursor_root.execute(
                f"GRANT SELECT ON {nombre_citado}.{quote_identifier(tabla)} "
                f"TO {usuario_citado}"
            )

        conexion_agente = _connect(
            usuario_calificado,
            password_agente,
            base_datos,
        )
        try:
            cursor_agente = conexion_agente.cursor()
            try:
                for tabla in TABLES:
                    cursor_agente.execute(
                        f"SELECT 1 FROM {nombre_citado}."
                        f"{quote_identifier(tabla)} LIMIT 0"
                    )
            finally:
                cursor_agente.close()
        finally:
            conexion_agente.close()

        configuracion = {
            "SALES_DB_HOST": TIDB_HOST,
            "SALES_DB_PORT": str(TIDB_PORT),
            "SALES_DB_USER": usuario_calificado,
            "SALES_DB_PASSWORD": password_agente,
            "SALES_DB_NAME": base_datos,
            "SALES_DB_SSL_CA": str(CA_CERT),
        }
        _guardar_configuracion(configuracion)

        print("Cuenta de solo lectura creada y verificada.")
        print("La configuración quedó guardada en agente/.env.")
    except Exception:
        if creado:
            cursor_root.execute(f"DROP USER IF EXISTS {usuario_citado}")
        raise
    finally:
        cursor_root.close()
        conexion_root.close()


if __name__ == "__main__":
    try:
        configurar()
    except mysql.connector.Error as error:
        print(
            "Error de TiDB; no se guardó la configuración. "
            f"Código: {error.errno}; estado: {error.sqlstate}; "
            f"detalle: {error.msg}"
        )
        input("Pulsa Enter para cerrar esta tarea.")
        raise SystemExit(1) from None
    except (FileNotFoundError, RuntimeError, ValueError, OSError) as error:
        print(f"No se pudo completar la configuración: {error}")
        input("Pulsa Enter para cerrar esta tarea.")
        raise SystemExit(1) from None
