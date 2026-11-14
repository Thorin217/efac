@php
    /** @var \Exactum\Efac\Pdf\DtePdfViewModel $vm */
    $emitter = $vm->emitter();
    $receiver = $vm->receiver();
    $columns = $vm->itemColumns();
    $rows = $vm->itemRows();
    $grandTotal = $vm->grandTotal();
    $logo = $vm->logoPath();
    $identification = $vm->identification();
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $vm->title() }}</title>
    <style>
        @page { margin: 26px 28px 36px 28px; }
        * { box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 7px; color: #000; line-height: 1.25; }
        table { border-collapse: collapse; width: 100%; }
        td, th { vertical-align: top; padding: 0; }
        .mono { font-family: 'DejaVu Sans Mono', monospace; font-size: 6.6px; }
        .b { font-weight: bold; }
        .right { text-align: right; } .center { text-align: center; } .left { text-align: left; }
        .rule { border-top: 1.2px solid #000; margin: 5px 0; }
        .thin { border-top: 0.5px solid #000; margin: 4px 0; }
        .h { font-weight: bold; font-size: 6.5px; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 2px; }

        .kv td { padding: 0.5px 0; }
        .kv td.k { width: 70px; padding-right: 4px; white-space: nowrap; }

        .items th { font-size: 6.3px; text-transform: uppercase; padding: 2px 3px; border-top: 1px solid #000; border-bottom: 1px solid #000; }
        .items td { padding: 1.6px 3px; border-bottom: 0.3px dotted #777; }

        .totals td { padding: 1px 0; }
        .totals td.v { text-align: right; white-space: nowrap; }
        .grand td { border-top: 1.2px solid #000; border-bottom: 1.2px solid #000; font-weight: bold; font-size: 9px; padding: 3px 0; }

        .footer { position: fixed; bottom: -24px; left: 0; right: 0; font-size: 6px; }
        .footer .page:after { content: "Pág. " counter(page); }
    </style>
</head>
<body>
    <div class="footer">
        <table>
            <tr>
                <td class="mono">{{ $vm->dte->identificacion->codigoGeneracion }}</td>
                <td class="right"><span class="page"></span></td>
            </tr>
        </table>
    </div>

    {{-- Encabezado en tres columnas: emisor / documento / QR --}}
    <table>
        <tr>
            <td style="width: 42%; padding-right: 8px;">
                @if ($logo)
                    <img src="{{ $logo }}" style="max-width: 110px; max-height: 36px; margin-bottom: 3px;">
                @endif
                <div class="b" style="font-size: 9px;">{{ $emitter['name'] }}</div>
                @if ($emitter['tradeName'])
                    <div>{{ $emitter['tradeName'] }}</div>
                @endif
                <table class="kv" style="margin-top: 2px;">
                    @foreach ($emitter['rows'] as $row)
                        <tr><td class="k">{{ $row['label'] }}</td><td>{{ $row['value'] }}</td></tr>
                    @endforeach
                </table>
            </td>
            <td style="width: 44%; padding-right: 8px;">
                <div class="b" style="font-size: 10px; text-transform: uppercase;">{{ $vm->title() }}</div>
                <div style="font-size: 6px; margin-bottom: 3px;">DOCUMENTO TRIBUTARIO ELECTRÓNICO</div>
                @if ($vm->isTestEnvironment())
                    <div class="b" style="border: 1px solid #000; padding: 1.5px 3px; margin-bottom: 3px;">AMBIENTE DE PRUEBAS · SIN VALIDEZ FISCAL</div>
                @endif
                <table class="kv">
                    @foreach ($identification as $row)
                        <tr>
                            <td class="k" style="width: 88px;">{{ $row['label'] }}</td>
                            <td class="{{ ($row['mono'] ?? false) ? 'mono' : '' }}">{{ $row['value'] }}</td>
                        </tr>
                    @endforeach
                </table>
            </td>
            <td style="width: 14%;" class="right">
                <img src="data:image/png;base64,{{ $vm->qrCodeBase64() }}" style="width: 68px; height: 68px;">
            </td>
        </tr>
    </table>

    <div class="rule"></div>

    @if ($receiver)
        <div class="h">{{ $receiver['title'] }}</div>
        <table>
            <tr>
                <td style="width: 40%; padding-right: 8px;">
                    <div class="b">{{ $receiver['name'] }}</div>
                    @if ($receiver['tradeName'])
                        <div>{{ $receiver['tradeName'] }}</div>
                    @endif
                </td>
                @php $half = (int) ceil(count($receiver['rows']) / 2); @endphp
                @foreach (array_chunk($receiver['rows'], max(1, $half)) as $chunk)
                    <td style="width: 30%; padding-right: 6px;">
                        <table class="kv">
                            @foreach ($chunk as $row)
                                <tr><td class="k" style="width: 52px;">{{ $row['label'] }}</td><td>{{ $row['value'] }}</td></tr>
                            @endforeach
                        </table>
                    </td>
                @endforeach
            </tr>
        </table>
        <div class="thin"></div>
    @endif

    @if ($vm->relatedDocuments())
        <div class="h">Documentos relacionados</div>
        <table class="kv">
            @foreach ($vm->relatedDocuments() as $doc)
                <tr><td style="width: 35%;">{{ $doc['type'] }}</td><td class="mono">{{ $doc['number'] }}</td><td class="right">{{ $doc['date'] }}</td></tr>
            @endforeach
        </table>
        <div class="thin"></div>
    @endif

    @if ($vm->otherDocuments() || $vm->thirdParty())
        <table class="kv">
            @foreach ($vm->otherDocuments() as $doc)
                <tr><td class="k" style="width: 110px;">{{ $doc['label'] }}</td><td>{{ $doc['value'] }}</td></tr>
            @endforeach
            @if ($third = $vm->thirdParty())
                <tr><td class="k" style="width: 110px;">Venta a cuenta de</td><td>{{ $third['name'] }} (NIT {{ $third['nit'] }})</td></tr>
            @endif
        </table>
        <div class="thin"></div>
    @endif

    @if ($columns)
        <table class="items">
            <thead>
                <tr>
                    @foreach ($columns as $column)
                        <th class="{{ $column['align'] }}" @if ($column['wide']) style="width: 40%;" @endif>{{ $column['label'] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr>
                        @foreach ($columns as $column)
                            <td class="{{ $column['align'] }}">{{ $row[$column['key']] }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    @elseif ($vm->bodyFields())
        <div class="h">Detalle</div>
        <table class="kv">
            @foreach ($vm->bodyFields() as $row)
                <tr><td class="k" style="width: 160px;">{{ $row['label'] }}</td><td>{{ $row['value'] }}</td></tr>
            @endforeach
        </table>
    @endif

    <table style="margin-top: 6px; page-break-inside: avoid;">
        <tr>
            <td style="width: 60%; padding-right: 12px;">
                @if ($vm->amountInWords())
                    <div><span class="b">SON:</span> {{ $vm->amountInWords() }}</div>
                @endif
                @if ($vm->conditions())
                    <div style="margin-top: 2px;">
                        @foreach ($vm->conditions() as $row)
                            <span class="b">{{ $row['label'] }}:</span> {{ $row['value'] }}&nbsp;&nbsp;
                        @endforeach
                    </div>
                @endif
                @if ($vm->payments())
                    <div style="margin-top: 2px;">
                        @foreach ($vm->payments() as $payment)
                            <div>
                                <span class="b">Pago:</span> {{ $payment['method'] }} {{ $payment['amount'] }}
                                @if ($payment['reference']) · Ref. {{ $payment['reference'] }} @endif
                                @if ($payment['term']) · {{ $payment['term'] }} @endif
                            </div>
                        @endforeach
                    </div>
                @endif
                @if ($vm->observations())
                    <div style="margin-top: 2px;"><span class="b">Observaciones:</span> {{ $vm->observations() }}</div>
                @endif
                @if ($vm->extension())
                    <div style="margin-top: 2px;">
                        @foreach ($vm->extension() as $row)
                            <span class="b">{{ $row['label'] }}:</span> {{ $row['value'] }}&nbsp;&nbsp;
                        @endforeach
                    </div>
                @endif
                @if ($vm->appendix())
                    <div style="margin-top: 2px;">
                        @foreach ($vm->appendix() as $row)
                            <span class="b">{{ $row['label'] }}:</span> {{ $row['value'] }}&nbsp;&nbsp;
                        @endforeach
                    </div>
                @endif
            </td>
            <td style="width: 40%;">
                <table class="totals">
                    @foreach ($vm->summaryRows() as $row)
                        <tr><td>{{ $row['label'] }}</td><td class="v">{{ $row['value'] }}</td></tr>
                    @endforeach
                    @if ($grandTotal)
                        <tr class="grand"><td>{{ strtoupper($grandTotal['label']) }}</td><td class="right">{{ $grandTotal['value'] }}</td></tr>
                    @endif
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
