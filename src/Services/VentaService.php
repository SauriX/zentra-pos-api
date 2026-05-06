<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Models\ClienteDireccionModel;
use App\Models\MesaModel;
use App\Models\VentaModel;
use App\Models\PagoModel;
use App\Models\ProductoPaqueteModel;
use App\Models\ProductoModel;
use App\Models\RecetaModel;
use App\Models\VentaCancelacionModel;
use PDOException;

final class VentaService
{
    /**
     * Crea una venta con sus ítems en una sola transacción.
     *
     * $items = [['producto_id'=>1, 'cantidad'=>2, 'precio_unitario'=>50.00], ...]
     */
    public function crear(
        int $usuarioId,
        array $items,
        ?int $clienteId = null,
        string $origen = 'barra',
        ?string $mesaCodigo = null,
        ?int $direccionEntregaId = null,
        ?string $observaciones = null
    ): array
    {
        if (empty($items)) {
            return ['success' => false, 'message' => 'La venta debe tener al menos un ítem'];
        }

        if (!in_array($origen, ['barra', 'mesa', 'domicilio'], true)) {
            return ['success' => false, 'message' => 'origen inválido'];
        }

        $mesaCodigo = $origen === 'mesa'
            ? strtoupper(trim((string) $mesaCodigo))
            : 'BARRA';

        if ($origen === 'mesa' && ($mesaCodigo === '' || $mesaCodigo === 'BARRA')) {
            return ['success' => false, 'message' => 'mesa_codigo es requerido para origen mesa'];
        }

        if ($origen === 'domicilio') {
            if ($clienteId === null) {
                return ['success' => false, 'message' => 'cliente_id es requerido para ventas a domicilio'];
            }

            if ($direccionEntregaId === null) {
                return ['success' => false, 'message' => 'direccion_entrega_id es requerido para ventas a domicilio'];
            }

            $dir = ClienteDireccionModel::findById($direccionEntregaId);
            if ($dir === null || (int) $dir['cliente_id'] !== $clienteId || (int) $dir['activo'] !== 1) {
                return ['success' => false, 'message' => 'direccion_entrega_id inválida para el cliente'];
            }
        }

        $db = Database::getInstance();
        $db->beginTransaction();

        try {
            MesaModel::asegurarBarra();

            if ($origen === 'mesa') {
                $mesa = MesaModel::findByCodigo($mesaCodigo);
                if ($mesa === null) {
                    $db->rollBack();
                    return ['success' => false, 'message' => 'Mesa no encontrada'];
                }

                if ((int) $mesa['activo'] !== 1) {
                    $db->rollBack();
                    return ['success' => false, 'message' => 'Mesa inactiva'];
                }

                if (($mesa['estado'] ?? 'cerrada') === 'abierta') {
                    $db->rollBack();
                    return ['success' => false, 'message' => 'Mesa abierta con una venta en curso'];
                }
            }

            $ventaId = VentaModel::create(
                $usuarioId,
                $clienteId,
                $origen,
                $mesaCodigo,
                $origen === 'domicilio' ? $direccionEntregaId : null,
                $observaciones
            );

            if ($origen === 'mesa') {
                if (!MesaModel::abrirPorCodigo($mesaCodigo, $ventaId)) {
                    $db->rollBack();
                    return ['success' => false, 'message' => 'No se pudo abrir la mesa'];
                }
            } else {
                // BARRA se comporta como mesa especial, pero se cierra automáticamente.
                MesaModel::cerrarPorCodigo('BARRA');
            }

            foreach ($items as $item) {
                $productoId    = (int) ($item['producto_id'] ?? 0);
                $cantidad      = (float) ($item['cantidad'] ?? 0);
                $precioUnit    = (float) ($item['precio_unitario'] ?? 0);
                $ajustesIngredientes = $item['ajustes_ingredientes'] ?? [];
                $extras = $item['extras'] ?? [];

                if ($productoId <= 0 || $cantidad <= 0 || $precioUnit < 0) {
                    $db->rollBack();
                    return ['success' => false, 'message' => 'Ítem inválido: producto_id, cantidad y precio_unitario son requeridos'];
                }

                if (!is_array($ajustesIngredientes)) {
                    $db->rollBack();
                    return ['success' => false, 'message' => 'ajustes_ingredientes debe ser un arreglo'];
                }

                if (!is_array($extras)) {
                    $db->rollBack();
                    return ['success' => false, 'message' => 'extras debe ser un arreglo'];
                }

                $producto = ProductoModel::findById($productoId);
                if ($producto === null || !$producto['activo']) {
                    $db->rollBack();
                    return ['success' => false, 'message' => "Producto ID {$productoId} no encontrado o inactivo"];
                }

                $extraTop = $this->calcularExtras($extras);
                if (!$extraTop['success']) {
                    $db->rollBack();
                    return ['success' => false, 'message' => $extraTop['message']];
                }

                if (($producto['tipo'] ?? 'producto') === 'paquete') {
                    if ($ajustesIngredientes !== []) {
                        $db->rollBack();
                        return ['success' => false, 'message' => 'En paquetes, ajustes_ingredientes se define por componente dentro de componentes[]'];
                    }

                    $componentesDefinidos = ProductoPaqueteModel::byPaqueteId($productoId);
                    if ($componentesDefinidos === []) {
                        $db->rollBack();
                        return ['success' => false, 'message' => 'El paquete no tiene componentes configurados'];
                    }

                    $componentesConfig = $item['componentes'] ?? [];
                    if (!is_array($componentesConfig)) {
                        $db->rollBack();
                        return ['success' => false, 'message' => 'componentes debe ser un arreglo'];
                    }

                    $configPorComponente = [];
                    foreach ($componentesConfig as $cfg) {
                        $compId = (int) ($cfg['producto_componente_id'] ?? 0);
                        if ($compId > 0) {
                            $configPorComponente[$compId] = $cfg;
                        }
                    }

                    $extraPorPaquete = (float) $extraTop['total'];
                    $lineasNota = ['PAQUETE:'];

                    foreach ($componentesDefinidos as $compDef) {
                        $compId = (int) $compDef['producto_componente_id'];
                        $compCantPorPaquete = (float) $compDef['cantidad'];
                        $compNombre = (string) $compDef['producto_componente_nombre'];
                        $lineasNota[] = '- ' . $compCantPorPaquete . ' x ' . $compNombre;

                        $cfgComp = $configPorComponente[$compId] ?? [];
                        $compAjustes = $cfgComp['ajustes_ingredientes'] ?? [];
                        if (!is_array($compAjustes)) {
                            $db->rollBack();
                            return ['success' => false, 'message' => 'ajustes_ingredientes de componentes debe ser arreglo'];
                        }

                        $compExtras = $cfgComp['extras'] ?? [];
                        if (!is_array($compExtras)) {
                            $db->rollBack();
                            return ['success' => false, 'message' => 'extras de componentes debe ser arreglo'];
                        }

                        $extraComp = $this->calcularExtras($compExtras);
                        if (!$extraComp['success']) {
                            $db->rollBack();
                            return ['success' => false, 'message' => $extraComp['message']];
                        }

                        $extraPorPaquete += ((float) $extraComp['total'] * $compCantPorPaquete);

                        foreach ($extraComp['lines'] as $line) {
                            $lineasNota[] = '  * ' . $line;
                        }

                        $totalCompEnVenta = $cantidad * $compCantPorPaquete;
                        $detalleCompId = VentaModel::addDetalle(
                            $ventaId,
                            $compId,
                            $totalCompEnVenta,
                            0.0,
                            null,
                            null,
                            true
                        );

                        $resultadoAjustesComp = $this->aplicarAjustesIngredientes($detalleCompId, $compId, $compAjustes);
                        if (!$resultadoAjustesComp['success']) {
                            $db->rollBack();
                            return $resultadoAjustesComp;
                        }
                    }

                    foreach ($extraTop['lines'] as $line) {
                        $lineasNota[] = '* ' . $line;
                    }

                    $notaPaquete = implode("\n", $lineasNota);
                    $precioFinalPaquete = $precioUnit + $extraPorPaquete;

                    $detallePaqueteId = VentaModel::addDetalle(
                        $ventaId,
                        $productoId,
                        $cantidad,
                        $precioFinalPaquete,
                        $notaPaquete,
                        null,
                        false
                    );

                    // Enlaza el desglose al detalle padre del paquete para trazabilidad.
                    $db->prepare('UPDATE venta_detalle SET detalle_padre_id = ? WHERE venta_id = ? AND es_desglose_paquete = 1 AND detalle_padre_id IS NULL')
                        ->execute([$detallePaqueteId, $ventaId]);

                    continue;
                }

                $notaItem = $extraTop['lines'] !== [] ? implode("\n", array_map(fn ($l) => '* ' . $l, $extraTop['lines'])) : null;
                $precioFinalItem = $precioUnit + (float) $extraTop['total'];
                $detalleId = VentaModel::addDetalle($ventaId, $productoId, $cantidad, $precioFinalItem, $notaItem);

                $resultadoAjustes = $this->aplicarAjustesIngredientes($detalleId, $productoId, $ajustesIngredientes);
                if (!$resultadoAjustes['success']) {
                    $db->rollBack();
                    return $resultadoAjustes;
                }
            }

            VentaModel::recalcularTotal($ventaId);

            $db->commit();

            Logger::audit('ventas.crear', [
                'venta_id' => $ventaId,
                'usuario_id' => $usuarioId,
                'origen' => $origen,
                'items_count' => count($items),
            ]);

            return ['success' => true, 'venta_id' => $ventaId];
        } catch (PDOException $e) {
            $db->rollBack();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Agrega un ítem a una venta abierta y recalcula el total.
     */
    public function agregarDetalle(int $ventaId, int $productoId, float $cantidad, float $precioUnitario): array
    {
        $db = Database::getInstance();
        $db->beginTransaction();

        try {
            $detalleId = VentaModel::addDetalle($ventaId, $productoId, $cantidad, $precioUnitario);
            VentaModel::recalcularTotal($ventaId);
            $db->commit();
            return ['success' => true, 'detalle_id' => $detalleId];
        } catch (PDOException $e) {
            $db->rollBack();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Elimina un ítem de la venta y recalcula el total.
     */
    public function eliminarDetalle(int $ventaId, int $detalleId): array
    {
        $db = Database::getInstance();
        $db->beginTransaction();

        try {
            $deleted = VentaModel::removeDetalle($detalleId, $ventaId);

            if (!$deleted) {
                $db->rollBack();
                return ['success' => false, 'message' => 'Detalle no encontrado'];
            }

            VentaModel::recalcularTotal($ventaId);
            $db->commit();
            return ['success' => true];
        } catch (PDOException $e) {
            $db->rollBack();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Registra un pago y, si el total queda saldado, marca la venta como pagada.
     */
    public function pagar(
        int $ventaId,
        string $tipo,
        float $monto,
        ?float $montoRecibido,
        ?string $referencia
    ): array {
        $tiposValidos = ['efectivo', 'tarjeta', 'transferencia'];
        if (!in_array($tipo, $tiposValidos, true)) {
            return ['success' => false, 'message' => 'Tipo de pago inválido'];
        }

        $venta = VentaModel::findById($ventaId);
        if ($venta === null) {
            return ['success' => false, 'message' => 'Venta no encontrada'];
        }

        if ($venta['estado'] === 'cancelada') {
            return ['success' => false, 'message' => 'No se pueden registrar pagos en una venta cancelada'];
        }

        if ($venta['estado'] === 'pagada') {
            return ['success' => false, 'message' => 'La venta ya está pagada'];
        }

        $pagadoActual = PagoModel::totalPagado($ventaId);
        $ventaTotal   = (float) $venta['total'];

        if ($pagadoActual + $monto > $ventaTotal + 0.001) {
            return ['success' => false, 'message' => 'El total de pagos no puede exceder el total de la venta'];
        }

        if ($tipo === 'efectivo' && $montoRecibido !== null && $montoRecibido < $monto) {
            return ['success' => false, 'message' => 'En efectivo, monto_recibido no puede ser menor al monto aplicado'];
        }

        if ($tipo !== 'efectivo' && $montoRecibido !== null && abs($montoRecibido - $monto) > 0.001) {
            return ['success' => false, 'message' => 'Solo pagos en efectivo pueden tener monto_recibido diferente al monto aplicado'];
        }

        $db = Database::getInstance();
        $db->beginTransaction();

        try {
            $pagoId = PagoModel::create($ventaId, $tipo, $monto, $montoRecibido, $referencia);

            $nuevoPagado = $pagadoActual + $monto;
            if (abs($nuevoPagado - $ventaTotal) < 0.001) {
                $errorStockProducto = ProductoModel::validarStockInventariableParaVenta($ventaId);
                if ($errorStockProducto !== null) {
                    $db->rollBack();
                    return ['success' => false, 'message' => $errorStockProducto];
                }

                VentaModel::marcarPagada($ventaId);
                ProductoModel::descontarStockInventariablePorVenta($ventaId);

                if (($venta['origen'] ?? 'barra') === 'mesa' && !empty($venta['mesa_codigo']) && $venta['mesa_codigo'] !== 'BARRA') {
                    MesaModel::marcarPagadaPorCodigo((string) $venta['mesa_codigo']);
                }

                if (($venta['mesa_codigo'] ?? 'BARRA') === 'BARRA') {
                    MesaModel::cerrarPorCodigo('BARRA');
                }
            }

            $db->commit();

            $cambio = 0.0;
            if ($tipo === 'efectivo' && $montoRecibido !== null && $montoRecibido > $monto) {
                $cambio = round($montoRecibido - $monto, 2);
            }

            Logger::audit('ventas.pago.registrado', [
                'venta_id' => $ventaId,
                'pago_id' => $pagoId,
                'tipo' => $tipo,
                'monto' => $monto,
                'saldo' => round($ventaTotal - $nuevoPagado, 2),
            ]);

            return [
                'success' => true,
                'pago_id' => $pagoId,
                'cambio'  => $cambio,
                'saldo'   => round($ventaTotal - $nuevoPagado, 2),
            ];
        } catch (PDOException $e) {
            $db->rollBack();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    public function cancelar(int $ventaId, int $usuarioId, ?string $motivo = null): array
    {
        $venta = VentaModel::findById($ventaId);
        if ($venta === null) {
            return ['success' => false, 'message' => 'Venta no encontrada'];
        }

        if ($venta['estado'] !== 'abierta') {
            return ['success' => false, 'message' => 'Solo se pueden cancelar ventas abiertas'];
        }

        $db = Database::getInstance();
        $db->beginTransaction();

        try {
            $ok = VentaModel::cancelar($ventaId);
            if (!$ok) {
                $db->rollBack();
                return ['success' => false, 'message' => 'No se pudo cancelar la venta'];
            }

            VentaCancelacionModel::create($ventaId, $usuarioId, $motivo);

            if (($venta['origen'] ?? 'barra') === 'mesa' && !empty($venta['mesa_codigo']) && $venta['mesa_codigo'] !== 'BARRA') {
                MesaModel::cerrarPorCodigo((string) $venta['mesa_codigo']);
            }

            if (($venta['mesa_codigo'] ?? 'BARRA') === 'BARRA') {
                MesaModel::cerrarPorCodigo('BARRA');
            }

            $db->commit();

            Logger::audit('ventas.cancelada', [
                'venta_id' => $ventaId,
                'usuario_id' => $usuarioId,
                'motivo' => $motivo,
            ]);

            return ['success' => true];
        } catch (PDOException $e) {
            $db->rollBack();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    public function cambiarMesa(int $ventaId, string $nuevaMesaCodigo, int $usuarioId): array
    {
        $venta = VentaModel::findById($ventaId);
        if ($venta === null) {
            return ['success' => false, 'message' => 'Venta no encontrada'];
        }

        if (($venta['origen'] ?? 'barra') !== 'mesa') {
            return ['success' => false, 'message' => 'Solo aplica para ventas de mesa'];
        }

        if (($venta['estado'] ?? 'abierta') !== 'abierta') {
            return ['success' => false, 'message' => 'Solo se puede cambiar mesa en ventas abiertas'];
        }

        $mesaActual = strtoupper((string) ($venta['mesa_codigo'] ?? ''));
        $nuevaMesaCodigo = strtoupper(trim($nuevaMesaCodigo));

        if ($nuevaMesaCodigo === '' || $nuevaMesaCodigo === 'BARRA') {
            return ['success' => false, 'message' => 'mesa_codigo destino inválido'];
        }

        if ($mesaActual === $nuevaMesaCodigo) {
            return ['success' => false, 'message' => 'La venta ya está en esa mesa'];
        }

        $mesaDestino = MesaModel::findByCodigo($nuevaMesaCodigo);
        if ($mesaDestino === null || (int) ($mesaDestino['activo'] ?? 0) !== 1) {
            return ['success' => false, 'message' => 'Mesa destino no encontrada o inactiva'];
        }

        if (($mesaDestino['estado'] ?? 'cerrada') === 'abierta' || (int) ($mesaDestino['venta_abierta_id'] ?? 0) > 0) {
            return ['success' => false, 'message' => 'Mesa destino ocupada'];
        }

        $db = Database::getInstance();
        $db->beginTransaction();

        try {
            MesaModel::cerrarPorCodigo($mesaActual);

            if (!MesaModel::abrirPorCodigo($nuevaMesaCodigo, $ventaId)) {
                $db->rollBack();
                return ['success' => false, 'message' => 'No se pudo abrir la mesa destino'];
            }

            VentaModel::updateMesaCodigo($ventaId, $nuevaMesaCodigo);
            $db->commit();

            Logger::audit('ventas.mesa.cambiada', [
                'venta_id' => $ventaId,
                'usuario_id' => $usuarioId,
                'mesa_origen' => $mesaActual,
                'mesa_destino' => $nuevaMesaCodigo,
            ]);

            return ['success' => true, 'mesa_codigo' => $nuevaMesaCodigo];
        } catch (PDOException $e) {
            $db->rollBack();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    public function reabrirMesa(int $ventaId, int $usuarioId, string $motivo, ?string $mesaCodigoDestino = null): array
    {
        $venta = VentaModel::findById($ventaId);
        if ($venta === null) {
            return ['success' => false, 'message' => 'Venta no encontrada'];
        }

        if (($venta['origen'] ?? 'barra') !== 'mesa') {
            return ['success' => false, 'message' => 'Solo aplica para ventas de mesa'];
        }

        if (($venta['estado'] ?? 'abierta') !== 'pagada') {
            return ['success' => false, 'message' => 'Solo se pueden reabrir ventas pagadas'];
        }

        $mesaActual = strtoupper((string) ($venta['mesa_codigo'] ?? ''));
        $mesaDestinoCodigo = strtoupper(trim((string) ($mesaCodigoDestino ?? $mesaActual)));

        if ($mesaDestinoCodigo === '' || $mesaDestinoCodigo === 'BARRA') {
            return ['success' => false, 'message' => 'mesa_codigo destino inválido'];
        }

        $mesaDestino = MesaModel::findByCodigo($mesaDestinoCodigo);
        if ($mesaDestino === null || (int) ($mesaDestino['activo'] ?? 0) !== 1) {
            return ['success' => false, 'message' => 'Mesa destino no encontrada o inactiva'];
        }

        if (($mesaDestino['estado'] ?? 'cerrada') === 'abierta' || (int) ($mesaDestino['venta_abierta_id'] ?? 0) > 0) {
            return ['success' => false, 'message' => 'Mesa destino ocupada'];
        }

        $db = Database::getInstance();
        $db->beginTransaction();

        try {
            if (!VentaModel::reabrir($ventaId)) {
                $db->rollBack();
                return ['success' => false, 'message' => 'No se pudo reabrir la venta'];
            }

            if ($mesaActual !== '' && $mesaActual !== $mesaDestinoCodigo) {
                MesaModel::cerrarPorCodigo($mesaActual);
            }

            if (!MesaModel::abrirPorCodigo($mesaDestinoCodigo, $ventaId)) {
                $db->rollBack();
                return ['success' => false, 'message' => 'No se pudo abrir la mesa destino'];
            }

            VentaModel::updateMesaCodigo($ventaId, $mesaDestinoCodigo);
            $db->commit();

            Logger::audit('ventas.mesa.reabierta', [
                'venta_id' => $ventaId,
                'usuario_id' => $usuarioId,
                'motivo' => $motivo,
                'mesa_origen' => $mesaActual,
                'mesa_destino' => $mesaDestinoCodigo,
            ]);

            return ['success' => true, 'mesa_codigo' => $mesaDestinoCodigo];
        } catch (PDOException $e) {
            $db->rollBack();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    private function aplicarAjustesIngredientes(int $detalleId, int $productoId, array $ajustesIngredientes): array
    {
        if ($ajustesIngredientes === []) {
            return ['success' => true];
        }

        $receta = RecetaModel::byProducto($productoId);
        $recetaPorIngrediente = [];

        foreach ($receta as $r) {
            $recetaPorIngrediente[(int) $r['ingrediente_id']] = (float) $r['cantidad_requerida'];
        }

        if ($recetaPorIngrediente === []) {
            return ['success' => false, 'message' => 'El producto no tiene receta para aplicar extras/sin'];
        }

        $ajusteNetoPorIngrediente = [];

        foreach ($ajustesIngredientes as $ajuste) {
            $ingredienteId = (int) ($ajuste['ingrediente_id'] ?? 0);
            $accion = strtolower(trim((string) ($ajuste['accion'] ?? '')));
            $cantidadAjuste = (float) ($ajuste['cantidad'] ?? 0);

            if ($ingredienteId <= 0 || !in_array($accion, ['agregar', 'quitar'], true) || $cantidadAjuste <= 0) {
                return ['success' => false, 'message' => 'Cada ajuste requiere ingrediente_id, accion (agregar|quitar) y cantidad > 0'];
            }

            if (!isset($recetaPorIngrediente[$ingredienteId])) {
                return ['success' => false, 'message' => 'Solo se pueden ajustar ingredientes que pertenecen a la receta del producto'];
            }

            $signo = $accion === 'agregar' ? 1.0 : -1.0;
            $ajusteNetoPorIngrediente[$ingredienteId] = ($ajusteNetoPorIngrediente[$ingredienteId] ?? 0.0) + ($signo * $cantidadAjuste);

            if ($recetaPorIngrediente[$ingredienteId] + $ajusteNetoPorIngrediente[$ingredienteId] < 0) {
                return ['success' => false, 'message' => 'El ajuste sin no puede dejar consumo negativo del ingrediente'];
            }

            VentaModel::addDetalleIngredienteAjuste($detalleId, $ingredienteId, $accion, $cantidadAjuste);
        }

        return ['success' => true];
    }

    private function calcularExtras(array $extras): array
    {
        $total = 0.0;
        $lines = [];

        foreach ($extras as $extra) {
            $nombre = trim((string) ($extra['nombre'] ?? ''));
            $cantidad = (float) ($extra['cantidad'] ?? 1);
            $precio = (float) ($extra['precio'] ?? 0);

            if ($nombre === '' || $cantidad <= 0 || $precio < 0) {
                return ['success' => false, 'message' => 'Cada extra requiere nombre, cantidad > 0 y precio >= 0'];
            }

            $lineTotal = $cantidad * $precio;
            $total += $lineTotal;

            $line = $nombre . ' x' . $cantidad;
            if ($precio > 0) {
                $line .= ' (+$' . number_format($lineTotal, 2, '.', '') . ')';
            }

            $lines[] = 'extra: ' . $line;
        }

        return ['success' => true, 'total' => $total, 'lines' => $lines];
    }
}
