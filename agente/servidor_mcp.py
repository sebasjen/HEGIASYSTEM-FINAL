
import os
import sys
import mysql.connector
from typing import Optional

from pathlib import Path
from dotenv import load_dotenv
from mcp.server.fastmcp import FastMCP

load_dotenv(Path(__file__).parent / ".env")

mcp = FastMCP("HegiaStock-MCP")


# CONEXION A LA BASE DE DATOS
def consultar(sql, parametros=()):
    conexion = mysql.connector.connect(
        host=os.environ["DB_HOST"],
        port=int(os.environ["DB_PORT"]),
        user=os.environ["DB_USER"],
        password=os.environ["DB_PASSWORD"],
        database=os.environ["DB_NAME"],
        charset="utf8mb4",
        connection_timeout=10
    )

    cursor = conexion.cursor(dictionary=True)

    try:
        cursor.execute(sql, parametros)
        return cursor.fetchall()
    finally:
        cursor.close()
        conexion.close()


def consultar_tidb(sql, parametros=()):
    requeridas = (
        "SALES_DB_HOST",
        "SALES_DB_PORT",
        "SALES_DB_USER",
        "SALES_DB_NAME",
    )
    faltantes = [nombre for nombre in requeridas if not os.getenv(nombre)]
    if faltantes:
        raise RuntimeError(
            "Falta configurar la conexión de solo lectura a TiDB: "
            + ", ".join(faltantes)
        )

    host = os.environ["SALES_DB_HOST"]
    opciones_tls = _opciones_tls_ventas(
        host,
        os.getenv("SALES_DB_SSL_CA"),
    )

    conexion = mysql.connector.connect(
        host=host,
        port=int(os.environ["SALES_DB_PORT"]),
        user=os.environ["SALES_DB_USER"],
        password=os.getenv("SALES_DB_PASSWORD", ""),
        database=os.environ["SALES_DB_NAME"],
        charset="utf8mb4",
        connection_timeout=10,
        **opciones_tls,
    )

    cursor = conexion.cursor(dictionary=True)

    try:
        cursor.execute(sql, parametros)
        return cursor.fetchall()
    finally:
        cursor.close()
        conexion.close()


def consultar_ventas(sql, parametros=()):
    return consultar_tidb(sql, parametros)


def _opciones_tls_ventas(host: str, ca_cert: Optional[str]) -> dict[str, object]:
    if ca_cert:
        return {
            "ssl_ca": ca_cert,
            "ssl_verify_cert": True,
            "ssl_verify_identity": True,
        }

    if host.strip().lower() not in {"localhost", "127.0.0.1", "::1"}:
        raise RuntimeError(
            "Configura SALES_DB_SSL_CA para verificar el certificado TLS "
            "de la base de datos remota."
        )

    return {}


# HERRAMIENTA 1: CONSULTAR STOCK
@mcp.tool()
def consultar_stock(nombre: str) -> list[dict]:
    """Consulta el stock de TiDB por nombre o ID de producto."""

    print("[MCP] consultar_stock", file=sys.stderr)

    if not nombre.strip():
        return []

    return consultar_tidb(
        """
        SELECT id_producto, nombre AS producto, stock
        FROM productos
        WHERE EstadoRegistro = 1
          AND (nombre LIKE %s OR CAST(id_producto AS CHAR) = %s)
        LIMIT 10
        """,
        (f"%{nombre.strip()}%", nombre.strip())
    )


# HERRAMIENTA 2: CONSULTAR UBICACION
@mcp.tool()
def consultar_ubicacion(nombre: str) -> list[dict]:
    """Consulta el pasillo y estante de un producto."""

    print("[MCP] consultar_ubicacion", file=sys.stderr)

    if not nombre.strip():
        return []

    return consultar(
        """
        SELECT p.sku, p.nombre_comercial,
               u.numero_pasillo, u.codigo_estante
        FROM producto p
        LEFT JOIN ubicacion u
            ON p.id_producto = u.id_producto
        WHERE p.activo = 1
          AND (p.nombre_comercial LIKE %s OR p.sku = %s)
        LIMIT 10
        """,
        (f"%{nombre.strip()}%", nombre.strip())
    )


