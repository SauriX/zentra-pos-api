<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Middleware\AuthMiddleware;
use App\Core\Request;
use App\Core\Response;
use App\Models\CategoriaModel;
use App\Models\IngredienteModel;
use App\Models\ProductoPaqueteModel;
use App\Models\ProductoImagenModel;
use App\Models\ProductoModel;
use App\Models\RecetaModel;

final class ProductosController
{
    public function index(Request $request): void
    {
        AuthMiddleware::handle($request);

        $activo = $request->query('activo');
        $filter = $activo !== null ? (bool) (int) $activo : null;

        Response::success(ProductoModel::all($filter));
    }

    public function show(Request $request): void
    {
        AuthMiddleware::handle($request);
        $id      = (int) $request->param('id');
        $producto = ProductoModel::findById($id);

        if ($producto === null) {
            Response::notFound('Producto no encontrado');
        }

        Response::success($producto);
    }

    public function store(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'productos.editar');

        $errors = $this->validate($request->all());
        if (!empty($errors)) {
            Response::error('Datos inválidos', 422, $errors);
        }

        $categoriaId = (int) $request->input('categoria_id');
        $nombre      = trim((string) $request->input('nombre'));
        $precio      = (float) $request->input('precio');
        $tipo        = (string) $request->input('tipo', 'producto');
        $inventariable = (bool) $request->input('inventariable', false);
        $unidadStock = $request->input('unidad_stock') !== null ? trim((string) $request->input('unidad_stock')) : null;
        $stockActual = (float) $request->input('stock_actual', 0);
        $stockMinimo = (float) $request->input('stock_minimo', 0);

        if (!in_array($tipo, ['producto', 'extra', 'sin', 'paquete'], true)) {
            Response::error('tipo inválido', 422);
        }

        if (CategoriaModel::findById($categoriaId) === null) {
            Response::error('Categoría no encontrada', 422);
        }

        if ($inventariable) {
            if ($unidadStock === null || $unidadStock === '') {
                Response::error('unidad_stock es requerida para productos inventariables', 422);
            }

            if ($stockActual < 0 || $stockMinimo < 0) {
                Response::error('stock_actual y stock_minimo no pueden ser negativos', 422);
            }
        } else {
            $unidadStock = null;
            $stockActual = 0;
            $stockMinimo = 0;
        }

        $id = ProductoModel::createWithTipo(
            $categoriaId,
            $nombre,
            $precio,
            $tipo,
            $inventariable,
            $unidadStock,
            $stockActual,
            $stockMinimo
        );

        if ($request->has('ingredientes')) {
            $ingredientes = $this->normalizeIngredientesPayload((int) $id, $request->input('ingredientes', []));
            RecetaModel::syncProductoReceta((int) $id, $ingredientes);
        }

        if ($request->has('componentes')) {
            if ($tipo !== 'paquete') {
                Response::error('componentes solo se permite cuando el producto es de tipo paquete', 422);
            }

            $componentes = $this->normalizeComponentesPayload((int) $id, $request->input('componentes', []));
            ProductoPaqueteModel::sync((int) $id, $componentes);
        }

        $response = ['producto' => ProductoModel::findById((int) $id)];

        if ($request->has('ingredientes')) {
            $response['receta'] = RecetaModel::byProducto((int) $id);
        }

        if ($request->has('componentes')) {
            $response['componentes'] = ProductoPaqueteModel::byPaqueteId((int) $id);
        }

