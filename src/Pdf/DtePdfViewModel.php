<?php

namespace Exactum\Efac\Pdf;

use BaconQrCode\Renderer\Image\ImagickImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Exactum\Efac\Efac;
use Exactum\Efac\Services\External\ExternalService;

/**
 * Traduce el JSON de cualquier DTE (tal como se transmitio a Hacienda) a
 * secciones listas para pintar: identificacion, emisor/receptor, columnas
 * y filas de items, totales, pagos, etc. Los disenos de
 * resources/views/pdfs/designs/ solo se ocupan de la presentacion, asi un
 * mismo diseno sirve para todos los tipos de documento (factura, CCF, notas,
 * sujeto excluido, exportacion, retencion, donacion, liquidacion...).
 */
class DtePdfViewModel
{
    /**
     * Columnas posibles de cuerpoDocumento, en el orden en que se muestran.
     * Una columna aparece si algun item trae ese campo; las marcadas con
     * hideZero se omiten si todos sus valores son 0 (p. ej. ventas exentas
     * en una factura que no tiene ninguna).
     */
    private const ITEM_COLUMNS = [
        'numItem' => ['label' => '#', 'type' => 'int', 'align' => 'center'],
        'cantidad' => ['label' => 'Cant.', 'type' => 'qty', 'align' => 'center'],
        'uniMedida' => ['label' => 'Unidad', 'type' => 'unit', 'align' => 'center'],
        'codigo' => ['label' => 'Código', 'type' => 'text', 'align' => 'left'],
        'tipoDte' => ['label' => 'Tipo de documento', 'type' => 'dteType', 'align' => 'left'],
        'numDocumento' => ['label' => 'Nº documento', 'type' => 'text', 'align' => 'left'],
        'numeroDocumento' => ['label' => 'Doc. relacionado', 'type' => 'text', 'align' => 'left'],
        'fechaEmision' => ['label' => 'Fecha', 'type' => 'text', 'align' => 'center'],
        'descripcion' => ['label' => 'Descripción', 'type' => 'text', 'align' => 'left', 'wide' => true],
        'precioUni' => ['label' => 'P. unitario', 'type' => 'price', 'align' => 'right'],
        'valorUni' => ['label' => 'Valor unitario', 'type' => 'price', 'align' => 'right'],
        'montoDescu' => ['label' => 'Descuento', 'type' => 'money', 'align' => 'right', 'hideZero' => true],
        'ventaNoSuj' => ['label' => 'No sujetas', 'type' => 'money', 'align' => 'right', 'hideZero' => true],
        'ventaExenta' => ['label' => 'Exentas', 'type' => 'money', 'align' => 'right', 'hideZero' => true],
        'noGravado' => ['label' => 'No gravado', 'type' => 'money', 'align' => 'right', 'hideZero' => true],
        'exportaciones' => ['label' => 'Exportaciones', 'type' => 'money', 'align' => 'right', 'hideZero' => true],
        'montoSujetoGrav' => ['label' => 'Monto sujeto', 'type' => 'money', 'align' => 'right'],
        'ivaRetenido' => ['label' => 'IVA retenido', 'type' => 'money', 'align' => 'right'],
        'ivaItem' => ['label' => 'IVA', 'type' => 'money', 'align' => 'right', 'hideZero' => true],
        'compra' => ['label' => 'Compra', 'type' => 'money', 'align' => 'right'],
        'valor' => ['label' => 'Valor', 'type' => 'money', 'align' => 'right'],
        'ventaGravada' => ['label' => 'Gravadas', 'type' => 'money', 'align' => 'right'],
    ];

