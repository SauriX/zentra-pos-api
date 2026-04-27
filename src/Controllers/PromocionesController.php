<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Middleware\AuthMiddleware;
use App\Core\Request;
use App\Core\Response;
use App\Models\CuponModel;
use App\Models\DescuentoConfigModel;
use App\Models\ProductoModel;
use App\Models\VentaModel;

final class PromocionesController
{
    public function descuentos(Request $request): void
    {
        AuthMiddleware::handle($request);
        $soloActivos = filter_var($request->query('activo', false), FILTER_VALIDATE_BOOLEAN);
        Response::success(DescuentoConfigModel::all($soloActivos ? true : null));
    }

    public function crearDescuento(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'promociones.configurar');

        $nombre = trim((string) $request->input('nombre', ''));
        $tipo = 'porcentaje';
        $valor = (float) $request->input('valor', 0);
        $montoMaximo = $request->has('monto_maximo') ? (float) $request->input('monto_maximo') : null;
        $activo = (bool) $request->input('activo', true);

        if ($nombre === '') {
            Response::error('nombre es requerido', 422);
        }

        if ($valor <= 0) {
            Response::error('valor debe ser mayor a 0', 422);
        }

        if ($valor > 100) {
            Response::error('valor porcentaje no puede ser mayor a 100', 422);
        }

