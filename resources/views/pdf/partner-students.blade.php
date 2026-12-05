<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Studenten van {{ $partnerName }}</title>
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
            margin-bottom: 2px;
            font-weight: 700;
        }

        .header .partner-name {
            font-size: 10pt;
            color: #4a5568;
            margin-bottom: 2px;
            font-weight: 600;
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

        .status-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 6.5pt;
            font-weight: 700;
            letter-spacing: 0.3px;
        }
        .status-badge.active {
            background: #c6f6d5;
            color: #22543d;
            border: 1px solid #9ae6b4;
        }
        .status-badge.pending {
            background: #fefcbf;
            color: #744210;
            border: 1px solid #f6e05e;
        }
        .status-badge.suspended {
            background: #fed7d7;
            color: #9b2c2c;
            border: 1px solid #feb2b2;
        }

        .text-muted {
            color: #a0aec0;
            font-style: italic;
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
    <div class="header">
        <h1>Studentenoverzicht</h1>
        <div class="partner-name">{{ $partnerName }}</div>
        <div class="generated-date">Gegenereerd op: {{ now()->format('d-m-Y H:i') }}</div>
    </div>

    <div class="summary-bar">
        <strong>{{ count($students) }}</strong> studenten
        @if(!empty($filters))
            @foreach($filters as $key => $value)
                <span class="filter-tag">{{ $key }}: {{ $value }}</span>
            @endforeach
        @endif
    </div>

    @if(count($students) > 0)
        <table>
            <thead>
                <tr>
                    <th style="width:3%;text-align:center;">#</th>
                    <th style="width:16%;">Naam</th>
                    <th style="width:16%;">E-mail</th>
                    <th style="width:9%;text-align:center;">Status</th>
                    <th style="width:10%;text-align:center;">Sinds</th>
                    <th style="width:9%;text-align:center;">Examens</th>
                    <th style="width:9%;text-align:center;">Geslaagd</th>
                    <th style="width:9%;text-align:center;">Slagings%</th>
                    <th style="width:19%;">Laatste examen</th>
                </tr>
            </thead>
            <tbody>
                @foreach($students as $index => $item)
                    @php
                        $student = $item['student'] ?? $item;
                        $profile = $student['profile'] ?? [];
                        $stats = $item['statistics'] ?? [];
                        $name = trim(($profile['first_name'] ?? '') . ' ' . ($profile['last_name'] ?? ''));
                        $name = $name ?: ($student['email'] ?? '-');
                        $status = $item['status'] ?? ($item['status'] ?? 'ACTIVE');
                        $statusLower = is_string($status) ? strtolower($status) : 'active';
                    @endphp
                    <tr>
                        <td style="text-align:center;color:#a0aec0;font-size:7pt;">{{ $index + 1 }}</td>
                        <td><strong>{{ $name }}</strong></td>
                        <td style="color:#4a5568;">{{ $student['email'] ?? '-' }}</td>
                        <td style="text-align:center;">
                            <span class="status-badge {{ $statusLower }}">
                                {{ $status }}
                            </span>
                        </td>
                        <td style="text-align:center;color:#4a5568;">{{ isset($item['created_at']) ? \Carbon\Carbon::parse($item['created_at'])->format('d-m-Y') : '-' }}</td>
                        <td style="text-align:center;">{{ $stats['total_exams_taken'] ?? 0 }}</td>
                        <td style="text-align:center;">{{ $stats['passed_count'] ?? 0 }}</td>
                        <td style="text-align:center;">{{ $stats['success_rate_percent'] ?? 0 }}%</td>
                        <td style="color:#4a5568;font-size:7pt;">{{ $stats['last_exam_taken_date'] ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <div class="no-data">Geen studenten gevonden.</div>
    @endif

    <div class="footer">
        Rijbewijs Guru — Studenten van {{ $partnerName }} — {{ now()->format('d-m-Y H:i') }} — Pagina 1
    </div>
</body>
</html>
