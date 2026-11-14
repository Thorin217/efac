@php /** @var \Exactum\Efac\Pdf\DtePdfViewModel $vm */ $logo = $vm->logoPath(); @endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $vm->title() }}</title>
    <style>
        @page { margin: 0 0 44px 0; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 7.8px; color: #24303d; line-height: 1.32; }
        @include('efac::pdfs.designs.partials.base')
        .mono { font-size: 7px; }
        .kv td.k { color: #7a8794; }
        .lbl { color: #0f766e; font-weight: bold; font-size: 6.6px; text-transform: uppercase; letter-spacing: 0.8px; }

        .band { background: #0f766e; color: #fff; padding: 18px 32px 15px; }
        .band .sub { font-size: 7px; color: #c7ece7; letter-spacing: 1px; text-transform: uppercase; }
        .band .type { font-size: 16px; font-weight: bold; }
        .band .ver { font-size: 7.5px; color: #c7ece7; }
        .logo-box { background: #fff; padding: 5px; display: inline-block; }
        .content { padding: 10px 32px 0; }

        .sec { background: #f4f7f8; }
        .sec-title { color: #0f766e; font-size: 6.8px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.9px; padding: 6px 9px 2px; }
        .sec-empty .sec-title { padding-bottom: 6px; }
        .sec-body { padding: 2px 9px 7px; }
        .party-name { font-weight: bold; color: #1b2631; }
        .dash { color: #24303d; }

        .items th { color: #0f766e; font-size: 6.6px; font-weight: bold; padding: 4px 3px; border-bottom: 1.3px solid #0f766e; }
        .items td { padding: 4px 3px; border-bottom: 0.6px solid #e3e9ec; }
        .items tr.sum td { font-weight: bold; border-top: 1.3px solid #0f766e; border-bottom: 0; background: #f4f7f8; }
        .items.dense th { font-size: 5.8px; padding: 3px 2px; }
        .items.dense td { font-size: 6.4px; padding: 3px 2px; }

        .totals-box { padding-bottom: 0; }
        .totals-box .totals td { padding: 2.2px 9px; }
        .grand td { background: #0f766e; color: #fff; font-weight: bold; font-size: 11px; padding: 7px 9px !important; }
        .small-table th { color: #7a8794; font-size: 6.4px; padding: 2px 3px; border-bottom: 0.6px solid #cfd8dd; font-weight: normal; text-transform: uppercase; }
        .small-table td { padding: 2px 3px; border-bottom: 0.6px solid #e3e9ec; }
        .words { font-weight: bold; }
        .test-banner { background: #fff4e5; color: #9a4b00; border-left: 3px solid #f59e0b; text-align: left; padding-left: 8px; }

        .footer { position: fixed; bottom: -28px; left: 32px; right: 32px; font-size: 6.5px; color: #9aa6b1; }
    </style>
</head>
<body>
    <div class="footer">{{ $vm->emitter()['name'] }} · {{ $vm->title() }}</div>

    <div class="band">
        <table>
            <tr>
                <td style="vertical-align: middle;">
                    <div class="sub">Documento tributario electrónico</div>
                    <div class="type">{{ $vm->title() }}</div>
                    <div class="ver">{{ $vm->version() }}</div>
                </td>
                <td style="width: 40%; text-align: right; vertical-align: middle;">
                    @if ($logo)
                        <div class="logo-box"><img src="{{ $logo }}" style="max-width: 150px; max-height: 46px;"></div>
                    @else
                        <div style="font-size: 11px; font-weight: bold;">{{ $vm->emitter()['name'] }}</div>
                    @endif
                </td>
            </tr>
        </table>
    </div>

    <div class="content">
        @if ($vm->isTestEnvironment())
            <div class="test-banner">Ambiente de pruebas — documento sin validez fiscal</div>
        @endif

        @include('efac::pdfs.designs.partials.body', ['qrSize' => 76])
    </div>
</body>
</html>