    /**
     * Campos de resumen, en orden. Se muestran si vienen en el JSON y no son
     * 0 (salvo "always"). El total final (ver GRAND_TOTAL_KEYS) se pinta
     * aparte, destacado.
     */
    private const SUMMARY_ROWS = [
        'totalNoSuj' => 'Ventas no sujetas',
        'totalExenta' => 'Ventas exentas',
        'totalGravada' => 'Ventas gravadas',
        'exportacion' => 'Exportaciones',
        'subTotalVentas' => 'Suma de ventas',
        'totalCompra' => 'Total de compras',
        'totalSujetoRetencion' => 'Total sujeto a retención',
        'descuNoSuj' => 'Descuento a no sujetas',
        'descuExenta' => 'Descuento a exentas',
        'descuGravada' => 'Descuento a gravadas',
        'descu' => 'Descuento',
        'totalDescu' => 'Total de descuentos',
        'subTotal' => 'Subtotal',
        '@tributos' => null,
        'totalIva' => 'IVA',
        'ivaPerci' => 'IVA percibido',
        'ivaPerci1' => 'IVA percibido',
        'ivaRete' => 'IVA retenido',
        'ivaRete1' => 'IVA retenido',
        'reteRenta' => 'Renta retenida',
        'seguro' => 'Seguro',
        'flete' => 'Flete',
        'montoTotalOperacion' => 'Monto total de la operación',
        'totalNoGravado' => 'Otros montos no afectos',
        'totalNoOnerosas' => 'Operaciones no onerosas',
        'saldoFavor' => 'Saldo a favor',
        'totalIvaRetenido' => 'Total IVA retenido',
    ];

    private const ALWAYS_SHOWN = ['subTotal', 'montoTotalOperacion'];

    /** El primero que exista es el total a destacar. */
    private const GRAND_TOTAL_KEYS = [
        'totalPagar' => 'Total a pagar',
        'total' => 'Total',
        'valorTotal' => 'Valor total',
        'totalIvaRetenido' => 'Total IVA retenido',
        'montoTotalOperacion' => 'Monto total de la operación',
        'totalCompra' => 'Total de compras',
    ];

    public function __construct(
        public readonly object $dte,
        public readonly string|false|null $sealReception,
        private readonly ?string $photoEntity,
    ) {
    }

    public function title(): string
    {
        return $this->lookup('dte_types', $this->dte->identificacion->tipoDte ?? null) ?? 'Documento Tributario Electrónico';
    }

    public function dteTypeCode(): string
    {
        return (string) ($this->dte->identificacion->tipoDte ?? '');
    }

    public function isTestEnvironment(): bool
    {
        return ($this->dte->identificacion->ambiente ?? '01') === '00';
    }

    /**
     * @return array<int, array{label: string, value: string, mono?: bool}>
     */
    public function identification(): array
    {
        $id = $this->dte->identificacion;

        $rows = [
            ['label' => 'Código de generación', 'value' => (string) $id->codigoGeneracion, 'mono' => true],
            ['label' => 'Número de control', 'value' => (string) $id->numeroControl, 'mono' => true],
            ['label' => 'Sello de recepción', 'value' => $this->sealReception ?: 'Pendiente', 'mono' => true],
            ['label' => 'Fecha y hora de emisión', 'value' => trim(($id->fecEmi ?? '') . ' ' . ($id->horEmi ?? ''))],
            ['label' => 'Modelo de facturación', 'value' => (string) $this->lookup('model_types', $id->tipoModelo ?? null)],
            ['label' => 'Tipo de transmisión', 'value' => (string) $this->lookup('operation_types', $id->tipoOperacion ?? null)],
        ];

        if (!empty($id->tipoContingencia)) {
            $rows[] = ['label' => 'Contingencia', 'value' => (string) ($this->lookup('contingency_types', $id->tipoContingencia) ?? $id->tipoContingencia)];
        }

        if (!empty($id->motivoContin)) {
            $rows[] = ['label' => 'Motivo de contingencia', 'value' => (string) $id->motivoContin];
        }

        if (!empty($id->tipoMoneda) && $id->tipoMoneda !== 'USD') {
            $rows[] = ['label' => 'Moneda', 'value' => (string) $id->tipoMoneda];
        }

        return $rows;
    }

    /**
     * @return array{name: string, tradeName: string|null, rows: array<int, array{label: string, value: string}>}
     */
    public function emitter(): array
    {
        $e = $this->dte->emisor;

        return [
            'name' => (string) ($e->nombre ?? ''),
            'tradeName' => $this->differentFrom($e->nombreComercial ?? null, $e->nombre ?? null),
            'rows' => $this->filledRows([
                'NIT' => $e->nit ?? null,
                'NRC' => $e->nrc ?? null,
                'Actividad económica' => $this->activity($e),
                'Dirección' => $this->address($e->direccion ?? null),
                'Teléfono' => $e->telefono ?? null,
                'Correo' => $e->correo ?? null,
                'Régimen' => isset($e->regimen) ? ($this->lookup('regimens', $e->regimen) ?? $e->regimen) : null,
                'Recinto fiscal' => $e->recintoFiscal ?? null,
            ]),
        ];
    }