# HERRAMIENTA 3: STOCK BAJO
@mcp.tool()
def productos_stock_bajo(minimo: int = 5) -> list[dict]:
    """Lista productos activos con stock menor o igual
    al limite indicado, incluyendo productos agotados."""

    print("[MCP] productos_stock_bajo", file=sys.stderr)

    return consultar_tidb(
        """
        SELECT id_producto, nombre AS producto, stock
        FROM productos
        WHERE EstadoRegistro = 1
          AND stock <= %s
        ORDER BY stock ASC
        LIMIT 20
        """,
        (max(0, minimo),)
    )


# HERRAMIENTA 4: RESUMEN DEL INVENTARIO
@mcp.tool()
def resumen_inventario() -> list[dict]:
    """Devuelve el resumen general del inventario.
    Stock bajo significa tener entre 1 y 5 unidades."""

    print("[MCP] resumen_inventario", file=sys.stderr)

    return consultar_tidb(
        """
        SELECT
            COUNT(*) AS total_productos,
            COALESCE(SUM(CASE WHEN EstadoRegistro = 1
                THEN stock ELSE 0 END), 0) AS existencias_totales,
            COUNT(DISTINCT CASE WHEN EstadoRegistro = 1
                THEN id_categoria END) AS categorias,
            COUNT(CASE WHEN EstadoRegistro = 1
                THEN 1 END) AS productos_activos,
            COUNT(CASE WHEN EstadoRegistro = 1
                AND stock > 0
                THEN 1 END) AS disponibles,
            COUNT(CASE WHEN EstadoRegistro = 1
                AND stock = 0
                THEN 1 END) AS agotados,
            COUNT(CASE WHEN EstadoRegistro = 1
                AND stock BETWEEN 1 AND 5
                THEN 1 END) AS stock_bajo
        FROM productos
        """
    )


@mcp.tool()
def listar_inventario(
    limite: int = 100,
    categoria: Optional[str] = None,
    estado: Optional[str] = None,
    busqueda: Optional[str] = None,
) -> list[dict]:
    """Lista productos activos de TiDB con ID, categoría, stock y unidad.
    Filtra por ID de categoría, estado o nombre/ID de producto."""

    print("[MCP] listar_inventario", file=sys.stderr)

    filtros = ["EstadoRegistro = 1"]
    parametros = []

    if categoria and categoria.strip():
        try:
            categoria_id = int(categoria.strip())
        except ValueError as error:
            raise ValueError(
                "TiDB solo dispone del ID de categoría; proporciona un ID "
                "numérico o deja el filtro vacío."
            ) from error
        filtros.append("id_categoria = %s")
        parametros.append(categoria_id)

    if busqueda and busqueda.strip():
        filtros.append("(nombre LIKE %s OR CAST(id_producto AS CHAR) = %s)")
        termino = f"%{busqueda.strip()}%"
        parametros.extend([termino, busqueda.strip()])

    estados = {
        "disponible": "stock > 5",
        "bajo": "stock BETWEEN 1 AND 5",
        "agotado": "stock = 0",
    }
    if estado:
        filtro_estado = estados.get(estado.strip().lower())
        if filtro_estado:
            filtros.append(filtro_estado)

    return consultar_tidb(
        f"""
        SELECT id_producto,
               nombre AS producto,
               id_categoria,
               stock,
               unidad_medida,
               stock_minimo
        FROM productos
        WHERE {" AND ".join(filtros)}
        ORDER BY stock DESC, nombre ASC
        LIMIT %s
        """,
        (*parametros, max(1, min(limite, 500)))
    )


