<?php

namespace Exactum\Efac\Pdf;

use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdf;
use Exactum\Efac\Enums\BladeTemplateEnum;
use Illuminate\Support\Facades\Storage;

/**
 * Arma el PDF de un DTE a partir de su JSON: con el diseno elegido (ver
 * DtePdfDesign) o, si no hay ninguno, con la plantilla clasica del tipo de
 * documento (pdfs.standar_template, pdfs.fsee_template, ...).
 */
class DtePdfRenderer
{
    /**
     * @param  object  $dte  JSON del DTE ya decodificado
     * @param  string|false|null  $sealReception  sello de recepcion (solo el codigo)
     * @param  string|null  $photoEntity  logo de la entidad tal como esta en entities.photo
     * @param  string|null  $legacyTemplate  plantilla clasica (BladeTemplateEnum) a usar si no hay diseno
     */
    public static function make(object $dte, string|false|null $sealReception, ?string $photoEntity, ?DtePdfDesign $design = null, ?string $legacyTemplate = null): DomPdf
    {
        $sealReception = self::normalizeSeal($sealReception);

        if ($design && view()->exists($design->view())) {
            $pdf = Pdf::loadView($design->view(), [
                'vm' => new DtePdfViewModel($dte, $sealReception, $photoEntity),
            ]);
        } else {
            $pdf = Pdf::loadView('efac::' . ($legacyTemplate ?? BladeTemplateEnum::StandarTemplate->value), [
                'dte' => $dte,
                'sealReception' => $sealReception,
                'photoEntity' => Storage::url($photoEntity),
            ]);
        }

        return $pdf->setPaper('letter', 'portrait')
            ->setOption('isFontSubsettingEnabled', true);
    }

    /**
     * dte_tokens.seal_reception guarda la respuesta completa de Hacienda
     * (JSON); al regenerar un PDF llega ese JSON en lugar del sello. Devuelve
     * solo selloRecibido.
     */
    public static function normalizeSeal(string|false|null $seal): string|false|null
    {
        if (is_string($seal) && str_starts_with(ltrim($seal), '{')) {
            $decoded = json_decode($seal);

            return $decoded->selloRecibido ?? $seal;
        }

        return $seal;
    }
}
