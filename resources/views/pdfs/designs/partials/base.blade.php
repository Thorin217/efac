{{-- Estilos base comunes a todos los disenos (dompdf: CSS 2.1, tablas). --}}
* { box-sizing: border-box; }
table { border-collapse: collapse; width: 100%; }
td, th { vertical-align: top; padding: 0; }
.right { text-align: right; } .center { text-align: center; } .left { text-align: left; }
.mono { font-family: 'DejaVu Sans Mono', monospace; letter-spacing: -0.1px; }
.kv td { padding: 0.8px 0; }
.kv td.k { white-space: nowrap; padding-right: 5px; width: 92px; }
.items { margin-top: 7px; border-collapse: separate; border-spacing: 0; }
.items thead { display: table-header-group; }
.items tfoot { display: table-row-group; }
.items td.desc { word-wrap: break-word; }
.totals td.v { text-align: right; white-space: nowrap; }
.small-table th { text-align: left; font-weight: bold; }
.sec { margin-top: 7px; }
.parties .sec { margin-top: 7px; }
.bottom { margin-top: 8px; }
.test-banner { text-align: center; font-weight: bold; padding: 3px; margin-bottom: 6px; letter-spacing: 0.4px; }

{{-- Esquinas redondeadas: el radio sale de $radius (cada diseno lo define) --}}
.sec, .test-banner, .doc-box, .logo-box { border-radius: {{ $radius }}px; }
.sec-title { border-top-left-radius: {{ $radius }}px; border-top-right-radius: {{ $radius }}px; }
.sec-empty .sec-title { border-radius: {{ $radius }}px; }
.items thead th:first-child { border-top-left-radius: {{ $radius }}px; }
.items thead th:last-child { border-top-right-radius: {{ $radius }}px; }
.items tr.sum td:first-child { border-bottom-left-radius: {{ $radius }}px; }
.items tr.sum td:last-child { border-bottom-right-radius: {{ $radius }}px; }
.grand td:first-child { border-top-left-radius: {{ $radius }}px; border-bottom-left-radius: {{ $radius }}px; }
.grand td:last-child { border-top-right-radius: {{ $radius }}px; border-bottom-right-radius: {{ $radius }}px; }
.totals { border-collapse: separate; border-spacing: 0; }
