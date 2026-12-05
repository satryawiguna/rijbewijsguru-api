<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Nieuwe Gebruikers Rapport</title>
    <style>
        @page { margin: 2cm 1.8cm 2.2cm; }
        html, body { height: 100%; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 8pt;
            line-height: 1.4;
            color: #2d3748;
            padding: 0.3cm 0.5cm;
        }

        .header {
            text-align: center;
            margin-bottom: 20px;
            padding: 14px;
            border-bottom: 3px solid #21AFE3;
            background: linear-gradient(to bottom, #f0f9ff, #ffffff);
            border-radius: 4px 4px 0 0;
        }

        .header h1 {
            color: #1a7a9e;
            font-size: 20pt;
            margin-bottom: 4px;
            font-weight: 700;
        }

        .header .subtitle {
            font-size: 9pt;
            color: #718096;
            letter-spacing: 0.5px;
        }

        .header .generated-date {
            font-size: 7.5pt;
            color: #a0aec0;
            margin-top: 4px;
        }

        .summary-bar {
            background: #21AFE3;
            color: white;
            padding: 10px 18px;
            margin: 14px 0;
            font-size: 9pt;
            border-bottom: 3px solid #1a8bb0;
        }
        .summary-bar strong { font-size: 13pt; margin-right: 4px; }
        .summary-bar .filter-tag {
            display: inline-block;
            margin-left: 12px;
            padding: 1px 8px;
            background: rgba(255,255,255,0.2);
            border-radius: 3px;
            font-size: 7.5pt;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
            border: 1px solid #e2e8f0;
        }

        thead { display: table-header-group; }

        th {
            background: #1a7a9e;
            color: white;
            padding: 8px 7px;
            text-align: left;
            font-size: 6.5pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            border-right: 1px solid #1a8bb0;
        }
        th:last-child { border-right: none; }

        td {
            padding: 6px 7px;
            border-bottom: 1px solid #e2e8f0;
            border-right: 1px solid #f0f2f5;
            font-size: 7.5pt;
            vertical-align: middle;
            color: #2d3748;
        }
        td:last-child { border-right: none; }

        tr { page-break-inside: avoid; }
        tr:nth-child(even) td { background: #f7fafc; }
        tr:last-child td { border-bottom: none; }

        .total-cell {
            font-weight: 700;
        }

        .footer {
            padding: 8px 0 0;
            border-top: 1px solid #e2e8f0;
            text-align: center;
            font-size: 6.5pt;
            color: #a0aec0;
        }

        .no-data {
            text-align: center;
            padding: 40px;
            color: #a0aec0;
            font-size: 10pt;
        }
    </style>
</head>
<body>

    @php
        $summary = $report['summary'];
        $breakdown = $report['breakdown'];

        $allRoles = [];
        foreach ($breakdown as $b) {
            foreach ($b['role_counts'] as $role => $c) {
                $allRoles[$role] = true;
            }
        }
        $allRoles = array_keys($allRoles);
        sort($allRoles);

        $groupLabel = $groupBy === 'day' ? 'dag' : ($groupBy === 'week' ? 'week' : 'maand');
        $startFormatted = \Carbon\Carbon::parse($report['period']['start_date'])->locale('nl')->translatedFormat('d M Y');
        $endFormatted = \Carbon\Carbon::parse($report['period']['end_date'])->locale('nl')->translatedFormat('d M Y');
    @endphp

    <!-- ════════════════ HEADER ════════════════ -->
    <div class="header">
        <h1>Nieuwe Gebruikers Rapport</h1>
        <div class="subtitle">Rijbewijs Guru</div>
        <div class="generated-date">Gegenereerd op: {{ $generatedAt }}</div>
    </div>

    <!-- ════════════════ SUMMARY BAR ════════════════ -->
    <div class="summary-bar">
        <strong>{{ $summary['total_new_users'] }}</strong> nieuwe gebruikers
        <span class="filter-tag">{{ $startFormatted }} — {{ $endFormatted }}</span>
        @if($groupBy !== 'day')
            <span class="filter-tag">Gegroepeerd per {{ $groupLabel }}</span>
        @endif
        <span class="filter-tag">Piek: {{ $summary['peak_count'] }} op {{ \Carbon\Carbon::parse($summary['peak_day'])->locale('nl')->translatedFormat('d M Y') }}</span>
    </div>

    @if(count($breakdown) > 0)

        <!-- ════════════════ DATA TABLE ════════════════ -->
        <table>
            <thead>
                <tr>
                    <th style="width:14%;">{{ ucfirst($groupLabel) }}</th>
                    <th style="width:8%;text-align:center;">Totaal</th>
                    @foreach($allRoles as $role)
                        <th style="text-align:center;">{{ ucfirst(str_replace('_', ' ', $role)) }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($breakdown as $item)
                    <tr>
                        <td>{{ $item['label'] }}</td>
                        <td class="total-cell" style="text-align:center;">{{ $item['count'] }}</td>
                        @foreach($allRoles as $role)
                            <td style="text-align:center;">{{ $item['role_counts'][$role] ?? 0 }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>

    @else
        <div class="no-data">Geen registraties gevonden in deze periode.</div>
    @endif

    <div class="footer">
        Rijbewijs Guru — Nieuwe Gebruikers Rapport — {{ $generatedAt }}
    </div>

</body>
</html>