    /**
     * @return array{title: string, name: string, tradeName: string|null, rows: array<int, array{label: string, value: string}>}|null
     */
    public function receiver(): ?array
    {
        $r = $this->dte->receptor ?? $this->dte->sujetoExcluido ?? $this->dte->donante ?? null;

        if (!$r) {
            return null;
        }

        $documentLabel = isset($r->tipoDocumento)
            ? ($this->lookup('doc_client_types', $r->tipoDocumento) ?? 'Documento')
            : 'NIT';

        $onlyAddress = isset($r->direccion) && $this->onlyAddress();

        return [
            'title' => match ($this->dteTypeCode()) {
                '14' => 'Sujeto excluido',
                '15' => 'Donante',
                default => 'Receptor',
            },
            'name' => (string) ($r->nombre ?? ''),
            'tradeName' => $this->differentFrom($r->nombreComercial ?? null, $r->nombre ?? null),
            'rows' => $this->filledRows([
                $documentLabel => $r->numDocumento ?? ($r->nit ?? null),
                'NRC' => $r->nrc ?? null,
                'Actividad económica' => $this->activity($r),
                'Dirección' => $onlyAddress ? ($r->direccion->complemento ?? null) : $this->address($r->direccion ?? null),
                'País' => $r->nombrePais ?? null,
                'Complemento' => is_string($r->complemento ?? null) ? $r->complemento : null,
                'Teléfono' => $r->telefono ?? null,
                'Correo' => $r->correo ?? null,
                'Título de los bienes' => isset($r->bienTitulo) ? ($this->lookup('property_objects', $r->bienTitulo) ?? $r->bienTitulo) : null,
            ]),
        ];
    }

    /**
     * @return array<int, array{type: string, number: string, date: string}>
     */
    public function relatedDocuments(): array
    {
        return collect($this->dte->documentoRelacionado ?? [])
            ->map(fn ($doc) => [
                'type' => (string) ($this->lookup('dte_types', $doc->tipoDocumento ?? null) ?? ($doc->tipoDocumento ?? '')),
                'number' => (string) ($doc->numeroDocumento ?? ''),
                'date' => (string) ($doc->fechaEmision ?? ''),
            ])
            ->all();
    }

    /**
     * @return array<int, array{label: string, value: string}>
     */
    public function otherDocuments(): array
    {
        return collect($this->dte->otrosDocumentos ?? [])
            ->map(fn ($doc) => [
                'label' => (string) ($doc->descDocumento ?? ($doc->codDocAsociado ?? 'Documento')),
                'value' => (string) ($doc->detalleDocumento ?? ''),
            ])
            ->all();
    }

    /**
     * @return array{nit: string, name: string}|null
     */
    public function thirdParty(): ?array
    {
        $t = $this->dte->ventaTercero ?? null;

        return $t ? ['nit' => (string) ($t->nit ?? ''), 'name' => (string) ($t->nombre ?? '')] : null;
    }

    /**
     * @return array<int, array{key: string, label: string, align: string, wide: bool, numeric: bool}>
     */
    public function itemColumns(): array
    {
        $items = $this->itemRowsSource();

        $columns = [];

        foreach (self::ITEM_COLUMNS as $key => $column) {
            $values = collect($items)->map(fn ($item) => $item->{$key} ?? null)->filter(fn ($value) => $value !== null && $value !== '');

            if ($values->isEmpty()) {
                continue;
            }

            if (($column['hideZero'] ?? false) && $values->every(fn ($value) => (float) $value == 0.0)) {
                continue;
            }

            $columns[] = [
                'key' => $key,
                'label' => $column['label'],
                'align' => $column['align'],
                'wide' => $column['wide'] ?? false,
                'numeric' => in_array($column['type'], ['money', 'price'], true),
            ];
        }

        return $columns;
    }

