<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Middleware\AuthMiddleware;
use App\Core\Request;
use App\Core\Response;
use App\Models\IngredienteModel;

final class IngredientesController
{
    private function includeBase(Request $request): bool
    {
        return filter_var($request->query('incluir_base', false), FILTER_VALIDATE_BOOLEAN);
    }

    private function presentIngrediente(array $ingrediente, bool $includeBase = false): array
    {
        $factor = (float) ($ingrediente['factor_unidad'] ?? 1.0);
        $usaUnidad = (int) ($ingrediente['usa_unidad'] ?? 0) === 1;

        if ($usaUnidad && $factor > 0) {
            $stockActualBase = (float) $ingrediente['stock_actual'];
            $stockMinimoBase = (float) $ingrediente['stock_minimo'];
            $unidadBase = (string) $ingrediente['unidad'];

            // Para ingredientes porcionados, el inventario visible se maneja en unidades.
            $ingrediente['stock_actual'] = round($stockActualBase / $factor, 3);
            $ingrediente['stock_minimo'] = round($stockMinimoBase / $factor, 3);
            $ingrediente['unidad'] = (string) ($ingrediente['unidad_uso'] ?? 'unidad');

            if ($includeBase) {
                $ingrediente['stock_actual_base'] = $stockActualBase;
                $ingrediente['stock_minimo_base'] = $stockMinimoBase;
                $ingrediente['unidad_base'] = $unidadBase;
            }
        }

        return $ingrediente;
    }

    private function presentMovimiento(array $movimiento, array $ingrediente, bool $includeBase = false): array
    {
        $factor = (float) ($ingrediente['factor_unidad'] ?? 1.0);
        $usaUnidad = (int) ($ingrediente['usa_unidad'] ?? 0) === 1;

        if ($usaUnidad && $factor > 0) {
            $cantidadBase = (float) $movimiento['cantidad'];
            $movimiento['cantidad'] = round($cantidadBase / $factor, 3);
            $movimiento['unidad'] = (string) ($ingrediente['unidad_uso'] ?? 'unidad');

            if ($includeBase) {
                $movimiento['cantidad_base'] = $cantidadBase;
                $movimiento['unidad_base'] = (string) $ingrediente['unidad'];
            }
        } else {
            $movimiento['unidad'] = (string) $ingrediente['unidad'];
        }

        return $movimiento;
    }

    public function index(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'inventario.ver');
        $includeBase = $this->includeBase($request);

        $activo = $request->query('activo');
        $filter = $activo !== null ? (bool) (int) $activo : null;

        $ingredientes = IngredienteModel::all($filter);
        $ingredientes = array_map(fn (array $i): array => $this->presentIngrediente($i, $includeBase), $ingredientes);