@mcp.tool()
def productos_mayor_stock(limite: int = 10) -> list[dict]:
    """Muestra los productos con más existencias, ordenados de mayor a menor."""

    print("[MCP] productos_mayor_stock", file=sys.stderr)

    return consultar_tidb(
        """
        SELECT id_producto, nombre AS producto, stock
        FROM productos
        WHERE EstadoRegistro = 1
        ORDER BY stock DESC, nombre ASC
        LIMIT %s
        """,
        (max(1, min(limite, 100)),)
    )


def resumir_ranking_ventas(registros: list[dict]) -> list[dict]:
    criterios = {
        "pedidos_pagados": "pedidos pagados y no cancelados",
        "pedidos_entregados": "pedidos entregados y pagados",
        "salidas_inventario": "salidas de inventario registradas",
    }
    productos_por_criterio = {criterio: [] for criterio in criterios}

    for registro in registros:
        criterio = registro["criterio"]
        if criterio in productos_por_criterio:
            productos_por_criterio[criterio].append({
                "id_producto": int(registro["id_producto"]),
                "producto": registro["producto"],
                "unidades": int(registro["unidades"]),
            })

    resumen = []
    for criterio, descripcion in criterios.items():
        productos = sorted(
            productos_por_criterio[criterio],
            key=lambda producto: (producto["producto"], producto["id_producto"])
        )
        if not productos:
            resumen.append({
                "criterio": descripcion,
                "sin_registros": True,
            })
            continue

        mayor = max(producto["unidades"] for producto in productos)
        if mayor == 0:
            resumen.append({
                "criterio": descripcion,
                "sin_registros": True,
            })
            continue

        menor = min(producto["unidades"] for producto in productos)
        resumen.append({
            "criterio": descripcion,
            "sin_registros": False,
            "mas_vendidos": [
                producto for producto in productos
                if producto["unidades"] == mayor
            ],
            "menos_vendidos": [
                producto for producto in productos
                if producto["unidades"] == menor
            ],
        })

    return resumen


@mcp.tool()
def resumen_mas_menos_vendidos() -> list[dict]:
    """Compara los productos con más y menos unidades en pedidos pagados,
    pedidos entregados y salidas registradas de inventario."""

    print("[MCP] resumen_mas_menos_vendidos", file=sys.stderr)

    registros = consultar_ventas(
        """
        SELECT 'pedidos_pagados' AS criterio,
               producto.id_producto,
               producto.nombre AS producto,
               COALESCE(SUM(
                   CASE WHEN pedido.id_pedido IS NOT NULL
                       THEN detalle.cantidad ELSE 0 END
               ), 0) AS unidades
        FROM productos AS producto
        LEFT JOIN detalle_pedido AS detalle
          ON detalle.id_producto = producto.id_producto
         AND detalle.EstadoRegistro = 1
        LEFT JOIN pedidos AS pedido
          ON pedido.id_pedido = detalle.id_pedido
         AND pedido.EstadoRegistro = 1
         AND pedido.estado_pago = 'verificado'
         AND pedido.estado <> 'cancelado'
         AND pedido.stock_reintegrado = 0
        WHERE producto.EstadoRegistro = 1
        GROUP BY producto.id_producto, producto.nombre

        UNION ALL

        SELECT 'pedidos_entregados' AS criterio,
               producto.id_producto,
               producto.nombre AS producto,
               COALESCE(SUM(
                   CASE WHEN pedido.id_pedido IS NOT NULL
                       THEN detalle.cantidad ELSE 0 END
               ), 0) AS unidades
        FROM productos AS producto
        LEFT JOIN detalle_pedido AS detalle
          ON detalle.id_producto = producto.id_producto
         AND detalle.EstadoRegistro = 1
        LEFT JOIN pedidos AS pedido
          ON pedido.id_pedido = detalle.id_pedido
         AND pedido.EstadoRegistro = 1
         AND pedido.estado = 'entregado'
         AND pedido.estado_pago = 'verificado'
         AND pedido.stock_reintegrado = 0
        WHERE producto.EstadoRegistro = 1
        GROUP BY producto.id_producto, producto.nombre

        UNION ALL

        SELECT 'salidas_inventario' AS criterio,
               producto.id_producto,
               producto.nombre AS producto,
               COALESCE(SUM(movimiento.cantidad), 0) AS unidades
        FROM productos AS producto
        LEFT JOIN (
            SELECT movimiento.id_producto, movimiento.cantidad
            FROM inventario AS movimiento
            WHERE movimiento.EstadoRegistro = 1
              AND movimiento.tipo_movimiento = 'salida'
              AND NOT EXISTS (
                  SELECT 1
                  FROM pedidos AS pedido_cancelado
                  WHERE pedido_cancelado.EstadoRegistro = 1
                    AND pedido_cancelado.estado = 'cancelado'
                    AND pedido_cancelado.stock_reintegrado = 1
                    AND movimiento.observacion =
                        CONCAT(
                            'Reserva de pedido ',
                            pedido_cancelado.codigo_pedido
                        )
              )
        ) AS movimiento
          ON movimiento.id_producto = producto.id_producto
        WHERE producto.EstadoRegistro = 1
        GROUP BY producto.id_producto, producto.nombre
        """
    )

    return resumir_ranking_ventas(registros)


