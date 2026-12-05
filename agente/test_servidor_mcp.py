import os
import unittest
from unittest.mock import Mock, patch

from configurar_tidb import (
    discover_sales_schema,
    qualify_username,
    quote_identifier,
)
from verificar_usuario_tidb import verificar_tablas
from servidor_mcp import (
    _opciones_tls_ventas,
    consultar_ventas,
    consultar_stock,
    generar_reporte,
    listar_inventario,
    productos_mayor_stock,
    productos_stock_bajo,
    reporte_por_categoria,
    resumen_inventario,
    resumir_ranking_ventas,
)


class DescubrirBaseVentasTests(unittest.TestCase):
    def test_selects_the_only_schema_with_all_required_tables(self):
        cursor = Mock()
        cursor.fetchall.return_value = [
            ("hegia", table, column)
            for table, columns in {
                "productos": ("id_producto", "nombre", "EstadoRegistro"),
                "pedidos": (
                    "id_pedido", "EstadoRegistro", "estado_pago", "estado",
                    "stock_reintegrado", "codigo_pedido",
                ),
                "detalle_pedido": (
                    "id_producto", "id_pedido", "EstadoRegistro", "cantidad",
                ),
                "inventario": (
                    "id_producto", "EstadoRegistro", "tipo_movimiento",
                    "observacion", "cantidad",
                ),
            }.items()
            for column in columns
        ] + [("otra", "productos", "id_producto")]

        self.assertEqual(discover_sales_schema(cursor), "hegia")

    def test_requires_an_unambiguous_schema(self):
        cursor = Mock()
        cursor.fetchall.return_value = [
            (schema, table, column)
            for schema in ("hegia", "hegia_backup")
            for table, columns in {
                "productos": ("id_producto", "nombre", "EstadoRegistro"),
                "pedidos": (
                    "id_pedido", "EstadoRegistro", "estado_pago", "estado",
                    "stock_reintegrado", "codigo_pedido",
                ),
                "detalle_pedido": (
                    "id_producto", "id_pedido", "EstadoRegistro", "cantidad",
                ),
                "inventario": (
                    "id_producto", "EstadoRegistro", "tipo_movimiento",
                    "observacion", "cantidad",
                ),
            }.items()
            for column in columns
        ]

        with self.assertRaisesRegex(RuntimeError, "varias bases"):
            discover_sales_schema(cursor)

    def test_quotes_schema_identifiers(self):
        self.assertEqual(quote_identifier("hegia`test"), "`hegia``test`")

    def test_tidb_usernames_include_the_cluster_prefix_and_fit_mysql_limit(self):
        usuario = qualify_username("bot_12345678")

        self.assertEqual(usuario, "2kdLVT819KLfGmg.bot_12345678")
        self.assertLessEqual(len(usuario), 32)


class VerificarTablasTests(unittest.TestCase):
    def test_consumes_each_result_before_querying_the_next_table(self):
        class Cursor:
            def __init__(self):
                self.result_pending = False
                self.queries = []

            def execute(self, query):
                if self.result_pending:
                    raise RuntimeError("Unread result found")
                self.result_pending = True
                self.queries.append(query)

            def fetchall(self):
                self.result_pending = False
                return []

        cursor = Cursor()
        verificar_tablas(cursor, "test_reparado")

        self.assertEqual(len(cursor.queries), 4)
        self.assertFalse(cursor.result_pending)


