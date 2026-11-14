@php /** @var \Exactum\Efac\Pdf\DtePdfViewModel $vm */ $logo = $vm->logoPath(); @endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $vm->title() }}</title>
    <style>
        @page { margin: 24px 26px 36px 26px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 6.6px; color: #000; line-height: 1.22; }
        @include('efac::pdfs.designs.partials.base')
        .mono { font-size: 6.2px; }
        .kv td { padding: 0.4px 0; }
        .lbl { font-weight: bold; text-transform: uppercase; font-size: 6.2px; }

        .sec { margin-top: 4px; border-top: 1px solid #000; }
        .sec-title { font-weight: bold; font-size: 6.2px; text-transform: uppercase; letter-spacing: 0.4px; padding: 2px 0 1px; }
        .sec-body { padding: 0 0 2px; }
        .party-name { font-weight: bold; }

        .items { margin-top: 5px; }
        .items th { font-size: 5.8px; padding: 2px; border-top: 1px solid #000; border-bottom: 1px solid #000; }
        .items td { padding: 1.4px 2px; border-bottom: 0.3px dotted #777; }
        .items tr.sum td { font-weight: bold; border-top: 1px solid #000; border-bottom: 1px solid #000; }
        .items.dense th { font-size: 5.2px; padding: 2px 1px; }
        .items.dense td { font-size: 5.8px; padding: 1.4px 1px; }

        .totals-box { border-top: 1px solid #000; }
        .totals-box .totals td { padding: 0.8px 0; }
        .grand td { border-top: 1.2px solid #000; border-bottom: 1.2px solid #000; font-weight: bold; font-size: 8.5px; padding: 2.5px 0 !important; }
        .small-table th { font-size: 5.8px; padding: 1px 2px; border-bottom: 0.5px solid #000; }
        .small-table td { padding: 1px 2px; }
        .test-banner { border: 1px solid #000; }
        .bottom { margin-top: 5px; }

        .footer { position: fixed; bottom: -22px; left: 0; right: 0; font-size: 5.8px; }
    </style>
</head>
<body>
    <div class="footer mono">{{ $vm->generationCode() }}</div>

    <table>
        <tr>
            <td style="width: 30%; vertical-align: middle;">
                @if ($logo)
                    <img src="{{ $logo }}" style="max-width: 120px; max-height: 38px;">
                @endif
            </td>
            <td style="text-align: center; vertical-align: middle;">
                <div style="font-size: 6.4px; font-weight: bold;">DOCUMENTO TRIBUTARIO ELECTRÓNICO</div>
                <div style="font-size: 10px; font-weight: bold; text-transform: uppercase;">{{ $vm->title() }}</div>
            </td>
            <td style="width: 30%; text-align: right; vertical-align: top;">{{ $vm->version() }}</td>
        </tr>
    </table>

    @if ($vm->isTestEnvironment())
        <div class="test-banner" style="margin-top: 4px;">AMBIENTE DE PRUEBAS · SIN VALIDEZ FISCAL</div>
    @endif

    @include('efac::pdfs.designs.partials.body', ['qrSize' => 62])
</body>
</html>
