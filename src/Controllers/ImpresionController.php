<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Middleware\AuthMiddleware;
use App\Core\Request;
use App\Core\Response;
use App\Models\CategoriaModel;
use App\Models\ImpresionConfigModel;

final class ImpresionController
{
    public function getConfig(Request $request): void
    {
        AuthMiddleware::handle($request);

        $config = ImpresionConfigModel::get();
        $encabezados = $this->decodeLineArray($config['ticket_encabezados_json'] ?? null);
        $pies = $this->decodeLineArray($config['ticket_pies_json'] ?? null);

        Response::success([
            'config' => $this->buildConfigResponse($config, $encabezados, $pies),
            'categorias' => CategoriaModel::allWithPrintConfig(),
        ]);
    }

    public function updateConfig(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'productos.editar');

        $data = [
            'usar_impresora_unica' => (bool) $request->input('usar_impresora_unica', false),
            'impresora_unica' => $this->normalizeNullableText($request->input('impresora_unica')),
            'impresora_pagos' => $this->normalizeNullableText($request->input('impresora_pagos')),
            'impresora_comanda_general' => $this->normalizeNullableText($request->input('impresora_comanda_general')),
            'impresora_comanda_cocina' => $this->normalizeNullableText($request->input('impresora_comanda_cocina')),
            'impresora_comanda_bar' => $this->normalizeNullableText($request->input('impresora_comanda_bar')),
            'impresora_cortes' => $this->normalizeNullableText($request->input('impresora_cortes')),
            'establecimiento' => $this->normalizeNullableText($request->input('establecimiento'), 150),
            'sucursal' => $this->normalizeNullableText($request->input('sucursal'), 80),
            'direccion' => $this->normalizeNullableText($request->input('direccion'), 255),
            'telefono' => $this->normalizeNullableText($request->input('telefono'), 30),
            'celular' => $this->normalizeNullableText($request->input('celular'), 30),
            'rfc' => $this->normalizeNullableText($request->input('rfc'), 20),
            'ticket_texto_encabezado' => $this->normalizeNullableText($request->input('ticket_texto_encabezado'), 255),
            'ticket_texto_pie' => $this->normalizeNullableText($request->input('ticket_texto_pie'), 255),
        ];

        $impresoraCobros = $this->normalizeNullableText($request->input('impresora_cobros'));
        if ($impresoraCobros !== null) {
            $data['impresora_pagos'] = $impresoraCobros;
        }

        $impresoraCuentas = $this->normalizeNullableText($request->input('impresora_cuentas'));
        if ($impresoraCuentas !== null) {
            $data['impresora_comanda_general'] = $impresoraCuentas;
        }

        $impresoraCortes = $this->normalizeNullableText($request->input('impresora_cortes'));
        if ($impresoraCortes !== null) {
            $data['impresora_cortes'] = $impresoraCortes;
        }

        if ($request->has('comandain')) {
            $data['usar_impresora_unica'] = (bool) $request->input('comandain');
        }

        $encabezados = $this->normalizeLineArray(
            $request->input('ticket_encabezados', $request->input('headers')),
            'header_',
            $request
        );
        $pies = $this->normalizeLineArray(
            $request->input('ticket_pies', $request->input('footers')),
            'footer_',
            $request
        );

        $data['ticket_encabezados_json'] = !empty($encabezados) ? (string) json_encode($encabezados, JSON_UNESCAPED_UNICODE) : null;
        $data['ticket_pies_json'] = !empty($pies) ? (string) json_encode($pies, JSON_UNESCAPED_UNICODE) : null;

        if ($data['ticket_texto_encabezado'] === null && !empty($encabezados)) {
            $data['ticket_texto_encabezado'] = $encabezados[0];
        }

        if ($data['ticket_texto_pie'] === null && !empty($pies)) {
            $data['ticket_texto_pie'] = $pies[0];
        }

        if ($data['usar_impresora_unica'] && ($data['impresora_unica'] === null || $data['impresora_unica'] === '')) {
            Response::error('impresora_unica es requerida cuando usar_impresora_unica=true', 422);
        }

        ImpresionConfigModel::update($data);

        $saved = ImpresionConfigModel::get();
        $savedEncabezados = $this->decodeLineArray($saved['ticket_encabezados_json'] ?? null);
        $savedPies = $this->decodeLineArray($saved['ticket_pies_json'] ?? null);

