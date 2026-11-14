@php /** @var \Exactum\Efac\Pdf\DtePdfViewModel $vm */ $logo = $vm->logoPath(); $radius = 6; @endphp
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
        .lbl { color: {{ $theme->accent() }}; font-weight: bold; font-size: 6.6px; text-transform: uppercase; letter-spacing: 0.8px; }

        .band { background: {{ $theme->primary }}; color: {{ $theme->onPrimary() }}; padding: 18px 32px 15px; border-bottom-left-radius: 14px; border-bottom-right-radius: 14px; margin: 0 10px; }
        .band .sub, .band .ver { font-size: 7px; letter-spacing: 1px; text-transform: uppercase; opacity: 0.8; }
        .band .ver { text-transform: none; letter-spacing: 0; font-size: 7.5px; }
        .band .type { font-size: 16px; font-weight: bold; }
        .logo-box { background: #fff; padding: 5px; display: inline-block; }
        .content { padding: 10px 32px 0; }

        .sec { background: {{ $theme->tint(0.94) }}; }
        .sec-title { color: {{ $theme->accent() }}; font-size: 6.8px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.9px; padding: 6px 9px 2px; }
        .sec-empty .sec-title { padding-bottom: 6px; }
        .sec-body { padding: 2px 9px 7px; }
        .party-name { font-weight: bold; color: #1b2631; }
        .dash { color: #24303d; }

        .items th { color: {{ $theme->accent() }}; background: {{ $theme->tint(0.88) }}; font-size: 6.6px; font-weight: bold; padding: 5px 3px; }
        .items td { padding: 4px 3px; border-bottom: 0.6px solid {{ $theme->tint(0.88) }}; }
        .items tr.sum td { font-weight: bold; border-bottom: 0; background: {{ $theme->tint(0.94) }}; }
        .items.dense th { font-size: 5.8px; padding: 4px 2px; }
        .items.dense td { font-size: 6.4px; padding: 3px 2px; }

        .totals-box .totals td { padding: 2.2px 9px; }
        .grand td { background: {{ $theme->primary }}; color: {{ $theme->onPrimary() }}; font-weight: bold; font-size: 11px; padding: 7px 9px !important; }
        .small-table th { color: #7a8794; font-size: 6.4px; padding: 2px 3px; border-bottom: 0.6px solid {{ $theme->tint(0.75) }}; font-weight: normal; text-transform: uppercase; }
        .small-table td { padding: 2px 3px; border-bottom: 0.6px solid {{ $theme->tint(0.88) }}; }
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
