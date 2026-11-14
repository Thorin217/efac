{{-- Estilos base comunes a todos los disenos (dompdf: CSS 2.1, tablas). --}}
* { box-sizing: border-box; }
table { border-collapse: collapse; width: 100%; }
td, th { vertical-align: top; padding: 0; }
.right { text-align: right; } .center { text-align: center; } .left { text-align: left; }
.mono { font-family: 'DejaVu Sans Mono', monospace; letter-spacing: -0.1px; }
.kv td { padding: 0.8px 0; }
.kv td.k { white-space: nowrap; padding-right: 5px; width: 92px; }
.items { margin-top: 7px; }
.items thead { display: table-header-group; }
.items tfoot { display: table-row-group; }
.items td.desc { word-wrap: break-word; }
.totals td.v { text-align: right; white-space: nowrap; }
.small-table th { text-align: left; font-weight: bold; }
.sec { margin-top: 7px; }
.parties { margin-top: 0; }
.parties .sec { margin-top: 7px; }
.bottom { margin-top: 8px; }
.test-banner { text-align: center; font-weight: bold; padding: 3px; margin-bottom: 6px; letter-spacing: 0.4px; }
