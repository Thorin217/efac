<?php

namespace Exactum\Efac\Pdf;

use BaconQrCode\Renderer\Image\ImagickImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Exactum\Efac\Efac;
use Exactum\Efac\Services\External\ExternalService;

/**
 * Traduce el JSON de un DTE (tal como se transmitio a Hacienda) a secciones
 * listas para pintar, siguiendo las representaciones graficas del Manual
 * Funcional del Sistema de Transmision v2.0 (seccion XXII) y las reglas de
 * su seccion IV:
 *
 *  - Campos "A": siempre se muestran (aunque valgan 0).
 *  - Secciones "D" (venta por cuenta de terceros, documentos relacionados,
 *    otros documentos asociados): si el tipo de documento las tiene pero no
 *    se llenaron, se muestra el nombre de la seccion con un guion.
 *
 * Que campos/secciones aplican se decide por el propio JSON: los esquemas
 * de Hacienda exigen todas sus claves (con null si no aplica), asi que una
 * clave presente indica que el tipo/version la tiene. Las etiquetas y el
 * orden salen del manual, por tipo de documento.
 *
 * Los disenos de resources/views/pdfs/designs/ solo se ocupan de la
 * presentacion; todos consumen esta misma estructura.
 */
class DtePdfViewModel
{
    public const DASH = '-';

    /** Definicion de cada columna posible de cuerpoDocumento. */
    private const COLUMN_TYPES = [
        'numItem' => ['label' => 'N°', 'type' => 'int', 'align' => 'center'],
        'numeroDocumento' => ['label' => 'N° de Doc. Relacionado', 'type' => 'text', 'align' => 'left'],
        'numDocumento' => ['label' => 'N° del Doc. Relacionado', 'type' => 'text', 'align' => 'left'],
        'tipoDte' => ['label' => 'Tipo de Doc. Relacionado', 'type' => 'dteType', 'align' => 'left'],
        'tipoGeneracion' => ['label' => 'Tipo de Generación', 'type' => 'generation', 'align' => 'left'],
        'fechaEmision' => ['label' => 'Fecha del Doc.', 'type' => 'text', 'align' => 'center'],
        'fechaGeneracion' => ['label' => 'Fecha', 'type' => 'text', 'align' => 'center'],
        'ivaPerci' => ['label' => 'IVA Percibido', 'type' => 'money', 'align' => 'right'],
        'totalIva' => ['label' => 'IVA 13%', 'type' => 'money', 'align' => 'right'],
        'ivaRete' => ['label' => 'IVA Retenido', 'type' => 'money', 'align' => 'right'],
        'cantidad' => ['label' => 'Cantidad', 'type' => 'qty', 'align' => 'center'],
        'uniMedida' => ['label' => 'Unidad', 'type' => 'unit', 'align' => 'center'],
        'codigo' => ['label' => 'Código', 'type' => 'text', 'align' => 'left'],
        'descripcion' => ['label' => 'Descripción', 'type' => 'text', 'align' => 'left', 'wide' => true],
        'depreciacion' => ['label' => 'Depreciación', 'type' => 'money', 'align' => 'right'],
        'precioUni' => ['label' => 'Precio Unitario', 'type' => 'price', 'align' => 'right'],
        'valorUni' => ['label' => 'Valor Unitario', 'type' => 'price', 'align' => 'right'],
        'montoDescu' => ['label' => 'Descuento por ítem', 'type' => 'money', 'align' => 'right'],
        'noGravado' => ['label' => 'Otros montos no afectos', 'type' => 'money', 'align' => 'right'],
        'ventaNoSuj' => ['label' => 'Ventas No Sujetas', 'type' => 'money', 'align' => 'right'],
        'ventaExenta' => ['label' => 'Ventas Exentas', 'type' => 'money', 'align' => 'right'],
        'ventaGravada' => ['label' => 'Ventas Gravadas', 'type' => 'money', 'align' => 'right'],
        'exportaciones' => ['label' => 'Exportaciones', 'type' => 'money', 'align' => 'right'],
        'montoSujetoGrav' => ['label' => 'Monto Sujeto a Retención', 'type' => 'money', 'align' => 'right'],
        'ivaRetenido' => ['label' => 'IVA Retenido', 'type' => 'money', 'align' => 'right'],
        'compra' => ['label' => 'Compras', 'type' => 'money', 'align' => 'right'],
        'valor' => ['label' => 'Valor Donado', 'type' => 'money', 'align' => 'right'],
    ];

