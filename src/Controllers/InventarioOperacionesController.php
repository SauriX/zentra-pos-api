<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Middleware\AuthMiddleware;
use App\Core\Request;
use App\Core\Response;
use App\Models\InventarioOperacionesModel;

final class InventarioOperacionesController
{
    public function dotaciones(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'inventario.dotaciones.ver');

        $docs = InventarioOperacionesModel::dotaciones();
        foreach ($docs as &$doc) {
            $doc['detalle'] = InventarioOperacionesModel::detalleDotacion((int) $doc['id']);
        }

        Response::success($docs);
    }

    public function crearDotacion(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'inventario.dotaciones.crear');

        $detalles = $request->input('detalles', []);
        $observaciones = $request->input('observaciones') !== null
            ? trim((string) $request->input('observaciones'))
            : null;

        if (!is_array($detalles) || count($detalles) === 0) {
            Response::error('detalles debe ser un arreglo con al menos un item', 422);
        }

        $normalizados = $this->normalizarDetalles($detalles);
        if (isset($normalizados['error'])) {
            Response::error((string) $normalizados['error'], 422);
        }

        $result = InventarioOperacionesModel::crearDotacion((int) $claims->sub, $observaciones, $normalizados);
        if (!$result['success']) {
            Response::error($result['message'] ?? 'No se pudo crear la dotacion', 422);
        }

        $id = (int) $result['id'];
        Response::created([
            'id' => $id,
            'detalle' => InventarioOperacionesModel::detalleDotacion($id),
        ], 'Dotacion registrada');
    }

    public function eliminarDotacion(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'inventario.dotaciones.eliminar');

        $id = (int) $request->param('id');
        $motivo = trim((string) $request->input('motivo', ''));

        if ($motivo === '') {
            Response::error('motivo es requerido', 422);
        }

        if (strlen($motivo) > 255) {
            Response::error('motivo excede longitud maxima de 255', 422);
        }

        $result = InventarioOperacionesModel::eliminarDotacion($id, (int) $claims->sub, $motivo);
        if (!$result['success']) {
            Response::error($result['message'] ?? 'No se pudo eliminar la dotacion', 422);
        }

        Response::success(['id' => $id], 'Dotacion eliminada');
    }

    public function mermas(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'inventario.mermas.ver');

        $docs = InventarioOperacionesModel::mermas();
        foreach ($docs as &$doc) {
            $doc['detalle'] = InventarioOperacionesModel::detalleMerma((int) $doc['id']);
        }

        Response::success($docs);
    }

    public function crearMerma(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'inventario.mermas.crear');

        $detalles = $request->input('detalles', []);
        $observaciones = $request->input('observaciones') !== null
            ? trim((string) $request->input('observaciones'))
            : null;

        if (!is_array($detalles) || count($detalles) === 0) {
            Response::error('detalles debe ser un arreglo con al menos un item', 422);
        }

        $normalizados = $this->normalizarDetalles($detalles);
        if (isset($normalizados['error'])) {
            Response::error((string) $normalizados['error'], 422);
        }

        $result = InventarioOperacionesModel::crearMerma((int) $claims->sub, $observaciones, $normalizados);
        if (!$result['success']) {
            Response::error($result['message'] ?? 'No se pudo crear la merma', 422);
        }

        $id = (int) $result['id'];
        Response::created([
            'id' => $id,
            'detalle' => InventarioOperacionesModel::detalleMerma($id),
        ], 'Merma registrada');
    }

    public function eliminarMerma(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'inventario.mermas.eliminar');

        $id = (int) $request->param('id');
        $motivo = trim((string) $request->input('motivo', ''));

        if ($motivo === '') {
            Response::error('motivo es requerido', 422);
        }

        if (strlen($motivo) > 255) {
            Response::error('motivo excede longitud maxima de 255', 422);
        }

        $result = InventarioOperacionesModel::eliminarMerma($id, (int) $claims->sub, $motivo);
        if (!$result['success']) {
            Response::error($result['message'] ?? 'No se pudo eliminar la merma', 422);
        }

        Response::success(['id' => $id], 'Merma eliminada');
    }

    private function normalizarDetalles(array $detalles): array
    {
        $normalizados = [];

        foreach ($detalles as $idx => $detalle) {
            if (!is_array($detalle)) {
                return ['error' => 'Cada item de detalles debe ser objeto'];
            }

            $ingredienteId = (int) ($detalle['ingrediente_id'] ?? 0);
            $cantidad = (float) ($detalle['cantidad'] ?? 0);

            if ($ingredienteId <= 0 || $cantidad <= 0) {
                return ['error' => 'Cada item requiere ingrediente_id y cantidad > 0'];
            }

            $normalizados[] = [
                'ingrediente_id' => $ingredienteId,
                'cantidad' => $cantidad,
                'idx' => $idx,
            ];
        }

        return $normalizados;
    }
}
