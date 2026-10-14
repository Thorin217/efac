<?php

namespace Exactum\Efac\Models\Document;

use Exactum\Efac\Models\External\DteType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class DteNumberControl extends Model
{
    protected $fillable = [
        'emitter_entity_id',
        'dte_type_id',
        'ambiente',
        'year',
        'next_number',
    ];

    public function dteType(): BelongsTo
    {
        return $this->belongsTo(DteType::class);
    }

    /**
     * Devuelve el siguiente numero (entero, sin padding) para esta
     * combinacion de empresa + tipo de DTE + ambiente + anio, de forma
     * atomica (lockForUpdate evita que dos creaciones casi simultaneas
     * repitan el mismo correlativo).
     *
     * Si todavia no existe fila para la combinacion -- primer DTE de un
     * anio nuevo, o primer DTE de un ambiente que recien se activo -- se
     * inicializa con $currentMechanism(), que debe devolver la cantidad de
     * DTE ya emitidos para esa combinacion segun el mecanismo anterior
     * (conteo en vivo), preservando la continuidad de numeros ya emitidos.
     */
    public static function nextFor(int $emitterEntityId, int $dteTypeId, string $ambiente, int $year, callable $currentMechanism): int
    {
        return DB::transaction(function () use ($emitterEntityId, $dteTypeId, $ambiente, $year, $currentMechanism) {
            $keys = [
                'emitter_entity_id' => $emitterEntityId,
                'dte_type_id' => $dteTypeId,
                'ambiente' => $ambiente,
                'year' => $year,
            ];

            $row = self::where($keys)->lockForUpdate()->first();

            if (!$row) {
                $current = $currentMechanism() + 1;

                try {
                    self::create([...$keys, 'next_number' => $current + 1]);
                } catch (QueryException $e) {
                    // Otra transaccion concurrente ya creo la fila (choque
                    // contra el unique) -- se descarta $current y se vuelve
                    // a leer la fila ya existente, bloqueada.
                    $row = self::where($keys)->lockForUpdate()->first();
                    $current = $row->next_number;
                    $row->increment('next_number');
                }

                return $current;
            }

            $current = $row->next_number;
            $row->increment('next_number');

            return $current;
        });
    }
}