    /** Columnas del cuerpo por tipo de DTE, en el orden del manual. */
    private const COLUMNS_BY_TYPE = [
        '01' => ['numItem', 'cantidad', 'uniMedida', 'codigo', 'descripcion', 'precioUni', 'montoDescu', 'noGravado', 'ventaNoSuj', 'ventaExenta', 'ventaGravada'],
        '03' => ['numItem', 'cantidad', 'uniMedida', 'codigo', 'descripcion', 'precioUni', 'montoDescu', 'noGravado', 'ventaNoSuj', 'ventaExenta', 'ventaGravada'],
        '04' => ['numItem', 'cantidad', 'uniMedida', 'codigo', 'descripcion', 'precioUni', 'montoDescu', 'ventaNoSuj', 'ventaExenta', 'ventaGravada'],
        // Nota de credito/debito que ajusta un CCF...
        '05' => ['numItem', 'numeroDocumento', 'ivaPerci', 'ivaRete', 'cantidad', 'uniMedida', 'codigo', 'descripcion', 'precioUni', 'montoDescu', 'noGravado', 'ventaNoSuj', 'ventaExenta', 'ventaGravada'],
        '06' => ['numItem', 'numeroDocumento', 'ivaPerci', 'ivaRete', 'cantidad', 'uniMedida', 'codigo', 'descripcion', 'precioUni', 'montoDescu', 'noGravado', 'ventaNoSuj', 'ventaExenta', 'ventaGravada'],
        // ... y la que ajusta un comprobante de retencion (ver variant())
        '05-07' => ['numItem', 'numeroDocumento', 'totalIva', 'ivaRete', 'cantidad', 'uniMedida', 'codigo', 'descripcion', 'precioUni', 'ventaNoSuj', 'ventaExenta', 'ventaGravada'],
        '06-07' => ['numItem', 'numeroDocumento', 'totalIva', 'ivaRete', 'cantidad', 'uniMedida', 'codigo', 'descripcion', 'precioUni', 'ventaNoSuj', 'ventaExenta', 'ventaGravada'],
        '07' => ['numItem', 'tipoDte', 'numDocumento', 'fechaEmision', 'descripcion', 'montoSujetoGrav', 'ivaRetenido'],
        '08' => ['numItem', 'tipoDte', 'tipoGeneracion', 'numeroDocumento', 'fechaGeneracion', 'descripcion', 'ventaNoSuj', 'ventaExenta', 'ventaGravada', 'exportaciones'],
        '11' => ['numItem', 'cantidad', 'uniMedida', 'codigo', 'descripcion', 'precioUni', 'montoDescu', 'noGravado', 'ventaGravada'],
        '14' => ['numItem', 'cantidad', 'uniMedida', 'codigo', 'descripcion', 'precioUni', 'montoDescu', 'compra'],
        '15' => ['numItem', 'cantidad', 'uniMedida', 'descripcion', 'depreciacion', 'valorUni', 'valor'],
    ];

    /** Fila "Suma de Ventas" al pie del cuerpo: columna => campo del resumen. */
    private const ITEM_TOTALS = [
        'ventaNoSuj' => 'totalNoSuj',
        'ventaExenta' => 'totalExenta',
        'ventaGravada' => 'totalGravada',
        'exportaciones' => 'totalExportacion',
    ];

    private const ITEM_TOTALS_TYPES = ['01', '03', '04', '05', '06', '08'];

    /**
     * Filas del resumen por tipo, en el orden del manual. "@tributos" es la
     * lista "Nombre del Tributo / Valor del Tributo". El ultimo campo de cada
     * lista que exista en el JSON es el total destacado (ver grandTotal()).
     * Pares como ivaRete/ivaRete1 cubren versiones distintas del esquema:
     * solo uno existe en cada JSON.
     */
    private const SUMMARY_BY_TYPE = [
        '01' => [
            'subTotalVentas' => 'Sumatoria de ventas',
            'descuNoSuj' => 'Descuento global a ventas no sujetas',
            'descuExenta' => 'Descuento global a ventas exentas',
            'descuGravada' => 'Descuento global a ventas gravadas',
            '@tributos' => null,
            'subTotal' => 'Sub-Total',
            'ivaRete1' => 'IVA Retenido',
            'ivaRete' => 'IVA Retenido',
            'reteRenta' => 'Retención Renta',
            'montoTotalOperacion' => 'Monto Total de la Operación',
            'totalNoGravado' => 'Total Otros Montos No Afectos',
            'totalPagar' => 'Total a Pagar',
        ],
        '03' => [
            'subTotalVentas' => 'Suma Total de Operaciones',
            'descuNoSuj' => 'Descuento global a ventas no sujetas',
            'descuExenta' => 'Descuento global a ventas exentas',
            'descuGravada' => 'Descuento global a ventas gravadas',
            '@tributos' => null,
            'subTotal' => 'Sub-Total',
            'ivaPerci1' => 'IVA Percibido',
            'ivaPerci' => 'IVA Percibido',
            'ivaRete1' => 'IVA Retenido',
            'ivaRete' => 'IVA Retenido',
            'reteRenta' => 'Retención Renta',
            'montoTotalOperacion' => 'Monto Total de la Operación',
            'totalNoGravado' => 'Total Otros montos no afectos',
            'totalPagar' => 'Total a Pagar',
        ],
        '04' => [
            'subTotalVentas' => 'Suma Total de Operaciones',
            'descuNoSuj' => 'Descuento global a ventas no sujetas',
            'descuExenta' => 'Descuento global a ventas exentas',
            'descuGravada' => 'Descuento global a ventas gravadas',
            'subTotal' => 'Sub-Total',
            '@tributos' => null,
            'montoTotalOperacion' => 'Monto Total de la Operación',
        ],
        '05' => [
            'subTotalVentas' => 'Suma Total de Operaciones',
            'descuNoSuj' => 'Descuento global a ventas no sujetas',
            'descuExenta' => 'Descuento global a ventas exentas',
            'descuGravada' => 'Descuento global a ventas gravadas',
            '@tributos' => null,
            'subTotal' => 'Sub-Total',
            'montoTotalOperacion' => 'Monto Total de la Operación',
            'ivaPerci1' => 'Total IVA Percibido',
            'ivaPerci' => 'Total IVA Percibido',
            'ivaRete1' => 'Total IVA Retenido',
            'ivaRete' => 'Total IVA Retenido',
            'reteRenta' => 'Retención Renta',
            'totalNoGravado' => 'Total Otros Montos no Afectos',
            'totalPagar' => 'Total a Pagar',
        ],
        '05-07' => [
            'subTotalVentas' => 'Suma Total de Operaciones',
            'montoTotalOperacion' => 'Monto Total de la Operación',
            'totalIva' => 'Total IVA 13%',
            'ivaRete1' => 'Total IVA Retenido',
            'ivaRete' => 'Total IVA Retenido',
            'totalPagar' => 'Total a Pagar',
        ],
        '07' => [
            'totalSujetoRetencion' => 'Total Monto sujeto a retención',
            'totalIVAretenido' => 'Total IVA Retenido',
        ],
        '08' => [
            'subTotal' => 'Suma Total Operaciones',
            '@tributos' => null,
            'montoTotalOperacion' => 'Monto Total de la Operación',
            'ivaPerci' => 'IVA percibido',
            'total' => 'Total',
        ],
        '11' => [
            'totalGravada' => 'Total de Operaciones Gravadas',
            'descuento' => 'Descuento Global a Ventas Gravadas',
            'seguro' => 'Seguro',
            'flete' => 'Flete',
            '@tributos' => null,
            'montoTotalOperacion' => 'Monto Total de la Operación',
            'totalNoGravado' => 'Total Otros Montos No Afectos',
            'totalPagar' => 'Total a Pagar',
        ],
        '14' => [
            'totalCompra' => 'Total de Operaciones',
            'descu' => 'Descuento global al total de operaciones',
            'subTotal' => 'Sub-Total',
            'reteRenta' => 'Retención Renta',
            'totalPagar' => 'Total a Pagar',
        ],
        '15' => [
            'valorTotal' => 'Total de la Donación',
        ],
    ];

