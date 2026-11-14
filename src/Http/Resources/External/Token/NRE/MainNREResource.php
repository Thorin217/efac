<?php

namespace Exactum\Efac\Http\Resources\External\Token\NRE;

use Exactum\Efac\Http\Resources\External\Token\Common\ApendiceResource;
use Exactum\Efac\Http\Resources\External\Token\Common\EmisorResource;
use Exactum\Efac\Http\Resources\External\Token\Common\IdentificacionResource;
use Exactum\Efac\Http\Resources\External\Token\NRE\Dependencies\CuerpoNREResource;
use Exactum\Efac\Http\Resources\External\Token\NRE\Dependencies\ReceptorNREResource;
use Exactum\Efac\Http\Resources\External\Token\NRE\Dependencies\ResumenNREResource;
use Illuminate\Http\Resources\Json\JsonResource;

class MainNREResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        $document = [
            'identificacion' => IdentificacionResource::make($this->resource),
            'documentoRelacionado' => null, #IN PROGRESS
            'emisor' => EmisorResource::make($this->resource),
            'receptor' => ReceptorNREResource::make($this->resource),
            'ventaTercero' => null, #IN PROGRESS
            'cuerpoDocumento' => $this->resource->dteItems->map(function ($item, $index) {
                return CuerpoNREResource::make($item, $index + 1);
            }),
            'resumen' => ResumenNREResource::make($this->resource),
            'extension' => null, #IN PROGRESS
            'apendice' => count($this->resource->appendices) !== 0 ? ApendiceResource::collection($this->resource->appendices) : null,
        ];

        // fe-nr-v4.json (normativa DTE 2.0) ya no admite "extension" -- con
        // el campo presente Hacienda rechaza la NR ("Campo extension no esta
        // permitido en #"). La v3 si lo exige.
        if ((int) $this->resource->dteType->last_version >= 4) {
            unset($document['extension']);
        }

        return $document;
    }
}
