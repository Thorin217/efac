@php
    /** @var \Exactum\Efac\Pdf\DtePdfViewModel $vm */
    $emitter = $vm->emitter();
    $receiver = $vm->receiver();
    $columns = $vm->itemColumns();
    $rows = $vm->itemRows();
    $grandTotal = $vm->grandTotal();
    $logo = $vm->logoPath();
    $identification = collect($vm->identification());
    $find = fn (string $label) => optional($identification->firstWhere('label', $label))['value'];
    $details = $identification->whereNotIn('label', ['Número de control', 'Fecha y hora de emisión', 'Código de generación', 'Sello de recepción'])->values();
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $vm->title() }}</title>
    <style>
        @page { margin: 0 0 44px 0; }
        * { box-sizing: border-box; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 8.5px; color: #24303d; line-height: 1.4; }
        table { border-collapse: collapse; width: 100%; }
        td, th { vertical-align: top; padding: 0; }
        .mono { font-family: 'DejaVu Sans Mono', monospace; font-size: 7.4px; }
        .muted { color: #7a8794; }
        .label { color: #7a8794; font-size: 6.5px; text-transform: uppercase; letter-spacing: 0.7px; }
        .right { text-align: right; } .center { text-align: center; } .left { text-align: left; }

        .band { background: #0f766e; color: #ffffff; padding: 22px 34px 18px; }
        .band .type { font-size: 17px; font-weight: bold; letter-spacing: 0.3px; }
        .band .sub { font-size: 7.5px; color: #c7ece7; letter-spacing: 1px; text-transform: uppercase; }
        .band .label { color: #a9ddd6; }
        .band .value { font-size: 9px; font-weight: bold; color: #ffffff; }
        .logo-box { background: #ffffff; padding: 6px; display: inline-block; }

        .content { padding: 14px 34px 0; }
        .test-banner { background: #fff4e5; color: #9a4b00; border-left: 3px solid #f59e0b; padding: 5px 8px; font-weight: bold; margin-bottom: 10px; }

        .card { background: #f4f7f8; padding: 9px 11px; }
        .card-title { color: #0f766e; font-size: 7px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.9px; margin-bottom: 4px; }
        .card-name { font-size: 10.5px; font-weight: bold; color: #1b2631; }
        .kv td { padding: 1px 0; }
        .kv td.k { color: #7a8794; width: 78px; padding-right: 6px; white-space: nowrap; }

        .codes td { padding: 6px 0; border-bottom: 0.6px solid #e3e9ec; }

        .items { margin-top: 12px; }
        .items th { color: #0f766e; font-size: 7px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.4px; padding: 5px 5px; border-bottom: 1.4px solid #0f766e; }
        .items td { padding: 5px 5px; border-bottom: 0.6px solid #e3e9ec; }

        .totals td { padding: 3px 0; }
        .totals td.v { text-align: right; white-space: nowrap; }
        .grand { background: #0f766e; color: #fff; padding: 9px 12px; margin-top: 6px; }
        .grand .amount { font-size: 16px; font-weight: bold; }

        .pill { background: #e6f4f2; color: #0f766e; padding: 2px 6px; font-size: 7px; font-weight: bold; }
        .small-table th { text-align: left; color: #7a8794; font-size: 6.5px; text-transform: uppercase; letter-spacing: 0.5px; padding: 3px 4px; border-bottom: 0.6px solid #cfd8dd; font-weight: normal; }
        .small-table td { padding: 3px 4px; border-bottom: 0.6px solid #eef2f4; }

        .footer { position: fixed; bottom: -30px; left: 34px; right: 34px; font-size: 7px; color: #9aa6b1; }
        .footer .page:after { content: "Página " counter(page); }
    </style>
</head>
<body>
    <div class="footer">
        <table>
            <tr>
                <td>{{ $emitter['name'] }} · {{ $vm->title() }}</td>
                <td class="right"><span class="page"></span></td>
            </tr>
        </table>
    </div>

    {{-- Franja superior --}}
    <div class="band">
        <table>
            <tr>
                <td style="width: 55%;">
                    @if ($logo)
                        <div class="logo-box"><img src="{{ $logo }}" style="max-width: 150px; max-height: 48px;"></div>
                        <div style="height: 8px;"></div>
                    @endif
                    <div class="sub">Documento tributario electrónico</div>
                    <div class="type">{{ $vm->title() }}</div>
                </td>
                <td style="width: 45%;" class="right">
                    <div class="label">Número de control</div>
                    <div class="value mono" style="font-size: 8.5px; color: #fff;">{{ $find('Número de control') }}</div>
                    <div style="height: 6px;"></div>
                    <div class="label">Fecha y hora de emisión</div>
                    <div class="value">{{ $find('Fecha y hora de emisión') }}</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="content">
        @if ($vm->isTestEnvironment())
            <div class="test-banner">Ambiente de pruebas — documento sin validez fiscal</div>
        @endif

        {{-- Emisor / Receptor --}}
        <table>
            <tr>
                <td style="width: {{ $receiver ? '50%' : '100%' }}; padding-right: {{ $receiver ? '6px' : '0' }};">
                    <div class="card">
                        <div class="card-title">Emisor</div>
                        <div class="card-name">{{ $emitter['name'] }}</div>
                        @if ($emitter['tradeName'])
                            <div class="muted" style="margin-bottom: 3px;">{{ $emitter['tradeName'] }}</div>
                        @endif
                        <table class="kv">
                            @foreach ($emitter['rows'] as $row)
                                <tr><td class="k">{{ $row['label'] }}</td><td>{{ $row['value'] }}</td></tr>
                            @endforeach
                        </table>
                    </div>
                </td>
                @if ($receiver)
                    <td style="width: 50%; padding-left: 6px;">
                        <div class="card">
                            <div class="card-title">{{ $receiver['title'] }}</div>
                            <div class="card-name">{{ $receiver['name'] }}</div>
                            @if ($receiver['tradeName'])
                                <div class="muted" style="margin-bottom: 3px;">{{ $receiver['tradeName'] }}</div>
                            @endif
                            <table class="kv">
                                @foreach ($receiver['rows'] as $row)
                                    <tr><td class="k">{{ $row['label'] }}</td><td>{{ $row['value'] }}</td></tr>
                                @endforeach
                            </table>
                        </div>
                    </td>
                @endif
            </tr>
        </table>

        {{-- Codigos + QR --}}
        <table style="margin-top: 10px;">
            <tr>
                <td>
                    <table class="codes">
                        <tr>
                            <td style="width: 50%; padding-right: 10px;">
                                <div class="label">Código de generación</div>
                                <div class="mono">{{ $find('Código de generación') }}</div>
                            </td>
                            <td style="width: 50%;">
                                <div class="label">Sello de recepción</div>
                                <div class="mono">{{ $find('Sello de recepción') }}</div>
                            </td>
                        </tr>
                    </table>
                    <table style="margin-top: 6px;">
                        <tr>
                            @foreach ($details as $row)
                                <td style="padding-right: 10px;">
                                    <div class="label">{{ $row['label'] }}</div>
                                    <div>{{ $row['value'] }}</div>
                                </td>
                            @endforeach
                        </tr>
                    </table>
                </td>
                <td style="width: 86px;" class="right">
                    <img src="data:image/png;base64,{{ $vm->qrCodeBase64() }}" style="width: 78px; height: 78px;">
                </td>
            </tr>
        </table>

        @if ($vm->relatedDocuments())
            <div style="margin-top: 10px;">
                <div class="card-title">Documentos relacionados</div>
                <table class="small-table">
                    <tr><th>Tipo</th><th>Número</th><th>Fecha</th></tr>
                    @foreach ($vm->relatedDocuments() as $doc)
                        <tr><td>{{ $doc['type'] }}</td><td class="mono">{{ $doc['number'] }}</td><td>{{ $doc['date'] }}</td></tr>
                    @endforeach
                </table>
            </div>
        @endif

        @if ($vm->otherDocuments() || $vm->thirdParty())
            <div style="margin-top: 10px;">
                <div class="card-title">Información adicional</div>
                <table class="kv">
                    @foreach ($vm->otherDocuments() as $doc)
                        <tr><td class="k" style="width: 120px;">{{ $doc['label'] }}</td><td>{{ $doc['value'] }}</td></tr>
                    @endforeach
                    @if ($third = $vm->thirdParty())
                        <tr><td class="k" style="width: 120px;">Venta a cuenta de</td><td>{{ $third['name'] }} (NIT {{ $third['nit'] }})</td></tr>
                    @endif
                </table>
            </div>
        @endif

        {{-- Detalle --}}
        @if ($columns)
            <table class="items">
                <thead>
                    <tr>
                        @foreach ($columns as $column)
                            <th class="{{ $column['align'] }}" @if ($column['wide']) style="width: 38%;" @endif>{{ $column['label'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            @foreach ($columns as $column)
                                <td class="{{ $column['align'] }}" @if ($column['wide']) style="font-weight: bold; color: #1b2631;" @endif>{{ $row[$column['key']] }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @elseif ($vm->bodyFields())
            <div class="card" style="margin-top: 12px;">
                <div class="card-title">Detalle</div>
                <table class="kv">
                    @foreach ($vm->bodyFields() as $row)
                        <tr><td class="k" style="width: 180px;">{{ $row['label'] }}</td><td>{{ $row['value'] }}</td></tr>
                    @endforeach
                </table>
            </div>
        @endif

        {{-- Resumen --}}
        <table style="margin-top: 12px; page-break-inside: avoid;">
            <tr>
                <td style="width: 55%; padding-right: 16px;">
                    @if ($vm->amountInWords())
                        <div class="label">Total en letras</div>
                        <div style="margin-bottom: 7px; font-weight: bold;">{{ $vm->amountInWords() }}</div>
                    @endif

                    @if ($vm->conditions())
                        <div style="margin-bottom: 6px;">
                            @foreach ($vm->conditions() as $row)
                                <span class="label">{{ $row['label'] }}</span> <span class="pill">{{ $row['value'] }}</span>&nbsp;&nbsp;
                            @endforeach
                        </div>
                    @endif

                    @if ($vm->payments())
                        <table class="small-table" style="margin-bottom: 7px;">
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
                        <div class="label">Observaciones</div>
                        <div style="margin-bottom: 7px;">{{ $vm->observations() }}</div>
                    @endif

                    @if ($vm->extension())
                        <table class="kv">
                            @foreach ($vm->extension() as $row)
                                <tr><td class="k" style="width: 110px;">{{ $row['label'] }}</td><td>{{ $row['value'] }}</td></tr>
                            @endforeach
                        </table>
                    @endif
                </td>
                <td style="width: 45%;">
                    <table class="totals">
                        @foreach ($vm->summaryRows() as $row)
                            <tr><td class="muted">{{ $row['label'] }}</td><td class="v">{{ $row['value'] }}</td></tr>
                        @endforeach
                    </table>
                    @if ($grandTotal)
                        <div class="grand">
                            <table>
                                <tr>
                                    <td style="vertical-align: middle; font-size: 8px; text-transform: uppercase; letter-spacing: 0.8px;">{{ $grandTotal['label'] }}</td>
                                    <td class="right amount">{{ $grandTotal['value'] }}</td>
                                </tr>
                            </table>
                        </div>
                    @endif
                </td>
            </tr>
        </table>

        @if ($vm->appendix())
            <div style="margin-top: 12px;">
                <div class="card-title">Apéndice</div>
                <table class="kv">
                    @foreach ($vm->appendix() as $row)
                        <tr><td class="k" style="width: 140px;">{{ $row['label'] }}</td><td>{{ $row['value'] }}</td></tr>
                    @endforeach
                </table>
            </div>
        @endif
    </div>
</body>
</html>
