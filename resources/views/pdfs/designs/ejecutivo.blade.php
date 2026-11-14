@php /** @var \Exactum\Efac\Pdf\DtePdfViewModel $vm */ $logo = $vm->logoPath(); $radius = 4; @endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $vm->title() }}</title>
    <style>
        @page { margin: 30px 32px 44px 32px; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 7.8px; color: #1f2933; line-height: 1.3; }
        @include('efac::pdfs.designs.partials.base')
        .mono { font-size: 7px; }
        .kv td.k { color: #5b6773; }
        .lbl { color: {{ $theme->accent() }}; font-weight: bold; font-size: 6.8px; text-transform: uppercase; letter-spacing: 0.6px; }

        .doc-box { border: 1.2px solid {{ $theme->primary }}; }
        .doc-box .head { background: {{ $theme->primary }}; color: {{ $theme->onPrimary() }}; text-align: center; padding: 4px 6px; font-size: 7px; letter-spacing: 1px; border-top-left-radius: 3px; border-top-right-radius: 3px; }
        .doc-box .type { text-align: center; font-size: 12px; font-weight: bold; color: {{ $theme->accent() }}; padding: 6px 8px 2px; text-transform: uppercase; }
        .doc-box .ver { text-align: center; color: #5b6773; font-size: 7px; padding-bottom: 5px; }

        .sec { border: 0.8px solid {{ $theme->tint(0.72) }}; }
        .sec-title { background: {{ $theme->tint(0.9) }}; border-bottom: 0.8px solid {{ $theme->tint(0.72) }}; color: {{ $theme->accent() }}; font-weight: bold; font-size: 7px; padding: 3px 6px; letter-spacing: 0.7px; text-transform: uppercase; }
        .sec-empty .sec-title { border-bottom: 0; }
        .sec-body { padding: 5px 6px; }
        .party-name { font-weight: bold; }
        .dash { color: #1f2933; }

        .items th { background: {{ $theme->primary }}; color: {{ $theme->onPrimary() }}; font-size: 6.6px; font-weight: bold; padding: 3.5px 3px; }
        .items td { padding: 3px; border-bottom: 0.6px solid {{ $theme->tint(0.85) }}; }
        .items tr.alt td { background: {{ $theme->tint(0.96) }}; }
        .items tr.sum td { background: {{ $theme->tint(0.9) }}; font-weight: bold; border-top: 0.8px solid {{ $theme->primary }}; border-bottom: 0; }
        .items.dense th { font-size: 5.8px; padding: 3px 2px; }
        .items.dense td { font-size: 6.4px; padding: 2.5px 2px; }

        .totals-box .totals td { padding: 2.2px 6px; border-bottom: 0.6px solid {{ $theme->tint(0.9) }}; }
        .grand td { background: {{ $theme->primary }}; color: {{ $theme->onPrimary() }}; font-weight: bold; font-size: 9.5px; padding: 5px 6px !important; border-bottom: 0 !important; }
        .small-table th { font-size: 6.5px; color: #5b6773; padding: 2px 3px; border-bottom: 0.6px solid {{ $theme->tint(0.72) }}; }
        .small-table td { padding: 2px 3px; border-bottom: 0.6px solid {{ $theme->tint(0.9) }}; }
        .words { font-style: italic; color: {{ $theme->accent() }}; }
        .test-banner { background: #fdecea; color: #a12a1f; border: 0.8px solid #e8a39b; }

        .footer { position: fixed; bottom: -28px; left: 0; right: 0; font-size: 6.5px; color: #8a96a3; border-top: 0.6px solid {{ $theme->tint(0.72) }}; padding-top: 4px; }
    </style>
</head>
<body>
    <div class="footer">Documento Tributario Electrónico · {{ $vm->title() }} · <span class="mono">{{ $vm->generationCode() }}</span></div>

    @if ($vm->isTestEnvironment())
        <div class="test-banner">AMBIENTE DE PRUEBAS — DOCUMENTO SIN VALIDEZ FISCAL</div>
    @endif

    <table>
        <tr>
            <td style="width: 58%; vertical-align: middle; padding-right: 12px;">
                @if ($logo)
                    <img src="{{ $logo }}" style="max-width: 190px; max-height: 62px;">
                @else
                    <div style="font-size: 13px; font-weight: bold; color: #1f3a5f;">{{ $vm->emitter()['name'] }}</div>
                @endif
            </td>
            <td style="width: 42%;">
                <div class="doc-box">
                    <div class="head">DOCUMENTO TRIBUTARIO ELECTRÓNICO</div>
                    <div class="type">{{ $vm->title() }}</div>
                    <div class="ver">{{ $vm->version() }}</div>
                </div>
            </td>
        </tr>
    </table>

    @include('efac::pdfs.designs.partials.body', ['qrSize' => 78])
</body>
</html>
