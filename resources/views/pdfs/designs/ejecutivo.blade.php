@php
    /** @var \Exactum\Efac\Pdf\DtePdfViewModel $vm */
    $emitter = $vm->emitter();
    $receiver = $vm->receiver();
    $columns = $vm->itemColumns();
    $rows = $vm->itemRows();
    $grandTotal = $vm->grandTotal();
    $logo = $vm->logoPath();
    $identification = collect($vm->identification());
    $headline = $identification->whereIn('label', ['Número de control', 'Fecha y hora de emisión'])->values();
    $details = $identification->whereNotIn('label', ['Número de control', 'Fecha y hora de emisión'])->values();
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $vm->title() }}</title>
    <style>
        @page { margin: 34px 34px 46px 34px; }
        * { box-sizing: border-box; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 8.5px; color: #1f2933; line-height: 1.35; }
        table { border-collapse: collapse; width: 100%; }
        td, th { vertical-align: top; padding: 0; }
        .mono { font-family: 'DejaVu Sans Mono', monospace; font-size: 7.5px; letter-spacing: -0.1px; }
        .muted { color: #6b7785; }
        .navy { color: #1f3a5f; }
        .upper { text-transform: uppercase; letter-spacing: 0.6px; }

        .footer { position: fixed; bottom: -30px; left: 0; right: 0; font-size: 7px; color: #8a96a3; border-top: 0.6px solid #c9d2dc; padding-top: 5px; }
        .footer .page:after { content: "Página " counter(page); }

        .test-banner { background: #fdecea; color: #a12a1f; border: 0.8px solid #e8a39b; text-align: center; font-weight: bold; padding: 4px; margin-bottom: 8px; font-size: 8px; letter-spacing: 0.5px; }

        .emitter-name { font-size: 13px; font-weight: bold; color: #1f3a5f; }
        .emitter-trade { font-size: 9px; color: #52606d; margin-bottom: 3px; }
        .kv td { padding: 1px 0; }
        .kv td.k { color: #6b7785; width: 92px; padding-right: 6px; white-space: nowrap; }

        .doc-box { border: 1.2px solid #1f3a5f; }
        .doc-box .head { background: #1f3a5f; color: #fff; text-align: center; padding: 4px 6px; font-size: 7px; letter-spacing: 1px; }
        .doc-box .type { text-align: center; font-size: 12px; font-weight: bold; color: #1f3a5f; padding: 7px 8px 5px; text-transform: uppercase; }
        .doc-box .kv { margin: 0 8px 7px; width: auto; }

        .section { border: 0.8px solid #c9d2dc; margin-top: 9px; }
        .section-title { background: #eef2f6; border-bottom: 0.8px solid #c9d2dc; color: #1f3a5f; font-weight: bold; font-size: 7.5px; padding: 3px 7px; letter-spacing: 0.8px; text-transform: uppercase; }
        .section-body { padding: 6px 7px; }

        .party-name { font-size: 10px; font-weight: bold; color: #1f2933; }

        .items { margin-top: 9px; }
        .items th { background: #1f3a5f; color: #fff; font-size: 7px; font-weight: bold; padding: 4px 4px; text-transform: uppercase; letter-spacing: 0.3px; border: 0.6px solid #1f3a5f; }
        .items td { padding: 3.5px 4px; border-bottom: 0.6px solid #dde3ea; border-left: 0.6px solid #eef2f6; border-right: 0.6px solid #eef2f6; }
        .items tr.alt td { background: #f7f9fb; }
        .right { text-align: right; } .center { text-align: center; } .left { text-align: left; }

        .totals td { padding: 2.5px 7px; border-bottom: 0.6px solid #eef2f6; }
        .totals td.v { text-align: right; white-space: nowrap; }
        .grand td { background: #1f3a5f; color: #fff; font-weight: bold; font-size: 10.5px; padding: 6px 7px; }

        .small-table th { text-align: left; font-size: 7px; color: #6b7785; font-weight: bold; padding: 2px 4px; border-bottom: 0.6px solid #c9d2dc; text-transform: uppercase; }
        .small-table td { padding: 2.5px 4px; border-bottom: 0.6px solid #eef2f6; }
        .words { font-style: italic; color: #1f3a5f; }
    </style>
</head>
<body>
    <div class="footer">
        <table>
            <tr>
                <td>Documento Tributario Electrónico · {{ $vm->title() }} · <span class="mono">{{ $vm->dte->identificacion->codigoGeneracion }}</span></td>
                <td class="right"><span class="page"></span></td>
            </tr>
        </table>
    </div>

    @if ($vm->isTestEnvironment())
        <div class="test-banner">AMBIENTE DE PRUEBAS — DOCUMENTO SIN VALIDEZ FISCAL</div>
    @endif

    {{-- Encabezado: emisor a la izquierda, recuadro del documento a la derecha --}}
    <table>
        <tr>
            <td style="width: 60%; padding-right: 14px;">
                @if ($logo)
                    <img src="{{ $logo }}" style="max-width: 170px; max-height: 58px; margin-bottom: 6px;">
                @endif
                <div class="emitter-name">{{ $emitter['name'] }}</div>
                @if ($emitter['tradeName'])
                    <div class="emitter-trade">{{ $emitter['tradeName'] }}</div>
                @endif
                <table class="kv">
                    @foreach ($emitter['rows'] as $row)
                        <tr><td class="k">{{ $row['label'] }}</td><td>{{ $row['value'] }}</td></tr>
                    @endforeach
                </table>
            </td>
            <td style="width: 40%;">
                <div class="doc-box">
                    <div class="head">DOCUMENTO TRIBUTARIO ELECTRÓNICO</div>
                    <div class="type">{{ $vm->title() }}</div>
                    <table class="kv">
                        @foreach ($headline as $row)
                            <tr><td class="k">{{ $row['label'] }}</td><td class="{{ ($row['mono'] ?? false) ? 'mono' : '' }}" style="font-weight: bold;">{{ $row['value'] }}</td></tr>
                        @endforeach
                    </table>
                </div>
            </td>
        </tr>
    </table>

    {{-- Identificacion + QR --}}
    <div class="section">
        <div class="section-title">Identificación del documento</div>
        <div class="section-body">
            <table>
                <tr>
                    <td>
                        <table class="kv">
                            @foreach ($details as $row)
                                <tr>
                                    <td class="k" style="width: 120px;">{{ $row['label'] }}</td>
                                    <td class="{{ ($row['mono'] ?? false) ? 'mono' : '' }}">{{ $row['value'] }}</td>
                                </tr>
                            @endforeach
                        </table>
                    </td>
                    <td style="width: 92px;" class="center">
                        <img src="data:image/png;base64,{{ $vm->qrCodeBase64() }}" style="width: 82px; height: 82px;">
                        <div class="muted" style="font-size: 6.5px;">Consulta pública en Hacienda</div>
                    </td>
                </tr>
            </table>
        </div>
    </div>

    {{-- Receptor --}}
    @if ($receiver)
        <div class="section">
            <div class="section-title">{{ $receiver['title'] }}</div>
            <div class="section-body">
                <div class="party-name">{{ $receiver['name'] }}</div>
                @if ($receiver['tradeName'])
                    <div class="muted" style="margin-bottom: 2px;">{{ $receiver['tradeName'] }}</div>
                @endif
                @php $half = (int) ceil(count($receiver['rows']) / 2); @endphp
                <table style="margin-top: 3px;">
                    <tr>
                        @foreach (array_chunk($receiver['rows'], max(1, $half)) as $chunk)
                            <td style="width: 50%; padding-right: 10px;">
                                <table class="kv">
                                    @foreach ($chunk as $row)
                                        <tr><td class="k">{{ $row['label'] }}</td><td>{{ $row['value'] }}</td></tr>
                                    @endforeach
                                </table>
                            </td>
                        @endforeach
                    </tr>
                </table>
            </div>
        </div>
    @endif

    {{-- Documentos relacionados / otros / tercero --}}
    @if ($vm->relatedDocuments())
        <div class="section">
            <div class="section-title">Documentos relacionados</div>
            <div class="section-body">
                <table class="small-table">
                    <tr><th>Tipo de documento</th><th>Número de documento</th><th>Fecha de emisión</th></tr>
                    @foreach ($vm->relatedDocuments() as $doc)
                        <tr><td>{{ $doc['type'] }}</td><td class="mono">{{ $doc['number'] }}</td><td>{{ $doc['date'] }}</td></tr>
                    @endforeach
                </table>
            </div>
        </div>
    @endif

    @if ($vm->otherDocuments() || $vm->thirdParty())
        <div class="section">
            <div class="section-title">Información adicional</div>
            <div class="section-body">
                <table class="kv">
                    @foreach ($vm->otherDocuments() as $doc)
                        <tr><td class="k">{{ $doc['label'] }}</td><td>{{ $doc['value'] }}</td></tr>
                    @endforeach
                    @if ($third = $vm->thirdParty())
                        <tr><td class="k">Venta a cuenta de</td><td>{{ $third['name'] }} (NIT {{ $third['nit'] }})</td></tr>
                    @endif
                </table>
            </div>
        </div>
    @endif

    {{-- Detalle --}}
    @if ($columns)
        <table class="items">
            <thead>
                <tr>
                    @foreach ($columns as $column)
                        <th class="{{ $column['align'] }}" @if ($column['wide']) style="width: 36%;" @endif>{{ $column['label'] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $index => $row)
                    <tr class="{{ $index % 2 ? 'alt' : '' }}">
                        @foreach ($columns as $column)
                            <td class="{{ $column['align'] }}">{{ $row[$column['key']] }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    @elseif ($vm->bodyFields())
        <div class="section">
            <div class="section-title">Detalle</div>
            <div class="section-body">
                <table class="kv">
                    @foreach ($vm->bodyFields() as $row)
                        <tr><td class="k" style="width: 180px;">{{ $row['label'] }}</td><td>{{ $row['value'] }}</td></tr>
                    @endforeach
                </table>
            </div>
        </div>
    @endif

    {{-- Pie: letras/condiciones a la izquierda, totales a la derecha --}}
    <table style="margin-top: 10px; page-break-inside: avoid;">
        <tr>
            <td style="width: 56%; padding-right: 12px;">
                @if ($vm->amountInWords())
                    <div class="muted upper" style="font-size: 6.5px;">Total en letras</div>
                    <div class="words" style="margin-bottom: 6px;">{{ $vm->amountInWords() }}</div>
                @endif

                @if ($vm->conditions())
                    <table class="kv" style="margin-bottom: 5px;">
                        @foreach ($vm->conditions() as $row)
                            <tr><td class="k" style="width: 120px;">{{ $row['label'] }}</td><td>{{ $row['value'] }}</td></tr>
                        @endforeach
                    </table>
                @endif

                @if ($vm->payments())
                    <table class="small-table" style="margin-bottom: 6px;">
                        <tr><th>Forma de pago</th><th>Referencia</th><th>Plazo</th><th class="right">Monto</th></tr>
                        @foreach ($vm->payments() as $payment)
                            <tr>
                                <td>{{ $payment['method'] }}</td>
                                <td>{{ $payment['reference'] }}</td>
                                <td>{{ $payment['term'] }}</td>
                                <td class="right">{{ $payment['amount'] }}</td>
                            </tr>
                        @endforeach
                    </table>
                @endif

                @if ($vm->observations())
                    <div class="muted upper" style="font-size: 6.5px;">Observaciones</div>
                    <div style="margin-bottom: 6px;">{{ $vm->observations() }}</div>
                @endif

                @if ($vm->extension())
                    <table class="kv">
                        @foreach ($vm->extension() as $row)
                            <tr><td class="k" style="width: 120px;">{{ $row['label'] }}</td><td>{{ $row['value'] }}</td></tr>
                        @endforeach
                    </table>
                @endif
            </td>
            <td style="width: 44%;">
                <table class="totals" style="border: 0.8px solid #c9d2dc;">
                    @foreach ($vm->summaryRows() as $row)
                        <tr><td>{{ $row['label'] }}</td><td class="v">{{ $row['value'] }}</td></tr>
                    @endforeach
                    @if ($grandTotal)
                        <tr class="grand"><td>{{ $grandTotal['label'] }}</td><td class="right">{{ $grandTotal['value'] }}</td></tr>
                    @endif
                </table>
            </td>
        </tr>
    </table>

    @if ($vm->appendix())
        <div class="section">
            <div class="section-title">Apéndice</div>
            <div class="section-body">
                <table class="kv">
                    @foreach ($vm->appendix() as $row)
                        <tr><td class="k" style="width: 140px;">{{ $row['label'] }}</td><td>{{ $row['value'] }}</td></tr>
                    @endforeach
                </table>
            </div>
        </div>
    @endif
</body>
</html>