        Response::created($response, 'Producto creado');
    }

    public function update(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'productos.editar');

        $id      = (int) $request->param('id');
        $producto = ProductoModel::findById($id);

        if ($producto === null) {
            Response::notFound('Producto no encontrado');
        }

        $fields = [];

        if ($request->has('categoria_id')) {
            $catId = (int) $request->input('categoria_id');
            if (CategoriaModel::findById($catId) === null) {
                Response::error('Categoría no encontrada', 422);
            }
            $fields['categoria_id'] = $catId;
        }

        if ($request->has('nombre')) {
            $nombre = trim((string) $request->input('nombre'));
            if ($nombre === '') {
                Response::error('El nombre no puede estar vacío', 422);
            }
            $fields['nombre'] = $nombre;
        }

        if ($request->has('precio')) {
            $precio = (float) $request->input('precio');
            if ($precio < 0) {
                Response::error('El precio no puede ser negativo', 422);
            }
            $fields['precio'] = $precio;
        }

        if ($request->has('tipo')) {
            $tipo = (string) $request->input('tipo');
            if (!in_array($tipo, ['producto', 'extra', 'sin', 'paquete'], true)) {
                Response::error('tipo inválido', 422);
            }
            $fields['tipo'] = $tipo;
        }

        if ($request->has('inventariable')) {
            $fields['inventariable'] = (bool) $request->input('inventariable') ? 1 : 0;
        }

        if ($request->has('unidad_stock')) {
            $unidadStock = trim((string) $request->input('unidad_stock'));
            $fields['unidad_stock'] = $unidadStock !== '' ? $unidadStock : null;
        }

        if ($request->has('stock_actual')) {
            $stockActual = (float) $request->input('stock_actual');
            if ($stockActual < 0) {
                Response::error('stock_actual no puede ser negativo', 422);
            }
            $fields['stock_actual'] = $stockActual;
        }

        if ($request->has('stock_minimo')) {
            $stockMinimo = (float) $request->input('stock_minimo');
            if ($stockMinimo < 0) {
                Response::error('stock_minimo no puede ser negativo', 422);
            }
            $fields['stock_minimo'] = $stockMinimo;
        }

        $inventariableFinal = array_key_exists('inventariable', $fields)
            ? ((int) $fields['inventariable'] === 1)
            : ((int) ($producto['inventariable'] ?? 0) === 1);

        $unidadStockFinal = array_key_exists('unidad_stock', $fields)
            ? $fields['unidad_stock']
            : ($producto['unidad_stock'] ?? null);

        if ($inventariableFinal && ($unidadStockFinal === null || trim((string) $unidadStockFinal) === '')) {
            Response::error('unidad_stock es requerida para productos inventariables', 422);
        }

        if (!$inventariableFinal) {
            $fields['unidad_stock'] = null;
            if (!array_key_exists('stock_actual', $fields)) {
                $fields['stock_actual'] = 0;
            }
            if (!array_key_exists('stock_minimo', $fields)) {
                $fields['stock_minimo'] = 0;
            }
        }

        $tipoFinal = (string) ($fields['tipo'] ?? $producto['tipo'] ?? 'producto');

        if ($request->has('componentes') && $tipoFinal !== 'paquete') {
            Response::error('componentes solo se permite cuando el producto es de tipo paquete', 422);
        }

        ProductoModel::update($id, $fields);

        if ($request->has('ingredientes')) {
            $ingredientes = $this->normalizeIngredientesPayload($id, $request->input('ingredientes', []));
            RecetaModel::syncProductoReceta($id, $ingredientes);
        }

        if ($request->has('componentes')) {
            $componentes = $this->normalizeComponentesPayload($id, $request->input('componentes', []));
            ProductoPaqueteModel::sync($id, $componentes);
        }

        $response = ['producto' => ProductoModel::findById($id)];

        if ($request->has('ingredientes')) {
            $response['receta'] = RecetaModel::byProducto($id);
        }

        if ($request->has('componentes')) {
            $response['componentes'] = ProductoPaqueteModel::byPaqueteId($id);
        }

        Response::success($response, 'Producto actualizado');
    }

    public function destroy(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'productos.editar');

        $id = (int) $request->param('id');

        if (ProductoModel::findById($id) === null) {
            Response::notFound('Producto no encontrado');
        }

        try {
            ProductoModel::delete($id);
            Response::noContent();
        } catch (\PDOException $e) {
            Response::error('No se puede eliminar: el producto tiene ventas asociadas', 409);
        }
    }

    public function toggle(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'productos.editar');

        $id = (int) $request->param('id');

        if (ProductoModel::findById($id) === null) {
            Response::notFound('Producto no encontrado');
        }

        ProductoModel::toggleActivo($id);
        Response::success(ProductoModel::findById($id), 'Estado actualizado');
    }

    private function validate(array $data): array
    {
        $errors = [];

        if (empty($data['categoria_id'])) {
            $errors['categoria_id'] = 'La categoría es requerida';
        }

        if (empty($data['nombre'])) {
            $errors['nombre'] = 'El nombre es requerido';
        }

        if (!isset($data['precio']) || (float) $data['precio'] < 0) {
            $errors['precio'] = 'El precio es requerido y debe ser >= 0';
        }

        if (isset($data['tipo']) && !in_array((string) $data['tipo'], ['producto', 'extra', 'sin', 'paquete'], true)) {
            $errors['tipo'] = 'tipo debe ser producto, extra, sin o paquete';
        }

        $inventariable = isset($data['inventariable'])
            ? (bool) $data['inventariable']
            : false;

        if ($inventariable) {
            if (empty($data['unidad_stock'])) {
                $errors['unidad_stock'] = 'unidad_stock es requerida cuando inventariable=true';
            }

            if (isset($data['stock_actual']) && (float) $data['stock_actual'] < 0) {
                $errors['stock_actual'] = 'stock_actual debe ser >= 0';
            }

            if (isset($data['stock_minimo']) && (float) $data['stock_minimo'] < 0) {
                $errors['stock_minimo'] = 'stock_minimo debe ser >= 0';
            }
        }

        return $errors;
    }

    public function getPaqueteComponentes(Request $request): void
    {
        AuthMiddleware::handle($request);

        $id = (int) $request->param('id');
        $producto = ProductoModel::findById($id);

        if ($producto === null) {
            Response::notFound('Producto no encontrado');
        }

        if (($producto['tipo'] ?? 'producto') !== 'paquete') {
            Response::error('El producto no es de tipo paquete', 422);
        }

        Response::success([
            'producto' => $producto,
            'componentes' => ProductoPaqueteModel::byPaqueteId($id),
        ]);
    }

    public function syncPaqueteComponentes(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'productos.editar');

        $id = (int) $request->param('id');
        $producto = ProductoModel::findById($id);

        if ($producto === null) {
            Response::notFound('Producto no encontrado');
        }

        if (($producto['tipo'] ?? 'producto') !== 'paquete') {
            Response::error('El producto no es de tipo paquete', 422);
        }

        $normalized = $this->normalizeComponentesPayload($id, $request->input('componentes', []));

        ProductoPaqueteModel::sync($id, $normalized);

        Response::success([
            'producto' => ProductoModel::findById($id),
            'componentes' => ProductoPaqueteModel::byPaqueteId($id),
        ], 'Componentes de paquete actualizados');
    }

    public function getImagen(Request $request): void
    {
        AuthMiddleware::handle($request);

        $id = (int) $request->param('id');
        if (ProductoModel::findById($id) === null) {
            Response::notFound('Producto no encontrado');
        }

        $imagen = ProductoImagenModel::findByProductoId($id);
        if ($imagen === null) {
            Response::notFound('El producto no tiene imagen');
        }

        $base64 = base64_encode((string) $imagen['data']);

        Response::success([
            'producto_id' => (int) $imagen['producto_id'],
            'mime_type' => (string) $imagen['mime_type'],
            'filename' => $imagen['filename'],
            'size_bytes' => (int) $imagen['size_bytes'],
            'image_base64' => $base64,
            'data_uri' => 'data:' . $imagen['mime_type'] . ';base64,' . $base64,
            'updated_at' => $imagen['updated_at'],
        ]);
    }

    public function upsertImagen(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'productos.editar');

        $id = (int) $request->param('id');
        if (ProductoModel::findById($id) === null) {
            Response::notFound('Producto no encontrado');
        }

        $raw = trim((string) $request->input('image_base64', ''));
        if ($raw === '') {
            Response::error('image_base64 es requerido', 422);
        }

        $mimeType = trim((string) $request->input('mime_type', ''));
        if (str_starts_with($raw, 'data:')) {
            $parts = explode(',', $raw, 2);
            if (count($parts) !== 2) {
                Response::error('Formato data URI inválido', 422);
            }

            $meta = $parts[0];
            $raw = $parts[1];
            if (preg_match('/^data:([^;]+);base64$/', $meta, $m) === 1) {
                $mimeType = $mimeType !== '' ? $mimeType : $m[1];
            }
        }

        if ($mimeType === '') {
            Response::error('mime_type es requerido', 422);
        }

        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        if (!in_array($mimeType, $allowedMimes, true)) {
            Response::error('mime_type no permitido. Use image/jpeg, image/png, image/webp o image/gif', 422);
        }

        $binary = base64_decode($raw, true);
        if ($binary === false) {
            Response::error('image_base64 inválido', 422);
        }

        $sizeBytes = strlen($binary);
        $maxBytes = 2 * 1024 * 1024;
        if ($sizeBytes > $maxBytes) {
            Response::error('La imagen excede el límite de 2MB', 422);
        }

        $filenameInput = trim((string) $request->input('filename', ''));
        $filename = $filenameInput !== '' ? $filenameInput : null;

        ProductoImagenModel::upsert($id, $mimeType, $filename, $binary);

        Response::success([
            'producto_id' => $id,
            'mime_type' => $mimeType,
            'filename' => $filename,
            'size_bytes' => $sizeBytes,
            'has_imagen' => true,
        ], 'Imagen de producto guardada');
    }

    public function deleteImagen(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'productos.editar');

        $id = (int) $request->param('id');
        if (ProductoModel::findById($id) === null) {
            Response::notFound('Producto no encontrado');
        }

        $imagen = ProductoImagenModel::findByProductoId($id);
        if ($imagen === null) {
            Response::notFound('El producto no tiene imagen');
        }

        ProductoImagenModel::deleteByProductoId($id);
        Response::success(['producto_id' => $id, 'has_imagen' => false], 'Imagen eliminada');
    }

    private function normalizeIngredientesPayload(int $productoId, mixed $ingredientes): array
    {
        if (!is_array($ingredientes)) {
            Response::error('ingredientes debe ser un arreglo', 422);
        }

        $normalized = [];
        foreach ($ingredientes as $idx => $item) {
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

        return $normalized;
    }

    private function normalizeComponentesPayload(int $paqueteId, mixed $componentes): array
    {
        if (!is_array($componentes)) {
            Response::error('componentes debe ser un arreglo', 422);
        }

        $normalized = [];
        foreach ($componentes as $idx => $item) {
            $componenteId = (int) ($item['producto_componente_id'] ?? 0);
            $cantidad = (float) ($item['cantidad'] ?? 0);

            if ($componenteId <= 0 || $cantidad <= 0) {
                Response::error('Cada item requiere producto_componente_id y cantidad > 0', 422, ['index' => $idx]);
            }

            if ($componenteId === $paqueteId) {
                Response::error('Un paquete no puede incluirse a sí mismo', 422);
            }

            if (ProductoModel::findById($componenteId) === null) {
                Response::error('Producto componente no encontrado', 422, ['producto_componente_id' => $componenteId]);
            }

            $normalized[] = [
                'producto_componente_id' => $componenteId,
                'cantidad' => $cantidad,
            ];
        }

        return $normalized;
    }
}