@mcp.tool()
def reporte_por_categoria() -> list[dict]:
    """Genera datos agregados por ID de categoría para reportes y gráficos:
    número de productos, existencias totales, agotados y stock bajo."""

    print("[MCP] reporte_por_categoria", file=sys.stderr)

    return consultar_tidb(
        """
        SELECT id_categoria,
               COUNT(*) AS total_productos,
               COALESCE(SUM(stock), 0) AS existencias_totales,
               SUM(CASE WHEN stock = 0 THEN 1 ELSE 0 END) AS agotados,
               SUM(CASE WHEN stock BETWEEN 1 AND 5 THEN 1 ELSE 0 END) AS stock_bajo
        FROM productos
        WHERE EstadoRegistro = 1
        GROUP BY id_categoria
        ORDER BY existencias_totales DESC, id_categoria ASC
        """
    )


@mcp.tool()
def generar_reporte(tipo: str = "general") -> list[dict]:
    """Genera datos de reporte según el tipo: general, stock_bajo,
    agotados, categorias o existencias."""

    print("[MCP] generar_reporte", file=sys.stderr)

    tipo_normalizado = tipo.strip().lower()

    if tipo_normalizado in ("stock_bajo", "bajo"):
        return consultar_tidb(
            """
            SELECT id_producto, nombre AS producto, stock
            FROM productos
            WHERE EstadoRegistro = 1
              AND stock BETWEEN 1 AND 5
            ORDER BY stock ASC, nombre ASC
            """
        )

    if tipo_normalizado in ("agotados", "agotado"):
        return consultar_tidb(
            """
            SELECT id_producto, nombre AS producto, stock
            FROM productos
            WHERE EstadoRegistro = 1
              AND stock = 0
            ORDER BY nombre ASC
            """
        )

    if tipo_normalizado in ("categorias", "categoria"):
        return reporte_por_categoria()

    if tipo_normalizado in ("existencias", "productos", "inventario"):
        return listar_inventario(500)

    if tipo_normalizado in ("mayor_stock", "mas_stock", "top"):
        return productos_mayor_stock(10)

    return consultar_tidb(
        """
        SELECT
            COUNT(*) AS total_productos,
            COALESCE(SUM(stock), 0) AS existencias_totales,
            SUM(CASE WHEN stock = 0 THEN 1 ELSE 0 END) AS agotados,
            SUM(CASE WHEN stock BETWEEN 1 AND 5 THEN 1 ELSE 0 END) AS stock_bajo,
            SUM(CASE WHEN stock > 5 THEN 1 ELSE 0 END) AS disponibles
        FROM productos
        WHERE EstadoRegistro = 1
        """
    )


# INICIAR EL SERVIDOR MCP
if __name__ == "__main__":
    mcp.run(transport="stdio")
