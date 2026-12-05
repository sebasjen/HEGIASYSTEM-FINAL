import getpass

import mysql.connector

from configurar_tidb import (
    CA_CERT,
    ENV_FILE,
    REQUIRED_COLUMNS,
    TIDB_HOST,
    TIDB_PORT,
    _guardar_configuracion,
    _connect,
    qualify_username,
    quote_identifier,
)

DATABASE = "test_reparado"
USERNAME = qualify_username("agent_ro")


def verificar_tablas(cursor, database: str) -> None:
    for table, columns in REQUIRED_COLUMNS.items():
        selected_columns = ", ".join(
            quote_identifier(column) for column in sorted(columns)
        )
        cursor.execute(
            f"SELECT {selected_columns} "
            f"FROM {quote_identifier(database)}."
            f"{quote_identifier(table)} LIMIT 0"
        )
        cursor.fetchall()


def configurar() -> None:
    if not CA_CERT.is_file():
        raise FileNotFoundError(f"No se encontró el certificado CA: {CA_CERT}")

    print(f"Clúster: {TIDB_HOST}:{TIDB_PORT}")
    print(f"Base de ventas: {DATABASE}; usuario: {USERNAME}")
    password = getpass.getpass("Contraseña del usuario agent_ro: ")
    if not password:
        raise ValueError("La contraseña no puede estar vacía.")

    connection = _connect(USERNAME, password, DATABASE)
    cursor = connection.cursor()
    try:
        verificar_tablas(cursor, DATABASE)
    finally:
        cursor.close()
        connection.close()

    _guardar_configuracion({
        "SALES_DB_HOST": TIDB_HOST,
        "SALES_DB_PORT": str(TIDB_PORT),
        "SALES_DB_USER": USERNAME,
        "SALES_DB_PASSWORD": password,
        "SALES_DB_NAME": DATABASE,
        "SALES_DB_SSL_CA": str(CA_CERT),
    })
    print("Conexión de solo lectura verificada y guardada en agente/.env.")


if __name__ == "__main__":
    try:
        configurar()
    except mysql.connector.Error as error:
        print(
            "TiDB rechazó la conexión o las consultas; no se guardó "
            f"la configuración. Código: {error.errno}; "
            f"estado: {error.sqlstate}; detalle: {error.msg}"
        )
        input("Pulsa Enter para cerrar esta tarea.")
        raise SystemExit(1) from None
    except (FileNotFoundError, RuntimeError, ValueError, OSError) as error:
        print(f"No se pudo completar la configuración: {error}")
        input("Pulsa Enter para cerrar esta tarea.")
        raise SystemExit(1) from None
