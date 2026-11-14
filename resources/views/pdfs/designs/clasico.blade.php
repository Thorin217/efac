{{--
    Diseno clasico: mismo aspecto que las plantillas originales
    (pdfs.standar_template y compania: titulo centrado, encabezados de
    seccion azul grisaceo), ahora con el contenido del manual de Hacienda.
--}}
@php /** @var \Exactum\Efac\Pdf\DtePdfViewModel $vm */ $logo = $vm->logoPath(); $radius = 4; @endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $vm->title() }}</title>
    <style>
        @page { margin: 28px 30px 44px 30px; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 7.8px; color: #000; line-height: 1.3; }
        @include('efac::pdfs.designs.partials.base')
        .mono { font-family: Helvetica, Arial, sans-serif; letter-spacing: 0; }
        .lbl { font-weight: bold; }

        .sec-title { background: {{ $theme->tint(0.4) }}; color: {{ $theme->onTint(0.4) }}; text-align: center; padding: 2.5px 4px; font-size: 7.6px; }
        .sec-empty .sec-title { text-align: left; }
        .sec-body { padding: 4px 2px; }
        .party-name { font-weight: bold; }

        .items th { background: {{ $theme->primary }}; color: {{ $theme->onPrimary() }}; font-weight: normal; font-size: 6.8px; padding: 3px; }
        .items td { padding: 2px 3px; }
        .items tr.sum td { border-top: 0.8px solid {{ $theme->primary }}; font-weight: bold; background: {{ $theme->tint(0.85) }}; }
        .items.dense th { font-size: 5.8px; padding: 2px; }
        .items.dense td { font-size: 6.4px; padding: 2px; }

        .totals-box .totals td { padding: 1.8px 3px; border-bottom: 0.5px solid #d9d9d9; }
        .grand td { font-weight: bold; background: {{ $theme->tint(0.4) }}; color: {{ $theme->onTint(0.4) }}; padding: 3px !important; border-bottom: 0 !important; }
        .small-table th { background: {{ $theme->tint(0.75) }}; padding: 2px 3px; font-weight: normal; }
        .small-table td { padding: 2px 3px; }
        .test-banner { border: 0.8px solid #c00; color: #c00; }
    </style>
</head>
<body>
    @if ($vm->isTestEnvironment())
        <div class="test-banner">AMBIENTE DE PRUEBAS — DOCUMENTO SIN VALIDEZ FISCAL</div>
    @endif

    <table>
        <tr>
            <td style="width: 28%; vertical-align: middle;">
                @if ($logo)
                    <img src="{{ $logo }}" style="max-width: 150px; max-height: 60px;">
                @endif
            </td>
            <td style="text-align: center; vertical-align: middle;">
                <div style="font-size: 12px;">DOCUMENTO TRIBUTARIO ELECTRÓNICO</div>
                <div style="font-size: 11px;">{{ mb_strtoupper($vm->title()) }}</div>
            </td>
            <td style="width: 28%; text-align: right;">{{ $vm->version() }}</td>
        </tr>
    </table>
    <div style="border-bottom: 0.8px solid #000; margin: 6px 0 2px;"></div>

    @include('efac::pdfs.designs.partials.body', ['qrSize' => 80])
</body>
</html>