    /** Documento contable de liquidacion: cuerpoDocumento es un solo objeto. */
    private const DCL_BODY = [
        'periodoLiquidacionFechaInicio' => ['Fecha inicio del periodo de liquidación', 'text'],
        'periodoLiquidacionFechaFin' => ['Fecha fin del periodo de liquidación', 'text'],
        'codLiquidacion' => ['Código de liquidación', 'text'],
        'cantidadDoc' => ['Cantidad de documentos de liquidación', 'int'],
        'valorOperaciones' => ['Valor de las operaciones a liquidar', 'money'],
        'montoSinPercepcion' => ['Valores no sujetos a percepción', 'money'],
        'descripSinPercepcion' => ['Descripción del monto no sujeto a percepción', 'text'],
        'subTotal' => ['Subtotal', 'money'],
        'iva' => ['IVA de las operaciones a liquidar', 'money'],
        'montoSujetoPercepcion' => ['Montos sujetos a percepción sin IVA', 'money'],
        'ivaPercibido' => ['IVA Percibido (2%)', 'money'],
        'comision' => ['Comisión', 'money'],
        'porcentComision' => ['Porcentaje de comisión', 'text'],
        'ivaComision' => ['IVA de la comisión', 'money'],
        'liquidoApagar' => ['Valor Líquido a pagar al Afiliado', 'money'],
    ];

    public function __construct(
        public readonly object $dte,
        public readonly string|false|null $sealReception,
        private readonly ?string $photoEntity,
    ) {
    }

    // ------------------------------------------------------------------
    // Encabezado e identificacion
    // ------------------------------------------------------------------

    public function title(): string
    {
        return $this->lookup('dte_types', $this->dteTypeCode()) ?? 'Documento Tributario Electrónico';
    }

    public function dteTypeCode(): string
    {
        return (string) ($this->dte->identificacion->tipoDte ?? '');
    }

    /** "Ver.4" del encabezado. */
    public function version(): string
    {
        return 'Ver.' . ($this->dte->identificacion->version ?? '');
    }

    public function isTestEnvironment(): bool
    {
        return ($this->dte->identificacion->ambiente ?? '01') === '00';
    }

    public function generationCode(): string
    {
        return (string) ($this->dte->identificacion->codigoGeneracion ?? '');
    }

