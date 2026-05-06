<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Middleware\AuthMiddleware;
use App\Core\Request;
use App\Core\Response;
use App\Models\VentaModel;
use App\Models\ProductoModel;
use App\Services\VentaService;

final class VentasController
{
    public function index(Request $request): void
    {
        AuthMiddleware::handle($request);

        $filters = array_filter([
            'estado'      => $request->query('estado'),
            'fecha_desde' => $request->query('fecha_desde'),
            'fecha_hasta' => $request->query('fecha_hasta'),
            'usuario_id'  => $request->query('usuario_id'),
            'origen'      => $request->query('origen'),
            'mesa_codigo' => $request->query('mesa_codigo'),
        ]);

        Response::success(VentaModel::all($filters));
    }

    public function show(Request $request): void
    {
        AuthMiddleware::handle($request);
        $id    = (int) $request->param('id');
        $venta = VentaModel::findById($id);

        if ($venta === null) {
            Response::notFound('Venta no encontrada');
        }

        $venta['detalle'] = VentaModel::getDetalle($id);

        Response::success($venta);
    }

    public function store(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'ventas.crear');

        $items     = $request->input('items', []);
        $clienteId = $request->input('cliente_id') ? (int) $request->input('cliente_id') : null;
        $origen = strtolower((string) $request->input('origen', 'barra'));
        $mesaCodigo = $request->input('mesa_codigo') !== null ? (string) $request->input('mesa_codigo') : null;
        $direccionEntregaId = $request->input('direccion_entrega_id') ? (int) $request->input('direccion_entrega_id') : null;
        $observaciones = $request->input('observaciones') !== null ? trim((string) $request->input('observaciones')) : null;

        if (!is_array($items)) {
            Response::error('items debe ser un arreglo', 422);
        }

        $result = (new VentaService())->crear(
            (int) $claims->sub,
            $items,
            $clienteId,
            $origen,
            $mesaCodigo,
            $direccionEntregaId,
            $observaciones
        );

        if (!$result['success']) {
            Response::error($result['message'], 422);
        }

        $venta = VentaModel::findById($result['venta_id']);
        $venta['detalle'] = VentaModel::getDetalle($result['venta_id']);

        Response::created($venta, 'Venta creada');
    }

    public function addDetalle(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'ventas.crear');

        $id    = (int) $request->param('id');
        $venta = VentaModel::findById($id);

        if ($venta === null) {
            Response::notFound('Venta no encontrada');
        }

        if ($venta['estado'] !== 'abierta') {
            Response::error('Solo se pueden agregar ítems a ventas abiertas', 422);
        }

        $productoId    = (int) $request->input('producto_id', 0);
        $cantidad      = (float) $request->input('cantidad', 0);
        $precioUnit    = $request->input('precio_unitario');

        if ($productoId <= 0 || $cantidad <= 0) {
            Response::error('producto_id y cantidad son requeridos', 422);
        }

        $producto = ProductoModel::findById($productoId);
        if ($producto === null || !$producto['activo']) {
            Response::error('Producto no encontrado o inactivo', 422);
        }

        // Use product price if not provided
        $precioUnit = $precioUnit !== null ? (float) $precioUnit : (float) $producto['precio'];

        $result = (new VentaService())->agregarDetalle($id, $productoId, $cantidad, $precioUnit);

        if (!$result['success']) {
            Response::error($result['message'], 422);
        }

        $venta = VentaModel::findById($id);
        $venta['detalle'] = VentaModel::getDetalle($id);

        Response::success($venta, 'Ítem agregado');
    }

    public function removeDetalle(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'ventas.crear');

        $id        = (int) $request->param('id');
        $detalleId = (int) $request->param('detalleId');

        $venta = VentaModel::findById($id);
        if ($venta === null) {
            Response::notFound('Venta no encontrada');
        }

        if ($venta['estado'] !== 'abierta') {
            Response::error('Solo se pueden eliminar ítems de ventas abiertas', 422);
        }

        $result = (new VentaService())->eliminarDetalle($id, $detalleId);

        if (!$result['success']) {
            Response::error($result['message'], 422);
        }

        $venta = VentaModel::findById($id);
        $venta['detalle'] = VentaModel::getDetalle($id);

        Response::success($venta, 'Ítem eliminado');
    }

    public function cancelar(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'ventas.cancelar');

        $id    = (int) $request->param('id');
        $venta = VentaModel::findById($id);

        if ($venta === null) {
            Response::notFound('Venta no encontrada');
        }

        if ($venta['estado'] !== 'abierta') {
            Response::error('Solo se pueden cancelar ventas abiertas', 422);
        }

        $motivo = $request->input('motivo') !== null
            ? trim((string) $request->input('motivo'))
            : ($request->input('observaciones_cancelacion') !== null
                ? trim((string) $request->input('observaciones_cancelacion'))
                : null);

        if ($motivo !== null && strlen($motivo) > 255) {
            Response::error('motivo excede longitud maxima de 255', 422);
        }

        $result = (new VentaService())->cancelar($id, (int) $claims->sub, $motivo);
        if (!$result['success']) {
            Response::error($result['message'], 422);
        }
        Response::success(VentaModel::findById($id), 'Venta cancelada');
    }

    public function cambiarMesa(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'ventas.mesa.cambiar');

        $id = (int) $request->param('id');
        $mesaCodigo = strtoupper(trim((string) $request->input('mesa_codigo', '')));

        if ($mesaCodigo === '') {
            Response::error('mesa_codigo es requerido', 422);
        }

        $result = (new VentaService())->cambiarMesa($id, $mesaCodigo, (int) $claims->sub);
        if (!$result['success']) {
            Response::error($result['message'], 422);
        }

        $venta = VentaModel::findById($id);
        $venta['detalle'] = VentaModel::getDetalle($id);
        Response::success($venta, 'Mesa cambiada');
    }

    public function reabrirMesa(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'ventas.mesa.reabrir');

        $id = (int) $request->param('id');
        $motivo = trim((string) $request->input('motivo', ''));
        $mesaCodigo = $request->input('mesa_codigo') !== null
            ? strtoupper(trim((string) $request->input('mesa_codigo')))
            : null;

        if ($motivo === '') {
            Response::error('motivo es requerido', 422);
        }

        if (strlen($motivo) > 255) {
            Response::error('motivo excede longitud maxima de 255', 422);
        }

        $result = (new VentaService())->reabrirMesa($id, (int) $claims->sub, $motivo, $mesaCodigo);
        if (!$result['success']) {
            Response::error($result['message'], 422);
        }

        $venta = VentaModel::findById($id);
        $venta['detalle'] = VentaModel::getDetalle($id);
        Response::success($venta, 'Venta reabierta en mesa');
    }
}