        $id = DescuentoConfigModel::create($nombre, $tipo, $valor, $montoMaximo, $activo);
        Response::created(DescuentoConfigModel::findById($id), 'Descuento configurado');
    }

    public function actualizarDescuento(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'promociones.configurar');

        $id = (int) $request->param('id');
        $actual = DescuentoConfigModel::findById($id);
        if ($actual === null) {
            Response::notFound('Descuento no encontrado');
        }

        $fields = [];

        if ($request->has('nombre')) {
            $fields['nombre'] = trim((string) $request->input('nombre'));
        }

        if ($request->has('tipo')) {
            $tipo = strtolower(trim((string) $request->input('tipo')));
            if ($tipo !== 'porcentaje') {
                Response::error('descuentos solo permiten tipo porcentaje', 422);
            }
            $fields['tipo'] = 'porcentaje';
        }

        if ($request->has('valor')) {
            $valor = (float) $request->input('valor');
            if ($valor <= 0) {
                Response::error('valor debe ser mayor a 0', 422);
            }
            if ($valor > 100) {
                Response::error('valor porcentaje no puede ser mayor a 100', 422);
            }
            $fields['valor'] = $valor;
        }

        if ($request->has('monto_maximo')) {
            $fields['monto_maximo'] = $request->input('monto_maximo') === null ? null : (float) $request->input('monto_maximo');
        }

        if ($request->has('activo')) {
            $fields['activo'] = (bool) $request->input('activo') ? 1 : 0;
        }

        DescuentoConfigModel::update($id, $fields);
        Response::success(DescuentoConfigModel::findById($id), 'Descuento actualizado');
    }

    public function cupones(Request $request): void
    {
        AuthMiddleware::handle($request);
        $soloActivos = filter_var($request->query('activo', false), FILTER_VALIDATE_BOOLEAN);
        Response::success(CuponModel::all($soloActivos ? true : null));
    }

    public function crearCupon(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'promociones.configurar');

        $codigo = strtoupper(trim((string) $request->input('codigo', '')));
        $descripcion = $request->has('descripcion') ? trim((string) $request->input('descripcion')) : null;
        $tipo = strtolower(trim((string) $request->input('tipo', '')));
        $valor = (float) $request->input('valor', 0);
        $productoIdGratis = $request->has('producto_id_gratis') ? (int) $request->input('producto_id_gratis') : null;
        $cantidadGratis = $request->has('cantidad_gratis') ? (float) $request->input('cantidad_gratis') : 1.0;
        $montoMaximo = $request->has('monto_maximo') ? (float) $request->input('monto_maximo') : null;
        $usoMaximo = $request->has('uso_maximo') ? (int) $request->input('uso_maximo') : null;
        $fechaInicio = $request->input('fecha_inicio');
        $fechaFin = $request->input('fecha_fin');
        $activo = (bool) $request->input('activo', true);

        if ($codigo === '') {
            Response::error('codigo es requerido', 422);
        }

        if (!in_array($tipo, ['porcentaje', 'monto_fijo', 'producto_gratis'], true)) {
            Response::error('tipo invalido', 422);
        }

        if ($tipo === 'producto_gratis') {
            $valor = 0.0;
            if ($productoIdGratis === null || $productoIdGratis <= 0) {
                Response::error('producto_id_gratis es requerido para cupon producto_gratis', 422);
            }
            if (ProductoModel::findById($productoIdGratis) === null) {
                Response::error('producto_id_gratis invalido', 422);
            }
            if ($cantidadGratis <= 0) {
                Response::error('cantidad_gratis debe ser mayor a 0', 422);
            }
            $montoMaximo = null;
        } else {
            if ($valor <= 0) {
                Response::error('valor debe ser mayor a 0', 422);
            }
            if ($tipo === 'porcentaje' && $valor > 100) {
                Response::error('valor porcentaje no puede ser mayor a 100', 422);
            }
            $productoIdGratis = null;
            $cantidadGratis = 1.0;
        }

        if (CuponModel::findByCodigo($codigo) !== null) {
            Response::error('codigo de cupon ya existe', 409);
        }

        $id = CuponModel::create(
            $codigo,
            $descripcion,
            $tipo,
            $valor,
            $productoIdGratis,
            $cantidadGratis,
            $montoMaximo,
            $usoMaximo,
            $fechaInicio,
            $fechaFin,
            $activo
        );
        Response::created(CuponModel::findById($id), 'Cupon configurado');
    }

    public function actualizarCupon(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'promociones.configurar');

        $id = (int) $request->param('id');
        $actual = CuponModel::findById($id);
        if ($actual === null) {
            Response::notFound('Cupon no encontrado');
        }

        $fields = [];

        if ($request->has('codigo')) {
            $codigo = strtoupper(trim((string) $request->input('codigo')));
            if ($codigo === '') {
                Response::error('codigo invalido', 422);
            }
            $existe = CuponModel::findByCodigo($codigo);
            if ($existe !== null && (int) $existe['id'] !== $id) {
                Response::error('codigo de cupon ya existe', 409);
            }
            $fields['codigo'] = $codigo;
        }

        if ($request->has('descripcion')) {
            $fields['descripcion'] = $request->input('descripcion') !== null ? trim((string) $request->input('descripcion')) : null;
        }

        if ($request->has('tipo')) {
            $tipo = strtolower(trim((string) $request->input('tipo')));
            if (!in_array($tipo, ['porcentaje', 'monto_fijo', 'producto_gratis'], true)) {
                Response::error('tipo invalido', 422);
            }
            $fields['tipo'] = $tipo;
        }

        if ($request->has('valor')) {
            $valor = (float) $request->input('valor');
            if ($valor <= 0) {
                Response::error('valor debe ser mayor a 0', 422);
            }
            $fields['valor'] = $valor;
        }

        if ($request->has('producto_id_gratis')) {
            $productoIdGratis = $request->input('producto_id_gratis') === null ? null : (int) $request->input('producto_id_gratis');
            if ($productoIdGratis !== null && $productoIdGratis > 0 && ProductoModel::findById($productoIdGratis) === null) {
                Response::error('producto_id_gratis invalido', 422);
            }
            $fields['producto_id_gratis'] = $productoIdGratis;
        }

        if ($request->has('cantidad_gratis')) {
            $cantidadGratis = (float) $request->input('cantidad_gratis');
            if ($cantidadGratis <= 0) {
                Response::error('cantidad_gratis debe ser mayor a 0', 422);
            }
            $fields['cantidad_gratis'] = $cantidadGratis;
        }

        if ($request->has('monto_maximo')) {
            $fields['monto_maximo'] = $request->input('monto_maximo') === null ? null : (float) $request->input('monto_maximo');
        }

        if ($request->has('uso_maximo')) {
            $fields['uso_maximo'] = $request->input('uso_maximo') === null ? null : (int) $request->input('uso_maximo');
        }

        if ($request->has('fecha_inicio')) {
            $fields['fecha_inicio'] = $request->input('fecha_inicio');
        }

        if ($request->has('fecha_fin')) {
            $fields['fecha_fin'] = $request->input('fecha_fin');
        }

        if ($request->has('activo')) {
            $fields['activo'] = (bool) $request->input('activo') ? 1 : 0;
        }

        $tipoFinal = (string) ($fields['tipo'] ?? $actual['tipo']);
        $valorFinal = isset($fields['valor']) ? (float) $fields['valor'] : (float) $actual['valor'];

        if ($tipoFinal === 'porcentaje' && $valorFinal > 100) {
            Response::error('valor porcentaje no puede ser mayor a 100', 422);
        }

        if ($tipoFinal === 'producto_gratis') {
            $productoFinal = $fields['producto_id_gratis'] ?? $actual['producto_id_gratis'];
            $cantidadFinal = $fields['cantidad_gratis'] ?? $actual['cantidad_gratis'] ?? 1;

            if ($productoFinal === null || (int) $productoFinal <= 0) {
                Response::error('producto_id_gratis es requerido para cupon producto_gratis', 422);
            }

            if (ProductoModel::findById((int) $productoFinal) === null) {
                Response::error('producto_id_gratis invalido', 422);
            }

            if ((float) $cantidadFinal <= 0) {
                Response::error('cantidad_gratis debe ser mayor a 0', 422);
            }

            $fields['valor'] = 0.0;
            $fields['monto_maximo'] = null;
        }

        CuponModel::update($id, $fields);
        Response::success(CuponModel::findById($id), 'Cupon actualizado');
    }

    public function aplicarDescuentoVenta(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'promociones.aplicar');

        $ventaId = (int) $request->param('id');
        $venta = VentaModel::findById($ventaId);

        if ($venta === null) {
            Response::notFound('Venta no encontrada');
        }

        if (($venta['estado'] ?? '') !== 'abierta') {
            Response::error('Solo se puede aplicar en ventas abiertas', 422);
        }

        $descuentoId = (int) $request->input('descuento_id', 0);
        if ($descuentoId <= 0) {
            Response::error('descuento_id invalido', 422);
        }

        $descuento = DescuentoConfigModel::findById($descuentoId);
        if ($descuento === null || (int) $descuento['activo'] !== 1) {
            Response::error('Descuento no encontrado o inactivo', 422);
        }

        $subtotal = VentaModel::subtotalBruto($ventaId);
        $monto = $this->calcularMontoDescuento($subtotal, (string) $descuento['tipo'], (float) $descuento['valor'], $descuento['monto_maximo'] !== null ? (float) $descuento['monto_maximo'] : null);

        VentaModel::aplicarPromocion(
            $ventaId,
            'manual',
            $descuentoId,
            null,
            (string) $descuento['nombre'],
            $monto
        );
        VentaModel::recalcularTotal($ventaId);

        Response::success(VentaModel::findById($ventaId), 'Descuento aplicado');
    }

    public function aplicarCuponVenta(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'promociones.aplicar');

        $ventaId = (int) $request->param('id');
        $venta = VentaModel::findById($ventaId);

        if ($venta === null) {
            Response::notFound('Venta no encontrada');
        }

        if (($venta['estado'] ?? '') !== 'abierta') {
            Response::error('Solo se puede aplicar en ventas abiertas', 422);
        }

        $codigo = strtoupper(trim((string) $request->input('codigo', '')));
        if ($codigo === '') {
            Response::error('codigo es requerido', 422);
        }

        $cupon = CuponModel::findByCodigo($codigo);
        if ($cupon === null || (int) $cupon['activo'] !== 1) {
            Response::error('Cupon no encontrado o inactivo', 422);
        }

        $ahora = date('Y-m-d H:i:s');
        if ($cupon['fecha_inicio'] !== null && $ahora < (string) $cupon['fecha_inicio']) {
            Response::error('Cupon aun no vigente', 422);
        }

        if ($cupon['fecha_fin'] !== null && $ahora > (string) $cupon['fecha_fin']) {
            Response::error('Cupon expirado', 422);
        }

        if ($cupon['uso_maximo'] !== null) {
            $usos = CuponModel::countUsos((int) $cupon['id']);
            if ($usos >= (int) $cupon['uso_maximo']) {
                Response::error('Cupon sin usos disponibles', 422);
            }
        }

        $subtotal = VentaModel::subtotalBruto($ventaId);
        $tipoCupon = (string) $cupon['tipo'];

        if ($tipoCupon === 'producto_gratis') {
            $productoGratisId = (int) ($cupon['producto_id_gratis'] ?? 0);
            $cantidadGratis = (float) ($cupon['cantidad_gratis'] ?? 1);
            $monto = $this->calcularDescuentoProductoGratis($ventaId, $productoGratisId, $cantidadGratis);
        } else {
            $monto = $this->calcularMontoDescuento($subtotal, $tipoCupon, (float) $cupon['valor'], $cupon['monto_maximo'] !== null ? (float) $cupon['monto_maximo'] : null);
        }

        $descripcionCupon = 'CUPON ' . (string) $cupon['codigo'];
        if ($tipoCupon === 'producto_gratis') {
            $productoGratis = ProductoModel::findById((int) ($cupon['producto_id_gratis'] ?? 0));
            if ($productoGratis !== null) {
                $descripcionCupon .= ' - GRATIS ' . (string) $cupon['cantidad_gratis'] . ' x ' . (string) $productoGratis['nombre'];
            }
        }

        VentaModel::aplicarPromocion(
            $ventaId,
            'cupon',
            null,
            (int) $cupon['id'],
            $descripcionCupon,
            $monto
        );
        VentaModel::recalcularTotal($ventaId);

        Response::success(VentaModel::findById($ventaId), 'Cupon aplicado');
    }

    public function limpiarPromocionVenta(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'promociones.aplicar');

        $ventaId = (int) $request->param('id');
        $venta = VentaModel::findById($ventaId);

        if ($venta === null) {
            Response::notFound('Venta no encontrada');
        }

        if (($venta['estado'] ?? '') !== 'abierta') {
            Response::error('Solo se puede limpiar en ventas abiertas', 422);
        }

        VentaModel::limpiarPromocion($ventaId);
        VentaModel::recalcularTotal($ventaId);

        Response::success(VentaModel::findById($ventaId), 'Promocion removida');
    }

    private function calcularMontoDescuento(float $subtotal, string $tipo, float $valor, ?float $montoMaximo): float
    {
        if ($subtotal <= 0) {
            return 0.0;
        }

        if ($tipo === 'porcentaje') {
            $monto = ($subtotal * $valor) / 100.0;
        } else {
            $monto = $valor;
        }

        if ($montoMaximo !== null && $monto > $montoMaximo) {
            $monto = $montoMaximo;
        }

        if ($monto > $subtotal) {
            $monto = $subtotal;
        }

        return round($monto, 2);
    }

    private function calcularDescuentoProductoGratis(int $ventaId, int $productoIdGratis, float $cantidadGratis): float
    {
        if ($productoIdGratis <= 0 || $cantidadGratis <= 0) {
            return 0.0;
        }

        $detalle = VentaModel::getDetalle($ventaId);
        $restante = $cantidadGratis;
        $monto = 0.0;

        foreach ($detalle as $row) {
            if ((int) ($row['producto_id'] ?? 0) !== $productoIdGratis) {
                continue;
            }

            if ((int) ($row['es_desglose_paquete'] ?? 0) === 1) {
                continue;
            }

            $cantidadLinea = (float) ($row['cantidad'] ?? 0);
            $precioUnitario = (float) ($row['precio_unitario'] ?? 0);
            if ($cantidadLinea <= 0 || $precioUnitario < 0) {
                continue;
            }

            $aplica = min($restante, $cantidadLinea);
            $monto += ($aplica * $precioUnitario);
            $restante -= $aplica;

            if ($restante <= 0) {
                break;
            }
        }

        return round(max($monto, 0), 2);
    }
}