    /**
     * Seccion "Identificacion" del manual, en su orden: codigo de
     * generacion, numero de control, sello de recepcion (ver
     * identificationCodes()) y modelo de facturacion, tipo de transmision,
     * fecha y hora de generacion (identificationDetails()).
     *
     * @return array<int, array{label: string, value: string, mono?: bool}>
     */
    public function identification(): array
    {
        $id = $this->dte->identificacion;

        $rows = [
            ['label' => 'Código de Generación', 'value' => (string) $id->codigoGeneracion, 'mono' => true],
            ['label' => 'Número de Control', 'value' => (string) $id->numeroControl, 'mono' => true],
            ['label' => 'Sello de Recepción', 'value' => $this->sealReception ?: 'Pendiente', 'mono' => true],
            ['label' => 'Modelo de Facturación', 'value' => $this->orDash($this->lookup('model_types', $id->tipoModelo ?? null))],
            ['label' => 'Tipo de Transmisión', 'value' => $this->orDash($this->lookup('operation_types', $id->tipoOperacion ?? null))],
            ['label' => 'Fecha y Hora de Generación', 'value' => trim(($id->fecEmi ?? '') . ' ' . ($id->horEmi ?? ''))],
        ];

        if (!empty($id->tipoContingencia)) {
            $rows[] = ['label' => 'Tipo de Contingencia', 'value' => (string) ($this->lookup('contingency_types', $id->tipoContingencia) ?? $id->tipoContingencia)];
        }

        if (!empty($id->motivoContin)) {
            $rows[] = ['label' => 'Motivo de Contingencia', 'value' => (string) $id->motivoContin];
        }

        if (!empty($id->tipoMoneda) && $id->tipoMoneda !== 'USD') {
            $rows[] = ['label' => 'Moneda', 'value' => (string) $id->tipoMoneda];
        }

        return $rows;
    }

    /** Codigo de generacion, numero de control y sello de recepcion. */
    public function identificationCodes(): array
    {
        return array_slice($this->identification(), 0, 3);
    }

    /** Modelo de facturacion, tipo de transmision, fecha y hora (y contingencia). */
    public function identificationDetails(): array
    {
        return array_slice($this->identification(), 3);
    }

    // ------------------------------------------------------------------
    // Emisor y receptor
    // ------------------------------------------------------------------

    /**
     * @return array{title: string, name: string, rows: array<int, array{label: string, value: string}>}
     */
    public function emitter(): array
    {
        $e = $this->dte->emisor ?? $this->dte->donatario ?? new \stdClass();

        return [
            'title' => match ($this->dteTypeCode()) {
                '07' => 'Emisor (Agente de Retención)',
                '08' => 'Comisionista (Emisor)',
                '09' => 'Agente Perceptor (Emisor)',
                '11' => 'Exportador (Emisor)',
                '15' => 'Emisor (Donatario)',
                default => 'Emisor',
            },
            'name' => (string) ($e->nombre ?? ''),
            'rows' => $this->partyRows($e),
        ];
    }

    /**
     * @return array{title: string, name: string, rows: array<int, array{label: string, value: string}>}|null
     */
    public function receiver(): ?array
    {
        $r = $this->dte->receptor ?? $this->dte->sujetoExcluido ?? $this->dte->donante ?? null;

        if (!$r) {
            return null;
        }

        return [
            'title' => match ($this->dteTypeCode()) {
                '07' => 'Receptor (Sujeto de Retención)',
                '08' => 'Mandante (Receptor)',
                '09' => 'Afiliado (Receptor)',
                '14' => 'Receptor (Sujeto Excluido)',
                '15' => 'Receptor (Donante)',
                default => 'Receptor',
            },
            'name' => (string) ($r->nombre ?? ''),
            'rows' => $this->partyRows($r, true),
        ];
    }

    /**
     * Filas de emisor/receptor con las etiquetas del manual. Solo campos que
     * el esquema del tipo tiene (clave presente); si vienen vacios se
     * muestran con guion. El tipo de documento de identificacion es
     * dinamico (NIT, DUI, Pasaporte...) como pide la nota del manual.
     *
     * @return array<int, array{label: string, value: string}>
     */
    private function partyRows(object $p, bool $isReceiver = false): array
    {
        $rows = [];
        $add = function (string $label, $value) use (&$rows) {
            $rows[] = ['label' => $label, 'value' => $this->orDash(is_scalar($value) ? (string) $value : null)];
        };
        $has = fn (string $key) => property_exists($p, $key);

        if ($has('tipoDocumento')) {
            $add('Tipo de doc. de identificación', $this->lookup('doc_client_types', $p->tipoDocumento) ?? $p->tipoDocumento);
            $add('N° de doc. de identificación', $p->numDocumento ?? null);
        }

        if ($has('nit')) {
            $add('NIT', $p->nit);
        }

        if ($has('nrc')) {
            $add('NRC', $p->nrc);
        }

        if ($has('codActividad') || $has('descActividad')) {
            $add('Actividad económica', $this->activity($p));
        }

        if ($has('codPais') || $has('nombrePais')) {
            $add($this->dteTypeCode() === '11' ? 'País destino' : 'País', $p->nombrePais ?? ($this->lookup('countries', $p->codPais ?? null) ?? ($p->codPais ?? null)));
        }

        if ($has('direccion')) {
            // DTE marcados "solo direccion" (dtes.only_address): sin municipio/departamento
            $onlyAddress = $isReceiver && is_object($p->direccion) && $this->onlyAddress();
            $add('Dirección', is_object($p->direccion)
                ? ($onlyAddress ? ($p->direccion->complemento ?? null) : $this->address($p->direccion))
                : $p->direccion);
        } elseif ($has('complemento')) {
            $add('Dirección', $p->complemento);
        }

        if ($has('telefono')) {
            $add('Teléfono', $p->telefono);
        }

        if ($has('correo')) {
            $add('Correo electrónico', $p->correo);
        }

        if ($has('nombreComercial')) {
            $add('Nombre comercial', $p->nombreComercial);
        }

        if ($has('tipoEstablecimiento') && $this->dteTypeCode() === '09') {
            $add('Tipo de establecimiento', $this->lookup('establishment_types', $p->tipoEstablecimiento) ?? $p->tipoEstablecimiento);
        }

        if ($has('bienTitulo')) {
            $add('Bienes remitidos a título de', $this->lookup('property_objects', $p->bienTitulo) ?? $p->bienTitulo);
        }

        // Exportacion (emisor)
        if ($has('recintoFiscal')) {
            $add('Recinto fiscal', $p->recintoFiscal);
        }

        if ($has('tipoItemExpor')) {
            $add('Tipo de régimen', $this->lookup('item_types', $p->tipoItemExpor) ?? $p->tipoItemExpor);
        }

        if ($has('regimen')) {
            $regimen = $p->regimen ? $this->lookup('regimens', $p->regimen) : null;
            $add('Régimen de exportación', $p->regimen ? trim($p->regimen . ($regimen ? ' - ' . $regimen : '')) : null);
        }

        return $rows;
    }

