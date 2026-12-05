<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Omzet Rapport</title>
    <style>
        @page { margin: 2cm 1.8cm 2.2cm; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 8pt;
            line-height: 1.35;
            color: #1e293b;
            padding: 0.3cm 0.5cm;
        }

        /* ── Header ── */
        .report-header {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: white;
            padding: 18px 22px;
            border-radius: 4px;
            margin-bottom: 14px;
        }
        .report-header h1 {
            font-size: 17pt;
            font-weight: 700;
            letter-spacing: 0.3px;
        }
        .report-header .meta {
            font-size: 7pt;
            color: #94a3b8;
            margin-top: 5px;
        }

        /* ── KPI Cards ── */
        .kpi-grid {
            width: 100%;
            border-collapse: collapse;
            margin: 14px 0;
        }
        .kpi-grid td {
            width: 25%;
            padding: 5px;
            border: none;
            vertical-align: top;
        }
        .kpi-card {
            border: 1px solid #e2e8f0;
            border-radius: 5px;
            padding: 10px 6px 8px;
            text-align: center;
        }
        .kpi-card .kpi-value {
            font-size: 14pt;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.1;
        }
        .kpi-card .kpi-label {
            font-size: 6pt;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            margin-top: 5px;
        }
        .kpi-card.c1 { border-top: 3px solid #21AFE3; }
        .kpi-card.c2 { border-top: 3px solid #06C459; }
        .kpi-card.c3 { border-top: 3px solid #f59e0b; }
        .kpi-card.c4 { border-top: 3px solid #ef4444; }

        /* ── Period bar ── */
        .period-bar {
            background: #f1f5f9;
            border-left: 4px solid #21AFE3;
            padding: 7px 14px;
            margin: 8px 0 14px;
            font-size: 7pt;
            color: #475569;
        }
        .period-bar strong { color: #0f172a; }

        /* ── Section title ── */
        .section-title {
            font-size: 10pt;
            font-weight: 700;
            color: #0f172a;
            margin: 18px 0 8px;
            padding-bottom: 5px;
            border-bottom: 2.5px solid #21AFE3;
        }

        /* ── Bar chart (table-based) ── */
        .bar-row {
            width: 100%;
            margin-bottom: 5px;
        }
        .bar-row table {
            width: 100%;
            border-collapse: collapse;
        }
        .bar-row table td {
            padding: 0;
            border: none;
            vertical-align: middle;
        }
        .bar-row .b-label {
            width: 14%;
            font-size: 6.5pt;
            color: #334155;
            text-align: right;
            padding-right: 7px;
            font-weight: 600;
        }
        .bar-row .b-track {
            width: 62%;
        }
        .bar-row .b-value {
            width: 24%;
            font-size: 7pt;
            font-weight: 700;
            color: #0f172a;
            padding-left: 7px;
        }
        .bar-track {
            background: #f1f5f9;
            height: 16px;
            border-radius: 3px;
            overflow: hidden;
        }
        .bar-fill {
            height: 16px;
            border-radius: 3px;
            min-width: 2px;
            background: #21AFE3;
        }

        /* ── Payment method boxes (table-based) ── */
        .pm-grid {
            width: 100%;
            border-collapse: collapse;
            margin: 12px 0;
        }
        .pm-grid td {
            width: 100%;
            padding: 5px;
            border: none;
            vertical-align: top;
            text-align: center;
        }
        .pm-box {
            text-align: center;
            padding: 14px;
            border-radius: 5px;
            color: white;
        }
        .pm-box .pm-value { font-size: 16pt; font-weight: 800; display: block; }
        .pm-box .pm-label { font-size: 7pt; opacity: 0.9; margin-top: 2px; }
        .pm-box.stripe {
            background: #21AFE3;
            max-width: 400px;
            margin: 0 auto;
        }

        /* ── Data table ── */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
            font-size: 7pt;
        }
        .data-table thead th {
            background: #1e293b;
            color: white;
            padding: 7px 6px;
            font-size: 6pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            text-align: left;
            border-right: 1px solid #334155;
        }
        .data-table thead th:last-child { border-right: none; }
        .data-table tbody td {
            padding: 5px 6px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: middle;
            border-right: 1px solid #f1f5f9;
        }
        .data-table tbody td:last-child { border-right: none; }
        .data-table tbody tr:nth-child(even) td { background: #f8fafc; }
        .data-table .amount {
            text-align: right;
            font-variant-numeric: tabular-nums;
        }

        /* ── Footer ── */
        .footer {
            margin-top: 18px;
            padding-top: 8px;
            border-top: 1px solid #e2e8f0;
            text-align: center;
            font-size: 6pt;
            color: #94a3b8;
        }

        .no-data {
            text-align: center;
            padding: 30px;
            color: #94a3b8;
            font-size: 10pt;
        }
    </style>
</head>
<body>

    @php
        $summary = $report['summary'];
        $breakdown = $report['breakdown'];
        $maxRevenue = 0;
        foreach ($breakdown as $item) {
            if ($item['revenue'] > $maxRevenue) $maxRevenue = $item['revenue'];
        }
        $maxRevenue = $maxRevenue > 0 ? $maxRevenue : 1;

        $groupLabel = $groupBy === 'day' ? 'Dag' : ($groupBy === 'week' ? 'Week' : 'Maand');
    @endphp

    <!-- ════ HEADER ════ -->
    <div class="report-header">
        <h1>Omzet Rapport</h1>
        <div class="meta">
            Gegenereerd op {{ $generatedAt }}
            @if($groupBy !== 'day')
                &nbsp;·&nbsp; Gegroepeerd per {{ $groupLabel }}
            @endif
        </div>
    </div>

    <!-- ════ KPI CARDS ════ -->
    <table class="kpi-grid">
        <tr>
            <td><div class="kpi-card c1">
                <div class="kpi-value">&euro;{{ number_format($summary['total_revenue'], 2, ',', '.') }}</div>
                <div class="kpi-label">Totale omzet</div>
            </div></td>
            <td><div class="kpi-card c2">
                <div class="kpi-value">{{ $summary['total_payments'] }}</div>
                <div class="kpi-label">Aantal betalingen</div>
            </div></td>
            <td><div class="kpi-card c3">
                <div class="kpi-value">&euro;{{ number_format($summary['average_payment'], 2, ',', '.') }}</div>
                <div class="kpi-label">Gemiddelde betaling</div>
            </div></td>
            <td><div class="kpi-card c4">
                <div class="kpi-value">&euro;{{ number_format($summary['outstanding'], 2, ',', '.') }}</div>
                <div class="kpi-label">Openstaand ({{ $summary['outstanding_count'] }})</div>
            </div></td>
        </tr>
    </table>

    <!-- ════ PERIOD BAR ════ -->
    <div class="period-bar">
        <strong>Periode:</strong>
        {{ \Carbon\Carbon::parse($report['period']['start_date'])->locale('nl')->translatedFormat('d M Y') }}
        &nbsp;—&nbsp;
        {{ \Carbon\Carbon::parse($report['period']['end_date'])->locale('nl')->translatedFormat('d M Y') }}
        &nbsp;·&nbsp; Gegroepeerd op: <strong>{{ $groupLabel }}</strong>
    </div>

    @if(count($breakdown) > 0)

        <!-- ════ BAR CHART ════ -->
        <div class="section-title">Omzet overzicht</div>

        @foreach($breakdown as $item)
            @php
                $barWidth = $maxRevenue > 0 ? ($item['revenue'] / $maxRevenue) * 100 : 0;
            @endphp
            <div class="bar-row">
                <table>
                    <tr>
                        <td class="b-label">{{ $item['label'] }}</td>
                        <td class="b-track">
                            <div class="bar-track">
                                <div class="bar-fill" style="width: {{ max($barWidth, 0.5) }}%;"></div>
                            </div>
                        </td>
                        <td class="b-value">&euro;{{ number_format($item['revenue'], 2, ',', '.') }}</td>
                    </tr>
                </table>
            </div>
        @endforeach

        <!-- ════ PAYMENT METHODS ════ -->
        <div class="section-title">Betaalmethoden</div>

        @php
            $pmChart = $report['payment_method_chart'] ?? null;
            $stripeRev = $pmChart['datasets'][0]['data'][0] ?? 0;
        @endphp

        <table class="pm-grid">
            <tr>
                <td><div class="pm-box stripe">
                    <span class="pm-value">&euro;{{ number_format($stripeRev, 2, ',', '.') }}</span>
                    <span class="pm-label">Stripe</span>
                </div></td>
            </tr>
        </table>

        <!-- ════ DETAIL TABLE ════ -->
        <div class="section-title">Omzet per periode</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width:10%;">Periode</th>
                    <th style="width:14%;">Omzet</th>
                    <th style="width:8%;">Aantal</th>
                    <th style="width:16%;">Stripe</th>
                    <th style="width:16%;">B2C</th>
                    <th style="width:16%;">B2B</th>
                </tr>
            </thead>
            <tbody>
                @foreach($breakdown as $item)
                    <tr>
                        <td>{{ $item['label'] }}</td>
                        <td class="amount">&euro;{{ number_format($item['revenue'], 2, ',', '.') }}</td>
                        <td class="amount">{{ $item['payment_count'] }}</td>
                        <td class="amount">&euro;{{ number_format($item['by_method']['STRIPE'] ?? 0, 2, ',', '.') }}</td>
                        <td class="amount">&euro;{{ number_format($item['by_plan_type']['B2C'] ?? 0, 2, ',', '.') }}</td>
                        <td class="amount">&euro;{{ number_format($item['by_plan_type']['B2B'] ?? 0, 2, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <!-- ════ SUMMARY TABLE ════ -->
        <div class="section-title">Overzicht</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Omschrijving</th>
                    <th style="width:20%;">Bedrag</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Totaal gefactureerd (in deze periode)</td>
                    <td class="amount">&euro;{{ number_format($summary['total_invoiced'], 2, ',', '.') }}</td>
                </tr>
                <tr>
                    <td>Totaal ontvangen (betalingen)</td>
                    <td class="amount">&euro;{{ number_format($summary['total_revenue'], 2, ',', '.') }}</td>
                </tr>
                <tr>
                    <td>Openstaand bedrag</td>
                    <td class="amount">&euro;{{ number_format($summary['outstanding'], 2, ',', '.') }}</td>
                </tr>
                @if($summary['top_revenue_month'])
                <tr>
                    <td>Beste maand</td>
                    <td class="amount">{{ $summary['top_revenue_month']['month'] }} (&euro;{{ number_format($summary['top_revenue_month']['amount'], 2, ',', '.') }})</td>
                </tr>
                @endif
            </tbody>
        </table>
    @else
        <div class="no-data">Geen omzetgegevens gevonden in deze periode.</div>
    @endif

    <div class="footer">
        Rijbewijs Guru — Omzet Rapport — {{ $generatedAt }}
    </div>
</body>
</html>
