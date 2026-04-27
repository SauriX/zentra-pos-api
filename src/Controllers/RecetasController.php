<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Middleware\AuthMiddleware;
use App\Core\Request;
use App\Core\Response;
use App\Models\IngredienteModel;
use App\Models\ProductoModel;
use App\Models\RecetaModel;

final class RecetasController
{
    public function showByProducto(Request $request): void
    {
        AuthMiddleware::handle($request);
        $productoId = (int) $request->param('id');

        $producto = ProductoModel::findById($productoId);
        if ($producto === null) {
            Response::notFound('Producto no encontrado');
        }

        Response::success([
            'producto' => $producto,
            'receta' => RecetaModel::byProducto($productoId),
        ]);
    }

    public function syncByProducto(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'productos.editar');

        $productoId = (int) $request->param('id');

        if (ProductoModel::findById($productoId) === null) {
            Response::notFound('Producto no encontrado');
        }

        $items = $request->input('ingredientes', []);
        if (!is_array($items)) {
            Response::error('ingredientes debe ser un arreglo', 422);
        }

        $normalized = [];
        foreach ($items as $idx => $item) {
            $ingredienteId = (int) ($item['ingrediente_id'] ?? 0);
            $cantidad = (float) ($item['cantidad_requerida'] ?? 0);

            if ($ingredienteId <= 0 || $cantidad <= 0) {
                Response::error('Cada item requiere ingrediente_id y cantidad_requerida > 0', 422, ['index' => $idx]);
            }

            if (IngredienteModel::findById($ingredienteId) === null) {
                Response::error('Ingrediente no encontrado', 422, ['ingrediente_id' => $ingredienteId]);
            }

            $normalized[] = [
                'ingrediente_id' => $ingredienteId,
                'cantidad_requerida' => $cantidad,
            ];
        }

        RecetaModel::syncProductoReceta($productoId, $normalized);

        Response::success([
            'producto' => ProductoModel::findById($productoId),
            'receta' => RecetaModel::byProducto($productoId),
        ], 'Receta actualizada');
    }
}