    // ------------------------------------------------------------------
    // Secciones "D": tercero, documentos relacionados, otros documentos
    // ------------------------------------------------------------------

    /**
     * Secciones opcionales del tipo de documento. Si el esquema las tiene
     * pero vienen vacias, rows queda vacio y el diseno muestra el titulo con
     * un guion (regla "D" del manual).
     *
     * @return array<int, array{title: string, columns: array<int, string>, rows: array<int, array<int, string>>}>
     */
    public function optionalSections(): array
    {
        $sections = [];

        if (property_exists($this->dte, 'ventaTercero')) {
            $t = $this->dte->ventaTercero;
            $sections[] = [
                'title' => 'Venta por cuenta de terceros',
                'columns' => ['NIT', 'Nombre del Tercero'],
                'rows' => $t ? [[(string) ($t->nit ?? ''), (string) ($t->nombre ?? '')]] : [],
            ];
        }

        if (property_exists($this->dte, 'documentoRelacionado')) {
            $sections[] = [
                'title' => 'Documentos relacionados',
                'columns' => ['Tipo de Documento', 'N° de Documento', 'Fecha del Documento'],
                'rows' => collect($this->dte->documentoRelacionado ?? [])->map(fn ($doc) => [
                    (string) ($this->lookup('dte_types', $doc->tipoDocumento ?? null) ?? ($doc->tipoDocumento ?? '')),
                    (string) ($doc->numeroDocumento ?? ''),
                    (string) ($doc->fechaEmision ?? ''),
                ])->all(),
            ];
        }

        if (property_exists($this->dte, 'otrosDocumentos')) {
            $sections[] = $this->otherDocumentsSection();
        }

        return $sections;
    }

    private function otherDocumentsSection(): array
    {
        $docs = collect($this->dte->otrosDocumentos ?? []);

        if ($this->dteTypeCode() === '11') {
            return [
                'title' => 'Documentos asociados',
                'columns' => ['Documento asociado', 'Descripción del documento', 'Modo de transporte', 'N° de identificación del transporte', 'N° de identificación del conductor', 'Nombre y apellidos del conductor'],
                'rows' => $docs->map(fn ($doc) => [
                    (string) ($this->lookup('other_document_types', $doc->codDocAsociado ?? null) ?? ($doc->codDocAsociado ?? '')),
                    trim(($doc->descDocumento ?? '') . ' ' . ($doc->detalleDocumento ?? '')),
                    (string) ($this->lookup('transport_modes', $doc->modoTransp ?? null) ?? ($doc->modoTransp ?? '')),
                    (string) ($doc->placaTrans ?? ''),
                    (string) ($doc->numConductor ?? ''),
                    (string) ($doc->nombreConductor ?? ''),
                ])->all(),
            ];
        }

        return [
            'title' => 'Otros documentos asociados',
            'columns' => ['Documento asociado', 'Identificación del documento', 'Descripción'],
            'rows' => $docs->map(function ($doc) {
                $detail = $doc->detalleDocumento ?? null;

                // Documento asociado "medico": los datos vienen en un objeto
                if (!$detail && isset($doc->medico) && is_object($doc->medico)) {
                    $detail = trim(($doc->medico->nombre ?? '') . ' ' . ($doc->medico->nit ?? $doc->medico->docIdentificacion ?? ''));
                }

                return [
                    (string) ($this->lookup('other_document_types', $doc->codDocAsociado ?? null) ?? ($doc->codDocAsociado ?? '')),
                    (string) ($doc->descDocumento ?? ''),
                    (string) ($detail ?? ''),
                ];
            })->all(),
        ];
    }

    // ------------------------------------------------------------------
    // Cuerpo del documento
    // ------------------------------------------------------------------

