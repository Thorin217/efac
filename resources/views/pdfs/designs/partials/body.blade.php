{{--
    Contenido comun a todos los disenos, segun las representaciones graficas
    del Manual Funcional del Sistema de Transmision (seccion XXII): cada
    diseno solo aporta estilos (mismas clases) y su encabezado.

    Clases: .sec .sec-title .sec-body .kv (td.k) .lbl .party-name .items
    (.dense) .totals .grand .small-table .words
--}}
@php
    /** @var \Exactum\Efac\Pdf\DtePdfViewModel $vm */
    $emitter = $vm->emitter();
    $receiver = $vm->receiver();
    $columns = $vm->itemColumns();
    $rows = $vm->itemRows();
    $itemTotals = $vm->itemTotals();
    $grandTotal = $vm->grandTotal();
    $qrSize = $qrSize ?? 78;
@endphp

{{-- Identificacion (con sello de recepcion) --}}
<div class="sec">
    <div class="sec-title">Identificación</div>
    <div class="sec-body">
        <table>
            <tr>
                <td style="width: 52%; padding-right: 8px;">
                    <table class="kv">
                        @foreach ($vm->identificationCodes() as $row)
                            <tr><td class="k" style="width: 98px;">{{ $row['label'] }}:</td><td class="mono">{{ $row['value'] }}</td></tr>
                        @endforeach
                    </table>
                </td>
                <td style="padding-right: 8px;">
                    <table class="kv">
                        @foreach ($vm->identificationDetails() as $row)
                            <tr><td class="k" style="width: 112px;">{{ $row['label'] }}:</td><td>{{ $row['value'] }}</td></tr>
                        @endforeach
                    </table>
                </td>
                <td style="width: {{ $qrSize + 4 }}px; text-align: right;">
                    <img src="data:image/png;base64,{{ $vm->qrCodeBase64() }}" style="width: {{ $qrSize }}px; height: {{ $qrSize }}px;">
                </td>
            </tr>
        </table>
    </div>
</div>

{{-- Emisor / Receptor --}}
<table class="parties">
    <tr>
        <td style="width: {{ $receiver ? '50%' : '100%' }}; padding-right: {{ $receiver ? '4px' : '0' }};">
            <div class="sec party">
                <div class="sec-title">{{ $emitter['title'] }}</div>
                <div class="sec-body">
                    <table class="kv">
                        <tr><td class="k">Nombre:</td><td class="party-name">{{ $emitter['name'] }}</td></tr>
                        @foreach ($emitter['rows'] as $row)
                            <tr><td class="k">{{ $row['label'] }}:</td><td>{{ $row['value'] }}</td></tr>
                        @endforeach
                    </table>
                </div>
            </div>
        </td>
        @if ($receiver)
            <td style="width: 50%; padding-left: 4px;">
                <div class="sec party">
                    <div class="sec-title">{{ $receiver['title'] }}</div>
                    <div class="sec-body">
                        <table class="kv">
                            <tr><td class="k">Nombre:</td><td class="party-name">{{ $receiver['name'] }}</td></tr>
                            @foreach ($receiver['rows'] as $row)
                                <tr><td class="k">{{ $row['label'] }}:</td><td>{{ $row['value'] }}</td></tr>
                            @endforeach
                        </table>
                    </div>
                </div>
            </td>
        @endif
    </tr>
</table>

