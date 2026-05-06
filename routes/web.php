<?php

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\CategoriasController;
use App\Controllers\ProductosController;
use App\Controllers\ClientesController;
use App\Controllers\VentasController;
use App\Controllers\PagosController;
use App\Controllers\CortesController;
use App\Controllers\GastosController;
use App\Controllers\UsuariosController;
use App\Controllers\RolesController;
use App\Controllers\ReportesController;
use App\Controllers\IngredientesController;
use App\Controllers\RecetasController;
use App\Controllers\MesasController;
use App\Controllers\DireccionesController;
use App\Controllers\ImpresionController;
use App\Controllers\ComandasController;
use App\Controllers\PromocionesController;
use App\Controllers\InventarioOperacionesController;

/** @var \App\Core\Router $router */

// Auth
$router->addRoute('POST', '/auth/login', [AuthController::class, 'login']);

// Categorias
$router->addRoute('GET',   '/categorias',              [CategoriasController::class, 'index']);
$router->addRoute('GET',   '/categorias/{id}',         [CategoriasController::class, 'show']);
$router->addRoute('POST',  '/categorias',              [CategoriasController::class, 'store']);
$router->addRoute('PUT',   '/categorias/{id}',         [CategoriasController::class, 'update']);
$router->addRoute('PATCH', '/categorias/{id}/toggle',  [CategoriasController::class, 'toggle']);

// Productos
$router->addRoute('GET',    '/productos',              [ProductosController::class, 'index']);
$router->addRoute('GET',    '/productos/{id}',         [ProductosController::class, 'show']);
$router->addRoute('POST',   '/productos',              [ProductosController::class, 'store']);
$router->addRoute('PUT',    '/productos/{id}',         [ProductosController::class, 'update']);
$router->addRoute('DELETE', '/productos/{id}',         [ProductosController::class, 'destroy']);
$router->addRoute('PATCH',  '/productos/{id}/toggle',  [ProductosController::class, 'toggle']);
$router->addRoute('GET',    '/productos/{id}/componentes', [ProductosController::class, 'getPaqueteComponentes']);
$router->addRoute('PUT',    '/productos/{id}/componentes', [ProductosController::class, 'syncPaqueteComponentes']);
$router->addRoute('GET',    '/productos/{id}/imagen', [ProductosController::class, 'getImagen']);
$router->addRoute('PUT',    '/productos/{id}/imagen', [ProductosController::class, 'upsertImagen']);
$router->addRoute('DELETE', '/productos/{id}/imagen', [ProductosController::class, 'deleteImagen']);

// Clientes
$router->addRoute('GET',   '/clientes',               [ClientesController::class, 'index']);
$router->addRoute('GET',   '/clientes/{id}',          [ClientesController::class, 'show']);
$router->addRoute('POST',  '/clientes',               [ClientesController::class, 'store']);
$router->addRoute('PUT',   '/clientes/{id}',          [ClientesController::class, 'update']);
$router->addRoute('PATCH', '/clientes/{id}/toggle',   [ClientesController::class, 'toggle']);

// Direcciones de cliente
$router->addRoute('GET',   '/clientes/direcciones/buscar',      [DireccionesController::class, 'buscarPorTelefono']);
$router->addRoute('GET',   '/clientes/{id}/direcciones',        [DireccionesController::class, 'indexByCliente']);
$router->addRoute('POST',  '/clientes/{id}/direcciones',        [DireccionesController::class, 'storeByCliente']);
$router->addRoute('PATCH', '/direcciones/{id}/principal',       [DireccionesController::class, 'marcarPrincipal']);

// Mesas
$router->addRoute('GET',   '/mesas',                            [MesasController::class, 'index']);
$router->addRoute('GET',   '/mesas/{codigo}',                   [MesasController::class, 'show']);
$router->addRoute('POST',  '/mesas',                            [MesasController::class, 'store']);
$router->addRoute('PATCH', '/mesas/{codigo}/liberar',           [MesasController::class, 'liberar']);

// Ventas
$router->addRoute('GET',    '/ventas',                          [VentasController::class, 'index']);
$router->addRoute('GET',    '/ventas/{id}',                    [VentasController::class, 'show']);
$router->addRoute('POST',   '/ventas',                          [VentasController::class, 'store']);
$router->addRoute('POST',   '/ventas/{id}/detalle',             [VentasController::class, 'addDetalle']);
$router->addRoute('DELETE', '/ventas/{id}/detalle/{detalleId}', [VentasController::class, 'removeDetalle']);
$router->addRoute('PATCH',  '/ventas/{id}/cancelar',            [VentasController::class, 'cancelar']);
$router->addRoute('PATCH',  '/ventas/{id}/mesa',                [VentasController::class, 'cambiarMesa']);
$router->addRoute('PATCH',  '/ventas/{id}/reabrir',             [VentasController::class, 'reabrirMesa']);

// Pagos
$router->addRoute('GET',  '/ventas/{id}/pagos', [PagosController::class, 'index']);
$router->addRoute('POST', '/ventas/{id}/pagos', [PagosController::class, 'store']);

// Cortes de caja
$router->addRoute('GET',   '/cortes',              [CortesController::class, 'index']);
$router->addRoute('GET',   '/cortes/{id}',         [CortesController::class, 'show']);
$router->addRoute('POST',  '/cortes',              [CortesController::class, 'store']);
$router->addRoute('PATCH', '/cortes/{id}/cerrar',  [CortesController::class, 'cerrar']);

// Gastos
$router->addRoute('GET',    '/gastos',      [GastosController::class, 'index']);
$router->addRoute('POST',   '/gastos',      [GastosController::class, 'store']);
$router->addRoute('DELETE', '/gastos/{id}', [GastosController::class, 'destroy']);