    /**
     * Columnas del cuerpo segun el tipo (manual), solo las que el esquema
     * del documento trae. Todas se muestran aunque valgan 0.
     *
     * @return array<int, array{key: string, label: string, align: string, wide: bool, numeric: bool}>
     */
    public function itemColumns(): array
    {
        $items = $this->itemRowsSource();

        return collect($this->itemColumnKeys())
            ->filter(fn ($key) => collect($items)->contains(fn ($item) => is_object($item) && property_exists($item, $key)))
            ->map(fn ($key) => [
                'key' => $key,
                'label' => self::COLUMN_TYPES[$key]['label'],
                'align' => self::COLUMN_TYPES[$key]['align'],
                'wide' => self::COLUMN_TYPES[$key]['wide'] ?? false,
                'numeric' => in_array(self::COLUMN_TYPES[$key]['type'], ['money', 'price'], true),
            ])
            ->values()
            ->all();
    }

    /** Muchas columnas: los disenos reducen la letra del cuerpo. */
    public function denseItems(): bool
    {
        return count($this->itemColumns()) > 11;
    }

    /**
     * @return array<int, array<string, string>> [columnKey => valor formateado]
     */
    public function itemRows(): array
    {
        $keys = $this->itemColumnKeys();

        return collect($this->itemRowsSource())
            ->map(function ($item) use ($keys) {
                $row = [];

                foreach ($keys as $key) {
                    $row[$key] = $this->formatItemValue(self::COLUMN_TYPES[$key]['type'], $item->{$key} ?? null);
                }

                return $row;
            })
            ->all();
    }

    /**
     * Fila "Suma de Ventas" al pie del cuerpo (totales por columna).
     *
     * @return array{label: string, values: array<string, string>}|null
     */
    public function itemTotals(): ?array
    {
        $summary = $this->dte->resumen ?? null;

        if (!$summary || !in_array($this->dteTypeCode(), self::ITEM_TOTALS_TYPES, true)) {
            return null;
        }

        $columns = collect($this->itemColumns())->pluck('key')->all();
        $values = [];

        foreach (self::ITEM_TOTALS as $column => $field) {
            if (in_array($column, $columns, true) && property_exists($summary, $field)) {
                $values[$column] = $this->money($summary->{$field});
            }
        }

        return $values ? ['label' => 'Suma de Ventas:', 'values' => $values] : null;
    }

    /**
     * Documento contable de liquidacion: cuerpoDocumento es un solo objeto,
     * no una lista de items -- se pinta como pares etiqueta/valor.
     *
     * @return array<int, array{label: string, value: string}>
     */
    public function bodyFields(): array
    {
        $body = $this->dte->cuerpoDocumento ?? null;

        if (!is_object($body)) {
            return [];
        }

        $rows = [];

        foreach (self::DCL_BODY as $key => [$label, $type]) {
            if (property_exists($body, $key)) {
                $rows[] = ['label' => $label, 'value' => $this->orDash($this->formatItemValue($type, $body->{$key}))];
            }
        }

        return $rows;
    }

    // ------------------------------------------------------------------
    // Resumen y pie
    // ------------------------------------------------------------------

    /**
     * Filas del resumen (sin el total destacado), con las etiquetas del
     * manual y aunque valgan 0.
     *
     * @return array<int, array{label: string, value: string}>
     */
    public function summaryRows(): array
    {
        $summary = $this->dte->resumen ?? null;

        if (!$summary) {
            return [];
        }

        $grandTotalKey = $this->grandTotalKey();
        $rows = [];
        $seen = [];

        foreach ($this->summaryDefinition() as $key => $label) {
            if ($key === '@tributos') {
                foreach ($summary->tributos ?? [] as $tribute) {
                    $name = $tribute->descripcion ?? ($this->lookup('tributes_types', $tribute->codigo ?? null) ?? ($tribute->codigo ?? ''));
                    $rows[] = ['label' => (string) $name, 'value' => $this->money($tribute->valor ?? 0)];
                }

                continue;
            }

            if ($key === $grandTotalKey || !property_exists($summary, $key) || isset($seen[$label])) {
                continue;
            }

            // Retencion de renta: fuera del formato sugerido salvo en sujeto
            // excluido; solo si tiene valor, porque afecta el total.
            if ($key === 'reteRenta' && $this->dteTypeCode() !== '14' && (float) $summary->reteRenta == 0.0) {
                continue;
            }

            $seen[$label] = true;
            $rows[] = ['label' => $label, 'value' => $this->money($summary->{$key} ?? 0)];
        }

        // Factura: el IVA va incluido en los precios; se informa aparte
        if ($this->dteTypeCode() === '01' && isset($summary->totalIva) && (float) $summary->totalIva != 0.0) {
            $rows[] = ['label' => 'IVA incluido en ventas gravadas', 'value' => $this->money($summary->totalIva)];
        }

        return $rows;
    }

    /**
     * @return array{label: string, value: string}|null
     */
    public function grandTotal(): ?array
    {
        $key = $this->grandTotalKey();

        return $key ? ['label' => $this->summaryDefinition()[$key], 'value' => $this->money($this->dte->resumen->{$key})] : null;
    }

    public function amountInWordsLabel(): string
    {
        return $this->dteTypeCode() === '07' ? 'Valor en Letras IVA retenido' : 'Valor en Letras';
    }

