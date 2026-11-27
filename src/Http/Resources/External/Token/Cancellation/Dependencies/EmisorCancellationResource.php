<?php

namespace Exactum\Efac\Http\Resources\External\Token\Cancellation\Dependencies;

use Illuminate\Http\Resources\Json\JsonResource;

class EmisorCancellationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        $subsidiary = $this->resource->salePoint->subsidiary;
        $entity = $subsidiary->emitterEntity->entity;

        $data = [
            'nit' => $entity->docClientTypes()->where('default', true)->first()->pivot->value,
            'nombre' => $entity->name,
            'tipoEstablecimiento' => $subsidiary->establishmentType->goes_id,
            'nomEstablecimiento' => $subsidiary->name,
            'codEstableMH' => $subsidiary->goes_id,
            'codEstable' => $subsidiary->code,
            'codPuntoVentaMH' => $this->resource->salePoint->goes_id,
            'codPuntoVenta' => $this->resource->salePoint->code,
            'telefono' => $entity->phones->first()?->value ?: null,
            'correo' => $entity->email,
        ];

        // v3 (Normativa DTE 2.0): el emisor ya no lleva tipo ni nombre de
        // establecimiento.
        if ((int) config('efac.cancellation_version') >= 3) {
            unset($data['tipoEstablecimiento'], $data['nomEstablecimiento']);
            $data['nombre'] = mb_substr((string) $data['nombre'], 0, 250);
            $data['telefono'] = $data['telefono'] === null ? null : mb_substr((string) $data['telefono'], 0, 30);
        }

        return $data;
    }
}