class OpcionesTlsVentasTests(unittest.TestCase):
    def test_remote_connection_requires_a_ca_certificate(self):
        with self.assertRaisesRegex(RuntimeError, "SALES_DB_SSL_CA"):
            _opciones_tls_ventas("gateway.example.tidbcloud.com", None)

    def test_ca_certificate_enables_certificate_and_identity_verification(self):
        self.assertEqual(
            _opciones_tls_ventas("gateway.example.tidbcloud.com", "C:\\ca.pem"),
            {
                "ssl_ca": "C:\\ca.pem",
                "ssl_verify_cert": True,
                "ssl_verify_identity": True,
            },
        )

    def test_local_development_connection_does_not_require_a_ca(self):
        self.assertEqual(_opciones_tls_ventas("127.0.0.1", None), {})

    def test_sales_query_uses_verified_tls_connection(self):
        variables = {
            "SALES_DB_HOST": "gateway.example.tidbcloud.com",
            "SALES_DB_PORT": "4000",
            "SALES_DB_USER": "read_only",
            "SALES_DB_PASSWORD": "test-password",
            "SALES_DB_NAME": "hegia_bd",
            "SALES_DB_SSL_CA": "C:\\ca.pem",
        }
        with patch.dict(os.environ, variables, clear=True):
            with patch("servidor_mcp.mysql.connector.connect") as connect:
                connect.return_value = Mock()
                connect.return_value.cursor.return_value.fetchall.return_value = []
                self.assertEqual(consultar_ventas("SELECT 1"), [])

        connect.assert_called_once_with(
            host="gateway.example.tidbcloud.com",
            port=4000,
            user="read_only",
            password="test-password",
            database="hegia_bd",
            charset="utf8mb4",
            connection_timeout=10,
            ssl_ca="C:\\ca.pem",
            ssl_verify_cert=True,
            ssl_verify_identity=True,
        )


class ConsultasInventarioTiDBTests(unittest.TestCase):
    def test_inventory_quantity_tools_use_tidb_not_local_mysql(self):
        consultas = (
            lambda: consultar_stock("Cemento"),
            productos_stock_bajo,
            resumen_inventario,
            listar_inventario,
            productos_mayor_stock,
            reporte_por_categoria,
            lambda: generar_reporte("stock_bajo"),
            lambda: generar_reporte("agotados"),
            lambda: generar_reporte("categorias"),
            lambda: generar_reporte("existencias"),
            lambda: generar_reporte("mayor_stock"),
            lambda: generar_reporte("general"),
        )

        for consulta in consultas:
            with self.subTest(consulta=consulta):
                with patch("servidor_mcp.consultar_tidb", return_value=[]) as tidb:
                    with patch("servidor_mcp.consultar") as local:
                        consulta()

                tidb.assert_called_once()
                local.assert_not_called()

    def test_listing_rejects_category_names_when_tidb_only_has_ids(self):
        with patch("servidor_mcp.consultar_tidb") as tidb:
            with self.assertRaisesRegex(ValueError, "ID de categoría"):
                listar_inventario(categoria="Construcción")

        tidb.assert_not_called()


class ResumirRankingVentasTests(unittest.TestCase):
    def test_includes_ties_and_zero_sale_products(self):
        resumen = resumir_ranking_ventas([
            {
                "criterio": "pedidos_pagados",
                "id_producto": 1,
                "producto": "Arena",
                "unidades": 8,
            },
            {
                "criterio": "pedidos_pagados",
                "id_producto": 2,
                "producto": "Bloque",
                "unidades": 0,
            },
            {
                "criterio": "pedidos_pagados",
                "id_producto": 3,
                "producto": "Cemento",
                "unidades": 8,
            },
            {
                "criterio": "pedidos_entregados",
                "id_producto": 1,
                "producto": "Arena",
                "unidades": 3,
            },
            {
                "criterio": "pedidos_entregados",
                "id_producto": 2,
                "producto": "Bloque",
                "unidades": 3,
            },
            {
                "criterio": "pedidos_entregados",
                "id_producto": 3,
                "producto": "Cemento",
                "unidades": 0,
            },
            {
                "criterio": "salidas_inventario",
                "id_producto": 1,
                "producto": "Arena",
                "unidades": 0,
            },
        ])

        self.assertEqual(len(resumen), 3)
        self.assertEqual(
            [producto["id_producto"] for producto in resumen[0]["mas_vendidos"]],
            [1, 3],
        )
        self.assertEqual(
            [producto["id_producto"] for producto in resumen[0]["menos_vendidos"]],
            [2],
        )
        self.assertEqual(
            [producto["id_producto"] for producto in resumen[1]["menos_vendidos"]],
            [3],
        )
        self.assertTrue(resumen[2]["sin_registros"])


if __name__ == "__main__":
    unittest.main()