        Response::success($this->buildConfigResponse($saved, $savedEncabezados, $savedPies), 'Configuracion de impresion actualizada');
    }

    public function listCategoriaImpresion(Request $request): void
    {
        AuthMiddleware::handle($request);

        $soloActivos = filter_var($request->query('activo', false), FILTER_VALIDATE_BOOLEAN);
        Response::success(CategoriaModel::allWithPrintConfig($soloActivos));
    }

    public function updateCategoriaImpresion(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'productos.editar');

        $id = (int) $request->param('id');
        $categoria = CategoriaModel::findById($id);

        if ($categoria === null) {
            Response::notFound('Categoria no encontrada');
        }

        $area = strtolower(trim((string) $request->input('area_preparacion', $categoria['area_preparacion'] ?? 'general')));
        if (!in_array($area, ['general', 'cocina', 'bar'], true)) {
            Response::error('area_preparacion invalida', 422);
        }

        $usaDefault = $request->has('usa_impresora_default')
            ? (bool) $request->input('usa_impresora_default')
            : ((int) ($categoria['usa_impresora_default'] ?? 1) === 1);

        $impresora = $request->has('impresora_nombre')
            ? $this->normalizeNullableText($request->input('impresora_nombre'))
            : (($categoria['impresora_nombre'] ?? null) !== null ? (string) $categoria['impresora_nombre'] : null);

        if (!$usaDefault && ($impresora === null || $impresora === '')) {
            Response::error('impresora_nombre es requerida cuando usa_impresora_default=false', 422);
        }

        CategoriaModel::updatePrintConfig($id, $area, $usaDefault, $impresora);

        Response::success(CategoriaModel::findById($id), 'Configuracion de impresion de categoria actualizada');
    }

    private function normalizeNullableText(mixed $value, int $maxLen = 120): ?string
    {
        if ($value === null) {
            return null;
        }

        $text = trim((string) $value);
        if ($text === '') {
            return null;
        }

        if (strlen($text) > $maxLen) {
            Response::error("Campo excede longitud maxima de {$maxLen}", 422);
        }

        return $text;
    }

    private function normalizeLineArray(mixed $value, string $legacyPrefix, Request $request): array
    {
        $lines = [];

        if (is_array($value)) {
            foreach ($value as $line) {
                $text = $this->normalizeNullableText($line, 120);
                if ($text !== null) {
                    $lines[] = $text;
                }
                if (count($lines) >= 10) {
                    break;
                }
            }
            return $lines;
        }

        if ($value !== null && is_string($value) && trim($value) !== '') {
            foreach (preg_split('/\r\n|\r|\n/', $value) as $line) {
                $text = $this->normalizeNullableText($line, 120);
                if ($text !== null) {
                    $lines[] = $text;
                }
                if (count($lines) >= 10) {
                    break;
                }
            }
        }

        if (!empty($lines)) {
            return $lines;
        }

        for ($i = 1; $i <= 10; $i++) {
            $line = $this->normalizeNullableText($request->input($legacyPrefix . $i), 120);
            if ($line !== null) {
                $lines[] = $line;
            }
        }

        return $lines;
    }

    private function decodeLineArray(mixed $json): array
    {
        if (!is_string($json) || trim($json) === '') {
            return [];
        }

        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            return [];
        }

        $lines = [];
        foreach ($decoded as $line) {
            $text = trim((string) $line);
            if ($text !== '') {
                $lines[] = $text;
            }
            if (count($lines) >= 10) {
                break;
            }
        }

        return $lines;
    }

    private function buildConfigResponse(array $config, array $encabezados, array $pies): array
    {
        $legacyHeaders = [];
        $legacyFooters = [];

        for ($i = 1; $i <= 10; $i++) {
            $legacyHeaders['header_' . $i] = $encabezados[$i - 1] ?? null;
            $legacyFooters['footer_' . $i] = $pies[$i - 1] ?? null;
        }

        return array_merge($config, [
            'ticket_encabezados' => $encabezados,
            'ticket_pies' => $pies,
            'comandain' => (int) ($config['usar_impresora_unica'] ?? 0),
            'impresora_cobros' => $config['impresora_pagos'] ?? null,
            'impresora_cuentas' => $config['impresora_comanda_general'] ?? null,
            'establecimiento_config' => $config['establecimiento'] ?? null,
        ], $legacyHeaders, $legacyFooters);
    }
}