    public function amountInWords(): string
    {
        $summary = $this->dte->resumen ?? $this->dte->cuerpoDocumento ?? null;

        return $this->orDash(is_object($summary) ? ($summary->totalLetras ?? $summary->totalIVAretenidoLetras ?? null) : null);
    }

    /**
     * Condicion de la operacion e INCOTERMS (exportacion), mas datos de pago
     * electronico/retencion cuando vienen.
     *
     * @return array<int, array{label: string, value: string}>
     */
    public function conditions(): array
    {
        $summary = $this->dte->resumen ?? null;

        if (!$summary) {
            return [];
        }

        $rows = [];

        if (property_exists($summary, 'condicionOperacion')) {
            $rows[] = ['label' => 'Condición de la Operación', 'value' => $this->orDash($this->lookup('operation_conditions', $summary->condicionOperacion))];
        }

        if (property_exists($summary, 'codIncoterms') || property_exists($summary, 'descIncoterms')) {
            $rows[] = ['label' => 'Descripción INCOTERMS', 'value' => $this->orDash(trim(($summary->codIncoterms ?? '') . ' ' . ($summary->descIncoterms ?? '')))];
        }

        if (!empty($summary->numPagoElectronico)) {
            $rows[] = ['label' => 'N° de pago electrónico', 'value' => (string) $summary->numPagoElectronico];
        }

        if (!empty($summary->codigoRetencionMH)) {
            $rows[] = ['label' => 'Código de retención', 'value' => (string) $summary->codigoRetencionMH];
        }

        return $rows;
    }

    /**
     * @return array<int, array{method: string, amount: string, reference: string|null, term: string|null}>
     */
    public function payments(): array
    {
        return collect($this->dte->resumen->pagos ?? [])
            ->map(fn ($payment) => [
                'method' => (string) ($this->lookup('payment_types', $payment->codigo ?? null) ?? ($payment->codigo ?? '')),
                'amount' => $this->money($payment->montoPago ?? 0),
                'reference' => $payment->referencia ?? null,
                'term' => isset($payment->plazo) && $payment->plazo
                    ? trim(($payment->periodo ?? '') . ' ' . ($this->lookup('terms', $payment->plazo) ?? $payment->plazo))
                    : null,
            ])
            ->all();
    }

    /** Siempre presente en el formato del manual; guion si no hay. */
    public function observations(): string
    {
        $value = $this->dte->resumen->observaciones
            ?? ($this->dte->cuerpoDocumento->observaciones ?? null)
            ?? ($this->dte->extension->observaciones ?? null);

        return is_string($value) && trim($value) !== '' ? $value : self::DASH;
    }

    /**
     * @return array<int, array{label: string, value: string}>
     */
    public function extension(): array
    {
        $ext = $this->dte->extension ?? null;

        if (!$ext) {
            return [];
        }

        if ($this->dteTypeCode() === '09') {
            return [
                ['label' => 'Nombre del Responsable de la liquidación', 'value' => $this->orDash($ext->nombEntrega ?? null)],
                ['label' => 'Doc. de identificación', 'value' => $this->orDash($ext->docuEntrega ?? null)],
            ];
        }

        return $this->filledRows([
            'Responsable de emitir' => $ext->nombEntrega ?? null,
            'Doc. de identificación' => $ext->docuEntrega ?? null,
            'Responsable de recibir' => $ext->nombRecibe ?? null,
            'Doc. de identificación del receptor' => $ext->docuRecibe ?? null,
            'Placa del vehículo' => $ext->placaVehiculo ?? null,
        ]);
    }

    /**
     * @return array<int, array{label: string, value: string}>
     */
    public function appendix(): array
    {
        return collect($this->dte->apendice ?? [])
            ->map(fn ($item) => ['label' => (string) ($item->etiqueta ?? $item->campo ?? ''), 'value' => (string) ($item->valor ?? '')])
            ->all();
    }

    // ------------------------------------------------------------------
    // QR y logo
    // ------------------------------------------------------------------

    /**
     * URL de consulta publica de Hacienda, con el ambiente del propio DTE
     * (antes se tomaba de la config global: un DTE de pruebas emitido desde
     * produccion quedaba con un QR que apuntaba al ambiente 01).
     */
    public function verificationUrl(): string
    {
        $id = $this->dte->identificacion;
        $base = config('efac.consulting_url', 'https://admin.factura.gob.sv/consultaPublica');

        return $base . '?ambiente=' . ($id->ambiente ?? config('efac.external_env')) . '&codGen=' . $id->codigoGeneracion . '&fechaEmi=' . $id->fecEmi;
    }

