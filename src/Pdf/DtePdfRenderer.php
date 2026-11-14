<?php

namespace Exactum\Efac\Pdf;

use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdf;

/**
 * Arma el PDF (representacion grafica) de un DTE a partir de su JSON con el
 * diseno elegido; sin diseno, el clasico. Todos los disenos cumplen el
 * contenido del Manual Funcional (ver DtePdfViewModel).
 *
 * Las plantillas originales por tipo (pdfs.standar_template, etc.) ya no se
 * usan: no mostraban las secciones/campos que pide el manual.
 */
class DtePdfRenderer
{
    /**
     * @param  object  $dte  JSON del DTE ya decodificado
     * @param  string|false|null  $sealReception  sello de recepcion (o la respuesta JSON de Hacienda)
     * @param  string|null  $photoEntity  logo de la entidad tal como esta en entities.photo
     * @param  string|null  $color  color base "#rrggbb" elegido por el equipo (null = el del diseno)
     */
    public static function make(object $dte, string|false|null $sealReception, ?string $photoEntity, ?DtePdfDesign $design = null, ?string $color = null): DomPdf
    {
        $design ??= DtePdfDesign::default();

        $pdf = Pdf::loadView($design->view(), [
            'vm' => new DtePdfViewModel($dte, self::normalizeSeal($sealReception), $photoEntity),
            'theme' => new DtePdfTheme($color, $design->defaultColor()),
        ])
            ->setPaper('letter', 'portrait')
            ->setOption('isFontSubsettingEnabled', true);

        self::numberPages($pdf, $design);

        return $pdf;
    }

    /**
     * "Pagina X de Y" (el manual lo incluye en todos los formatos). CSS
     * counter(pages) no funciona en dompdf: se escribe en el canvas despues
     * de renderizar, cuando ya se conoce el total.
     */
    private static function numberPages(DomPdf $pdf, DtePdfDesign $design): void
    {
        $pdf->render();

        $dompdf = $pdf->getDomPDF();
        $canvas = $dompdf->getCanvas();
        $font = $dompdf->getFontMetrics()->getFont($design->pageNumberFont());
        $size = 7;
        $text = 'Página {PAGE_NUM} de {PAGE_COUNT}';
        $width = $dompdf->getFontMetrics()->getTextWidth('Página 00 de 00', $font, $size);

        $canvas->page_text(
            $canvas->get_width() - $design->pageNumberMarginRight() - $width,
            $canvas->get_height() - 26,
            $text,
            $font,
            $size,
            [0.35, 0.4, 0.45],
        );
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