        Response::success($ingredientes);
    }

    public function show(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'inventario.ver');
        $includeBase = $this->includeBase($request);
        $id = (int) $request->param('id');

        $ingrediente = IngredienteModel::findById($id);
        if ($ingrediente === null) {
            Response::notFound('Ingrediente no encontrado');
        }

        $movimientos = array_slice(IngredienteModel::movimientos($id), 0, 20);
        $movimientos = array_map(
            fn (array $m): array => $this->presentMovimiento($m, $ingrediente, $includeBase),
            $movimientos
        );
        $ingrediente['movimientos_recientes'] = $movimientos;
        $ingrediente = $this->presentIngrediente($ingrediente, $includeBase);

        Response::success($ingrediente);
    }

    public function store(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'inventario.movimientos');

        $nombre = trim((string) $request->input('nombre', ''));
        $unidad = trim((string) $request->input('unidad', ''));
        $usaUnidad = (bool) $request->input('usa_unidad', false);
        $unidadUso = $request->input('unidad_uso') !== null
            ? trim((string) $request->input('unidad_uso'))
            : null;
        $factorUnidad = (float) $request->input('factor_unidad', 1.0);
        $stockInicial = (float) $request->input('stock_actual', 0);
        $stockMinimo = (float) $request->input('stock_minimo', 0);

        if ($nombre === '' || $unidad === '') {
            Response::error('nombre y unidad son requeridos', 422);
        }

        if ($stockInicial < 0 || $stockMinimo < 0) {
            Response::error('stock_actual y stock_minimo no pueden ser negativos', 422);
        }

        if ($usaUnidad) {
            if ($unidadUso === null || $unidadUso === '') {
                Response::error('unidad_uso es requerida cuando usa_unidad=true', 422);
            }

            if ($factorUnidad <= 0) {
                Response::error('factor_unidad debe ser mayor a 0', 422);
            }
        } else {
            $unidadUso = null;
            $factorUnidad = 1.0;
        }

        // Si usa_unidad=true la captura de stock se interpreta en unidades de uso.
        $stockInicialBase = $usaUnidad ? ($stockInicial * $factorUnidad) : $stockInicial;
        $stockMinimoBase = $usaUnidad ? ($stockMinimo * $factorUnidad) : $stockMinimo;

        $id = IngredienteModel::create(
            $nombre,
            $unidad,
            $stockInicialBase,
            $stockMinimoBase,
            $usaUnidad,
            $unidadUso,
            $factorUnidad
        );

        if ($stockInicialBase > 0) {
            IngredienteModel::registrarMovimiento(
                $id,
                'entrada',
                $stockInicialBase,
                'Stock inicial',
                'manual',
                null,
                (int) $claims->sub
            );
        }

        $ingrediente = IngredienteModel::findById($id);
        Response::created($this->presentIngrediente($ingrediente, false), 'Ingrediente creado');
    }

    public function update(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'inventario.movimientos');

        $id = (int) $request->param('id');
        $ingredienteActual = IngredienteModel::findById($id);
        if ($ingredienteActual === null) {
            Response::notFound('Ingrediente no encontrado');
        }

        $fields = [];

        if ($request->has('nombre')) {
            $nombre = trim((string) $request->input('nombre'));
            if ($nombre === '') {
                Response::error('nombre no puede estar vacío', 422);
            }
            $fields['nombre'] = $nombre;
        }

        if ($request->has('unidad')) {
            $unidad = trim((string) $request->input('unidad'));
            if ($unidad === '') {
                Response::error('unidad no puede estar vacía', 422);
            }
            $fields['unidad'] = $unidad;
        }

        if ($request->has('usa_unidad')) {
            $fields['usa_unidad'] = (bool) $request->input('usa_unidad') ? 1 : 0;
        }

        if ($request->has('unidad_uso')) {
            $unidadUso = trim((string) $request->input('unidad_uso'));
            $fields['unidad_uso'] = $unidadUso !== '' ? $unidadUso : null;
        }

        if ($request->has('factor_unidad')) {
            $factorUnidad = (float) $request->input('factor_unidad');
            if ($factorUnidad <= 0) {
                Response::error('factor_unidad debe ser mayor a 0', 422);
            }
            $fields['factor_unidad'] = $factorUnidad;
        }

        if ($request->has('stock_minimo')) {
            $stockMinimo = (float) $request->input('stock_minimo');
            if ($stockMinimo < 0) {
                Response::error('stock_minimo no puede ser negativo', 422);
            }
            $fields['stock_minimo'] = $stockMinimo;
        }

        $usaUnidadFinal = array_key_exists('usa_unidad', $fields)
            ? ((int) $fields['usa_unidad'] === 1)
            : ((int) $ingredienteActual['usa_unidad'] === 1);

        $unidadUsoFinal = array_key_exists('unidad_uso', $fields)
            ? $fields['unidad_uso']
            : ($ingredienteActual['unidad_uso'] ?? null);

        $factorUnidadFinal = array_key_exists('factor_unidad', $fields)
            ? (float) $fields['factor_unidad']
            : (float) ($ingredienteActual['factor_unidad'] ?? 1.0);

        if ($usaUnidadFinal) {
            if ($unidadUsoFinal === null || trim((string) $unidadUsoFinal) === '') {
                Response::error('unidad_uso es requerida cuando usa_unidad=true', 422);
            }

            if ($factorUnidadFinal <= 0) {
                Response::error('factor_unidad debe ser mayor a 0', 422);
            }
        } else {
            $fields['unidad_uso'] = null;
            $fields['factor_unidad'] = 1.0;
        }

        if (array_key_exists('stock_minimo', $fields) && $usaUnidadFinal) {
            $fields['stock_minimo'] = (float) $fields['stock_minimo'] * $factorUnidadFinal;
        }

        IngredienteModel::update($id, $fields);
        IngredienteModel::syncFactorConsumoEnRecetas($id);
        $ingredienteActualizado = IngredienteModel::findById($id);
        Response::success($this->presentIngrediente($ingredienteActualizado, false), 'Ingrediente actualizado');
    }

    public function toggle(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'inventario.movimientos');

        $id = (int) $request->param('id');
        if (IngredienteModel::findById($id) === null) {
            Response::notFound('Ingrediente no encontrado');
        }

        IngredienteModel::toggleActivo($id);
        $ingrediente = IngredienteModel::findById($id);
        Response::success($this->presentIngrediente($ingrediente, false), 'Estado actualizado');
    }

    public function movimientos(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'inventario.ver');
        $includeBase = $this->includeBase($request);
        $id = (int) $request->param('id');

        $ingrediente = IngredienteModel::findById($id);
        if ($ingrediente === null) {
            Response::notFound('Ingrediente no encontrado');
        }

        $movimientos = IngredienteModel::movimientos($id);
        $movimientos = array_map(
            fn (array $m): array => $this->presentMovimiento($m, $ingrediente, $includeBase),
            $movimientos
        );

        Response::success($movimientos);
    }

    public function registrarMovimiento(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'inventario.movimientos');
        $includeBase = $this->includeBase($request);

        $id = (int) $request->param('id');
        if (IngredienteModel::findById($id) === null) {
            Response::notFound('Ingrediente no encontrado');
        }

        $ingrediente = IngredienteModel::findById($id);
        $tipo = (string) $request->input('tipo', '');
        $cantidad = (float) $request->input('cantidad', 0);
        $motivo = $request->input('motivo') !== null ? trim((string) $request->input('motivo')) : null;

        if (!in_array($tipo, ['entrada', 'salida'], true)) {
            Response::error('tipo debe ser entrada o salida', 422);
        }

        if ($cantidad <= 0) {
            Response::error('cantidad debe ser mayor a 0', 422);
        }

        $factorUnidad = (float) ($ingrediente['factor_unidad'] ?? 1.0);
        $usaUnidad = (int) ($ingrediente['usa_unidad'] ?? 0) === 1;
        // Si usa_unidad=true, cantidad se captura en unidades y se convierte a base.
        $cantidadBase = $usaUnidad ? ($cantidad * $factorUnidad) : $cantidad;

        try {
            $movId = IngredienteModel::registrarMovimiento(
                $id,
                $tipo,
                $cantidadBase,
                $motivo,
                'manual',
                null,
                (int) $claims->sub
            );
        } catch (\PDOException $e) {
            Response::error($e->getMessage(), 422);
        }

        $responseData = [
            'movimiento_id' => $movId,
            'cantidad_capturada' => $cantidad,
            'ingrediente' => $this->presentIngrediente(IngredienteModel::findById($id), $includeBase),
        ];

        if ($includeBase) {
            $responseData['cantidad_base'] = round($cantidadBase, 3);
        }

        Response::created($responseData, 'Movimiento registrado');
    }
}