    /**
     * @return array<int, array<string, string>> [columnKey => valor formateado]
     */
    public function itemRows(): array
    {
        $columns = collect(self::ITEM_COLUMNS);

        return collect($this->itemRowsSource())
            ->map(function ($item) use ($columns) {
                $row = [];

                foreach ($columns as $key => $column) {
                    $row[$key] = $this->formatItemValue($column['type'], $item->{$key} ?? null);
                }

                return $row;
            })
            ->all();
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

        return collect(get_object_vars($body))
            ->reject(fn ($value) => is_array($value) || is_object($value) || $value === null || $value === '')
            ->map(fn ($value, $key) => [
                'label' => ucfirst(trim(preg_replace('/(?<!^)[A-Z]/', ' $0', $key))),
                'value' => is_numeric($value) && !str_contains((string) $key, 'Fecha') ? $this->money($value) : (string) $value,
            ])
            ->values()
            ->all();
    }

    /**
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

        foreach (self::SUMMARY_ROWS as $key => $label) {
            if ($key === '@tributos') {
                foreach ($summary->tributos ?? [] as $tribute) {
                    $rows[] = ['label' => (string) ($tribute->descripcion ?? $tribute->codigo), 'value' => $this->money($tribute->valor ?? 0)];
                }

                continue;
            }

            if ($key === $grandTotalKey || !property_exists($summary, $key) || $summary->{$key} === null) {
                continue;
            }

            if ((float) $summary->{$key} == 0.0 && !in_array($key, self::ALWAYS_SHOWN, true)) {
                continue;
            }

            // En la factura (01) los precios ya incluyen el IVA: totalIva es
            // informativo, no se suma.
            if ($key === 'totalIva' && $this->dteTypeCode() === '01') {
                $label = 'IVA incluido en los precios';
            }

            $rows[] = ['label' => $label, 'value' => $this->money($summary->{$key})];
        }

        return $rows;
    }

    /**
     * @return array{label: string, value: string}|null
     */
    public function grandTotal(): ?array
    {
        $key = $this->grandTotalKey();

        return $key ? ['label' => self::GRAND_TOTAL_KEYS[$key], 'value' => $this->money($this->dte->resumen->{$key})] : null;
    }

    public function amountInWords(): ?string
    {
        $summary = $this->dte->resumen ?? $this->dte->cuerpoDocumento ?? null;

        return is_object($summary) ? ($summary->totalLetras ?? $summary->totalIVAretenidoLetras ?? null) : null;
    }

    /**
     * @return array<int, array{label: string, value: string}>
     */
    public function conditions(): array
    {
        $summary = $this->dte->resumen ?? null;

        if (!$summary) {
            return [];
        }

        return $this->filledRows([
            'Condición de la operación' => isset($summary->condicionOperacion) ? $this->lookup('operation_conditions', $summary->condicionOperacion) : null,
            'Incoterm' => isset($summary->codIncoterms) ? trim(($summary->codIncoterms ?? '') . ' ' . ($summary->descIncoterms ?? '')) : null,
            'Pago electrónico' => $summary->numPagoElectronico ?? null,
            'Retención MH' => $summary->codigoRetencionMH ?? null,
        ]);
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

    public function observations(): ?string
    {
        $value = $this->dte->resumen->observaciones ?? ($this->dte->cuerpoDocumento->observaciones ?? null);

        return is_string($value) && trim($value) !== '' ? $value : null;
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

        return $this->filledRows([
            'Entrega' => $ext->nombEntrega ?? null,
            'Documento de quien entrega' => $ext->docuEntrega ?? null,
            'Recibe' => $ext->nombRecibe ?? null,
            'Documento de quien recibe' => $ext->docuRecibe ?? null,
            'Placa del vehículo' => $ext->placaVehiculo ?? null,
            'Observaciones' => $ext->observaciones ?? null,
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

    private function itemRowsSource(): array
    {
        $body = $this->dte->cuerpoDocumento ?? [];

        return is_array($body) ? $body : [];
    }

    private function grandTotalKey(): ?string
    {
        $summary = $this->dte->resumen ?? null;

        if (!$summary) {
            return null;
        }

        foreach (array_keys(self::GRAND_TOTAL_KEYS) as $key) {
            if (property_exists($summary, $key) && $summary->{$key} !== null) {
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
            return (bool) ExternalService::getAddressDte($this->dte->identificacion->codigoGeneracion);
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

    private function differentFrom(?string $value, ?string $other): ?string
    {
        return $value && mb_strtolower(trim($value)) !== mb_strtolower(trim((string) $other)) ? $value : null;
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
