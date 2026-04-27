<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Models\CorteModel;
use App\Models\GastoModel;
use PDOException;

final class CorteService
{
    public function abrir(int $usuarioId, float $fondoInicial): array
    {
        $abierto = CorteModel::getAbierto();

        if ($abierto !== null) {
            return ['success' => false, 'message' => 'Ya existe un corte de caja abierto'];
        }

        $corteId = CorteModel::create($usuarioId, $fondoInicial);

        Logger::audit('cortes.abrir', [
            'corte_id' => $corteId,
            'usuario_id' => $usuarioId,
            'fondo_inicial' => $fondoInicial,
        ]);

        return ['success' => true, 'corte_id' => $corteId];
    }

    public function cerrar(int $corteId, float $efectivoContado, ?string $observaciones): array
    {
        $corte = CorteModel::findById($corteId);

        if ($corte === null) {
            return ['success' => false, 'message' => 'Corte no encontrado'];
        }

        if ($corte['estado'] !== 'abierto') {
            return ['success' => false, 'message' => 'El corte ya está cerrado'];
        }

        // Calculate totals from sales that happened during this cut
        $totales = CorteModel::calcularTotales($corteId);

        $totalEfectivo      = (float) ($totales['total_efectivo']      ?? 0.0);
        $totalTarjeta       = (float) ($totales['total_tarjeta']       ?? 0.0);
        $totalTransferencia = (float) ($totales['total_transferencia']  ?? 0.0);
        $totalVentas        = (float) ($totales['total_ventas']        ?? 0.0);
        $totalGastos        = GastoModel::totalByCorte($corteId);

        $fondoInicial = (float) $corte['fondo_inicial'];
        $diferencia   = round($efectivoContado - ($fondoInicial + $totalEfectivo - $totalGastos), 2);

        $ok = CorteModel::cerrar($corteId, [
            'total_ventas'              => $totalVentas,
            'total_pagos_efectivo'      => $totalEfectivo,
            'total_pagos_tarjeta'       => $totalTarjeta,
            'total_pagos_transferencia' => $totalTransferencia,
            'total_gastos'              => $totalGastos,
            'efectivo_contado'          => $efectivoContado,
            'diferencia'                => $diferencia,
            'observaciones'             => $observaciones,
        ]);

        if (!$ok) {
            return ['success' => false, 'message' => 'No se pudo cerrar el corte'];
        }

        Logger::audit('cortes.cerrar', [
            'corte_id' => $corteId,
            'efectivo_contado' => $efectivoContado,
            'diferencia' => $diferencia,
        ]);

        return [
            'success'    => true,
            'corte_id'   => $corteId,
            'diferencia' => $diferencia,
            'resumen'    => [
                'total_ventas'              => $totalVentas,
                'total_pagos_efectivo'      => $totalEfectivo,
                'total_pagos_tarjeta'       => $totalTarjeta,
                'total_pagos_transferencia' => $totalTransferencia,
                'total_gastos'              => $totalGastos,
                'fondo_inicial'             => $fondoInicial,
                'efectivo_esperado'         => round($fondoInicial + $totalEfectivo - $totalGastos, 2),
                'efectivo_contado'          => $efectivoContado,
                'diferencia'                => $diferencia,
            ],
        ];
    }
}