{{-- Secciones "D": si no se llenaron, el nombre de la seccion con un guion --}}
@foreach ($vm->optionalSections() as $section)
    @if ($section['rows'])
        <div class="sec">
            <div class="sec-title">{{ $section['title'] }}</div>
            <div class="sec-body">
                <table class="small-table">
                    <tr>
                        @foreach ($section['columns'] as $column)
                            <th>{{ $column }}</th>
                        @endforeach
                    </tr>
                    @foreach ($section['rows'] as $sectionRow)
                        <tr>
                            @foreach ($sectionRow as $value)
                                <td>{{ $value !== '' ? $value : \Exactum\Efac\Pdf\DtePdfViewModel::DASH }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </table>
            </div>
        </div>
    @else
        <div class="sec sec-empty">
            <div class="sec-title">{{ $section['title'] }}: <span class="dash">{{ \Exactum\Efac\Pdf\DtePdfViewModel::DASH }}</span></div>
        </div>
    @endif
@endforeach

{{-- Cuerpo del documento --}}
@if ($columns)
    <table class="items {{ $vm->denseItems() ? 'dense' : '' }}">
        <thead>
            <tr>
                @foreach ($columns as $column)
                    <th class="{{ $column['align'] }}" @if ($column['wide']) style="width: 30%;" @endif>{{ $column['label'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $index => $row)
                <tr class="{{ $index % 2 ? 'alt' : '' }}">
                    @foreach ($columns as $column)
                        <td class="{{ $column['align'] }} {{ $column['wide'] ? 'desc' : '' }}">{{ $row[$column['key']] }}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
        @if ($itemTotals)
            @php
                $firstTotal = collect($columns)->search(fn ($c) => array_key_exists($c['key'], $itemTotals['values']));
            @endphp
            <tfoot>
                <tr class="sum">
                    <td colspan="{{ $firstTotal }}" class="right">{{ $itemTotals['label'] }}</td>
                    @foreach (array_slice($columns, $firstTotal) as $column)
                        <td class="right">{{ $itemTotals['values'][$column['key']] ?? '' }}</td>
                    @endforeach
                </tr>
            </tfoot>
        @endif
    </table>
@elseif ($vm->bodyFields())
    <div class="sec">
        <div class="sec-title">Cuerpo del documento</div>
        <div class="sec-body">
            @php $fields = $vm->bodyFields(); $half = (int) ceil(count($fields) / 2); @endphp
            <table>
                <tr>
                    @foreach (array_chunk($fields, max(1, $half)) as $chunk)
                        <td style="width: 50%; padding-right: 8px;">
                            <table class="kv">
                                @foreach ($chunk as $row)
                                    <tr><td class="k" style="width: 170px;">{{ $row['label'] }}:</td><td>{{ $row['value'] }}</td></tr>
                                @endforeach
                            </table>
                        </td>
                    @endforeach
                </tr>
            </table>
        </div>
    </div>
@endif

{{-- Resumen --}}
<table class="bottom" style="page-break-inside: avoid;">
    <tr>
        <td style="width: 55%; padding-right: 10px;">
            <table class="kv">
                <tr><td class="k" style="width: 112px;">{{ $vm->amountInWordsLabel() }}:</td><td class="words">{{ $vm->amountInWords() }}</td></tr>
                @foreach ($vm->conditions() as $row)
                    <tr><td class="k">{{ $row['label'] }}:</td><td>{{ $row['value'] }}</td></tr>
                @endforeach
                <tr><td class="k">Observaciones:</td><td>{{ $vm->observations() }}</td></tr>
            </table>

            @if ($vm->payments())
                <table class="small-table" style="margin-top: 5px;">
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

            @if ($vm->extension())
                <div class="lbl" style="margin-top: 6px;">Extensión</div>
                <table class="kv">
                    @foreach ($vm->extension() as $row)
                        <tr><td class="k" style="width: 150px;">{{ $row['label'] }}:</td><td>{{ $row['value'] }}</td></tr>
                    @endforeach
                </table>
            @endif
        </td>
        <td style="width: 45%;">
            @if ($vm->summaryRows() || $grandTotal)
                <div class="sec totals-box">
                    <div class="sec-title">Resumen</div>
                    <table class="totals">
                        @foreach ($vm->summaryRows() as $row)
                            <tr><td>{{ $row['label'] }}:</td><td class="v">{{ $row['value'] }}</td></tr>
                        @endforeach
                        @if ($grandTotal)
                            <tr class="grand"><td>{{ $grandTotal['label'] }}:</td><td class="v">{{ $grandTotal['value'] }}</td></tr>
                        @endif
                    </table>
                </div>
            @endif
        </td>
    </tr>
</table>

@if ($vm->appendix())
    <div class="sec">
        <div class="sec-title">Apéndice</div>
        <div class="sec-body">
            <table class="kv">
                @foreach ($vm->appendix() as $row)
                    <tr><td class="k" style="width: 150px;">{{ $row['label'] }}:</td><td>{{ $row['value'] }}</td></tr>
                @endforeach
            </table>
        </div>
    </div>
@endif
