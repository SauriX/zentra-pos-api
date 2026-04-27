<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class ImpresionConfigModel
{
    public static function get(): array
    {
        $db = Database::getInstance();
        $stmt = $db->query('SELECT * FROM impresion_config WHERE id = 1 LIMIT 1');
        $row = $stmt->fetch();

        if ($row !== false) {
            return $row;
        }

        $db->exec('INSERT INTO impresion_config (id) VALUES (1)');
        $stmt = $db->query('SELECT * FROM impresion_config WHERE id = 1 LIMIT 1');
        return $stmt->fetch() ?: [];
    }

    public static function update(array $data): bool
    {
        $db = Database::getInstance();
        $stmt = $db->prepare(
            'UPDATE impresion_config
             SET usar_impresora_unica = ?,
                 impresora_unica = ?,
                 impresora_pagos = ?,
                 impresora_comanda_general = ?,
                 impresora_comanda_cocina = ?,
                 impresora_comanda_bar = ?,
                 impresora_cortes = ?,
                 establecimiento = ?,
                 sucursal = ?,
                 direccion = ?,
                 telefono = ?,
                 celular = ?,
                 rfc = ?,
                 ticket_texto_encabezado = ?,
                 ticket_texto_pie = ?,
                 ticket_encabezados_json = ?,
                 ticket_pies_json = ?
             WHERE id = 1'
        );

        return $stmt->execute([
            !empty($data['usar_impresora_unica']) ? 1 : 0,
            $data['impresora_unica'] ?? null,
            $data['impresora_pagos'] ?? null,
            $data['impresora_comanda_general'] ?? null,
            $data['impresora_comanda_cocina'] ?? null,
            $data['impresora_comanda_bar'] ?? null,
            $data['impresora_cortes'] ?? null,
            $data['establecimiento'] ?? null,
            $data['sucursal'] ?? null,
            $data['direccion'] ?? null,
            $data['telefono'] ?? null,
            $data['celular'] ?? null,
            $data['rfc'] ?? null,
            $data['ticket_texto_encabezado'] ?? null,
            $data['ticket_texto_pie'] ?? null,
            $data['ticket_encabezados_json'] ?? null,
            $data['ticket_pies_json'] ?? null,
        ]);
    }
}
