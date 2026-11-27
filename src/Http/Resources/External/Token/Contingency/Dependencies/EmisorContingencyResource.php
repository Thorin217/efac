<?php

namespace Exactum\Efac\Http\Resources\External\Token\Contingency\Dependencies;

use Illuminate\Http\Resources\Json\JsonResource;

class EmisorContingencyResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        $defaultEntityDoc = $this->resource->salePoint->subsidiary->emitterEntity->entity->docClientTypes()->where('default', true)->first();
        $data = [
            'nit' => $defaultEntityDoc->pivot->value,
            'nombre' => $this->resource->salePoint->subsidiary->emitterEntity->entity->name,
            'nombreResponsable' => $this->resource->user->name,
            'tipoDocResponsable' => $defaultEntityDoc->goes_id,
            'numeroDocResponsable' => $defaultEntityDoc->pivot->value,
            'tipoEstablecimiento' => $this->resource->salePoint->subsidiary->establishmentType->goes_id,
            'codEstableMH' => $this->resource->salePoint->subsidiary->goes_id,
            'codPuntoVenta' => $this->resource->salePoint->goes_id,
            'telefono' => $this->resource->salePoint->subsidiary->emitterEntity->entity->phones->pluck('value')->implode(',')  ?: null,
            'correo' => $this->resource->salePoint->subsidiary->emitterEntity->entity->email,
        ];

        // v4 (Normativa DTE 2.0): codPuntoVenta pasa a codPuntoVentaMH;
        // telefono hasta 30 caracteres (se manda el primero) y nombre hasta 250.
        if ((int) config('efac.contingency_version') >= 4) {
            $entity = $this->resource->salePoint->subsidiary->emitterEntity->entity;
            $phone = $entity->phones->first()?->value;

            $data = [
                'nit' => $data['nit'],
                'nombre' => mb_substr((string) $data['nombre'], 0, 250),
                'nombreResponsable' => mb_substr((string) $data['nombreResponsable'], 0, 100),
                'tipoDocResponsable' => $data['tipoDocResponsable'],
                'numeroDocResponsable' => $data['numeroDocResponsable'],
                'tipoEstablecimiento' => $data['tipoEstablecimiento'],
                'codEstableMH' => $data['codEstableMH'],
                'codPuntoVentaMH' => $this->resource->salePoint->goes_id,
                'telefono' => $phone ? mb_substr((string) $phone, 0, 30) : null,
                'correo' => $data['correo'],
            ];
        }

        return $data;
    }
}