    public function qrCodeBase64(int $size = 200): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle($size, 1), new ImagickImageBackEnd()));

        return base64_encode($writer->writeString($this->verificationUrl()));
    }

    /**
     * Ruta local del logo para dompdf. efac recibe Storage::url($photo)
     * ("/storage/<archivo>", o "/storage/" sin logo) pero los logos de
     * entidad pueden estar en public/img/pdf/ o public/storage/ -- se busca
     * el archivo real y si no existe no se muestra logo (null).
     */
    public function logoPath(): ?string
    {
        $file = $this->photoEntity ? basename($this->photoEntity) : '';

        if ($file === '' || $file === 'storage') {
            return null;
        }

        foreach (['img/pdf/', 'storage/'] as $directory) {
            $path = public_path($directory . $file);

            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    // ------------------------------------------------------------------
    // Internos
    // ------------------------------------------------------------------

    /**
     * Las notas de credito/debito tienen otro formato cuando ajustan un
     * comprobante de retencion (07) en lugar de un CCF.
     */
    private function variant(): string
    {
        $type = $this->dteTypeCode();

        if (in_array($type, ['05', '06'], true)) {
            $adjustsRetention = collect($this->dte->documentoRelacionado ?? [])
                ->contains(fn ($doc) => ($doc->tipoDocumento ?? null) === '07');

            if ($adjustsRetention) {
                return $type . '-07';
            }
        }

        return $type;
    }

    private function itemColumnKeys(): array
    {
        return self::COLUMNS_BY_TYPE[$this->variant()]
            ?? self::COLUMNS_BY_TYPE[$this->dteTypeCode()]
            ?? self::COLUMNS_BY_TYPE['01'];
    }

    private function summaryDefinition(): array
    {
        // La nota de debito usa el mismo resumen que la de credito
        $variant = preg_replace('/^06/', '05', $this->variant());

        return self::SUMMARY_BY_TYPE[$variant] ?? self::SUMMARY_BY_TYPE['03'];
    }

    private function itemRowsSource(): array
    {
        $body = $this->dte->cuerpoDocumento ?? [];

        return is_array($body) ? $body : [];
    }

    /** El ultimo campo de la definicion del resumen que exista en el JSON. */
    private function grandTotalKey(): ?string
    {
        $summary = $this->dte->resumen ?? null;

        if (!$summary) {
            return null;
        }

        foreach (array_reverse(array_keys($this->summaryDefinition())) as $key) {
            if ($key !== '@tributos' && property_exists($summary, $key) && $summary->{$key} !== null) {
                return $key;
            }
        }

        return null;
    }

    private function formatItemValue(string $type, $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return match ($type) {
            'money' => $this->money($value),
            'price' => '$' . $this->decimal($value, 2, 4),
            'qty' => $this->decimal($value, 0, 4),
            'int' => (string) (int) $value,
            'unit' => (string) ($this->lookup(Efac::measurementUnitTable(), $value) ?? $value),
            'dteType' => (string) ($this->lookup('dte_types', $value) ?? $value),
            'generation' => (string) ($this->lookup('generation_types', $value) ?? $value),
            default => (string) $value,
        };
    }

    public function money($value): string
    {
        $value = (float) $value;

        return ($value < 0 ? '-$' : '$') . number_format(abs($value), 2);
    }

    /**
     * Entre $min y $max decimales, sin ceros de mas a la derecha: 2 -> "2",
     * 14.38053097 -> "14.3805", 1.5 (con min 2) -> "1.50".
     */
    private function decimal($value, int $min, int $max): string
    {
        $formatted = number_format((float) $value, $max);

        if (!str_contains($formatted, '.')) {
            return $formatted;
        }

        [$integer, $decimals] = explode('.', $formatted);
        $decimals = rtrim($decimals, '0');

        if (strlen($decimals) < $min) {
            $decimals = str_pad($decimals, $min, '0');
        }

        return $decimals === '' ? $integer : "{$integer}.{$decimals}";
    }

    private function activity(object $party): ?string
    {
        if (empty($party->codActividad) && empty($party->descActividad)) {
            return null;
        }

        return trim(($party->codActividad ?? '') . ' - ' . ($party->descActividad ?? ''), ' -');
    }

    private function address(?object $address): ?string
    {
        if (!$address) {
            return null;
        }

        $parts = array_filter([
            $address->complemento ?? null,
            isset($address->departamento, $address->municipio) ? ExternalService::getCityNameByGoesId($address->departamento, $address->municipio) : null,
            isset($address->departamento) ? $this->lookup('departments', $address->departamento) : null,
        ]);

        return $parts ? implode(', ', $parts) : null;
    }

    private function onlyAddress(): bool
    {
        try {
            return (bool) \Exactum\Efac\Models\Document\Dte::where('generate_code', $this->generationCode())->value('only_address');
        } catch (\Throwable) {
            return false;
        }
    }

    private function lookup(string $table, $goesId): ?string
    {
        if ($goesId === null || $goesId === '') {
            return null;
        }

        try {
            return ExternalService::getNameByGoesId($table, $goesId);
        } catch (\Throwable) {
            return null;
        }
    }

    private function orDash(?string $value): string
    {
        return $value === null || trim($value) === '' ? self::DASH : $value;
    }

    /**
     * @param  array<string, mixed>  $pairs
     * @return array<int, array{label: string, value: string}>
     */
    private function filledRows(array $pairs): array
    {
        return collect($pairs)
            ->filter(fn ($value) => $value !== null && $value !== '' && !is_array($value) && !is_object($value))
            ->map(fn ($value, $label) => ['label' => $label, 'value' => (string) $value])
            ->values()
            ->all();
    }
}