// Usuarios
$router->addRoute('GET',   '/usuarios',                  [UsuariosController::class, 'index']);
$router->addRoute('GET',   '/usuarios/{id}',             [UsuariosController::class, 'show']);
$router->addRoute('POST',  '/usuarios',                  [UsuariosController::class, 'store']);
$router->addRoute('PUT',   '/usuarios/{id}',             [UsuariosController::class, 'update']);
$router->addRoute('PATCH', '/usuarios/{id}/toggle',      [UsuariosController::class, 'toggle']);
$router->addRoute('PATCH', '/usuarios/{id}/password',    [UsuariosController::class, 'changePassword']);

// Roles y permisos
$router->addRoute('GET',  '/roles',                    [RolesController::class, 'index']);
$router->addRoute('POST', '/roles',                    [RolesController::class, 'store']);
$router->addRoute('POST', '/roles/{id}/permisos',      [RolesController::class, 'assignPermissions']);
$router->addRoute('GET',  '/permisos',                 [RolesController::class, 'permissions']);

// Reportes
$router->addRoute('GET', '/reportes/ventas',    [ReportesController::class, 'ventas']);
$router->addRoute('GET', '/reportes/cortes',    [ReportesController::class, 'cortes']);
$router->addRoute('GET', '/reportes/productos', [ReportesController::class, 'productos']);

// Impresion y comandas
$router->addRoute('GET',   '/impresion/config',                 [ImpresionController::class, 'getConfig']);
$router->addRoute('PUT',   '/impresion/config',                 [ImpresionController::class, 'updateConfig']);
$router->addRoute('GET',   '/categorias/impresion',             [ImpresionController::class, 'listCategoriaImpresion']);
$router->addRoute('PUT',   '/categorias/{id}/impresion',        [ImpresionController::class, 'updateCategoriaImpresion']);
$router->addRoute('GET',   '/impresion/comanda/ventas/{id}',           [ComandasController::class, 'comandaByVenta']);
$router->addRoute('GET',   '/impresion/cuenta/ventas/{id}',            [ComandasController::class, 'cuentaByVenta']);
$router->addRoute('GET',   '/impresion/nota-venta-final/ventas/{id}',  [ComandasController::class, 'notaVentaFinalByVenta']);
$router->addRoute('GET',   '/impresion/corte/{id}',                    [ComandasController::class, 'corteCaja']);
$router->addRoute('GET',   '/impresion/acuse-cancelacion/ventas/{id}', [ComandasController::class, 'acuseCancelacionByVenta']);

// Promociones (descuentos y cupones)
$router->addRoute('GET',   '/promociones/descuentos',                 [PromocionesController::class, 'descuentos']);
$router->addRoute('POST',  '/promociones/descuentos',                 [PromocionesController::class, 'crearDescuento']);
$router->addRoute('PUT',   '/promociones/descuentos/{id}',            [PromocionesController::class, 'actualizarDescuento']);
$router->addRoute('GET',   '/promociones/cupones',                    [PromocionesController::class, 'cupones']);
$router->addRoute('POST',  '/promociones/cupones',                    [PromocionesController::class, 'crearCupon']);
$router->addRoute('PUT',   '/promociones/cupones/{id}',               [PromocionesController::class, 'actualizarCupon']);
$router->addRoute('POST',  '/ventas/{id}/descuentos/aplicar',         [PromocionesController::class, 'aplicarDescuentoVenta']);
$router->addRoute('POST',  '/ventas/{id}/cupones/aplicar',            [PromocionesController::class, 'aplicarCuponVenta']);
$router->addRoute('DELETE','/ventas/{id}/promocion',                  [PromocionesController::class, 'limpiarPromocionVenta']);

// Inventario e ingredientes
$router->addRoute('GET',   '/ingredientes',                          [IngredientesController::class, 'index']);
$router->addRoute('GET',   '/ingredientes/{id}',                     [IngredientesController::class, 'show']);
$router->addRoute('POST',  '/ingredientes',                          [IngredientesController::class, 'store']);
$router->addRoute('PUT',   '/ingredientes/{id}',                     [IngredientesController::class, 'update']);
$router->addRoute('PATCH', '/ingredientes/{id}/toggle',              [IngredientesController::class, 'toggle']);
$router->addRoute('GET',   '/ingredientes/{id}/movimientos',         [IngredientesController::class, 'movimientos']);
$router->addRoute('POST',  '/ingredientes/{id}/movimientos',         [IngredientesController::class, 'registrarMovimiento']);

// Dotaciones y mermas sobre inventario de ingredientes
$router->addRoute('GET',    '/inventario/dotaciones',                [InventarioOperacionesController::class, 'dotaciones']);
$router->addRoute('POST',   '/inventario/dotaciones',                [InventarioOperacionesController::class, 'crearDotacion']);
$router->addRoute('DELETE', '/inventario/dotaciones/{id}',           [InventarioOperacionesController::class, 'eliminarDotacion']);
$router->addRoute('GET',    '/inventario/mermas',                    [InventarioOperacionesController::class, 'mermas']);
$router->addRoute('POST',   '/inventario/mermas',                    [InventarioOperacionesController::class, 'crearMerma']);
$router->addRoute('DELETE', '/inventario/mermas/{id}',               [InventarioOperacionesController::class, 'eliminarMerma']);

// Recetas por producto
$router->addRoute('GET',  '/productos/{id}/ingredientes',            [RecetasController::class, 'showByProducto']);
$router->addRoute('PUT',  '/productos/{id}/ingredientes',            [RecetasController::class, 'syncByProducto']);
