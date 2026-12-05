<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Studentenlijst</title>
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
        .status-badge.inactive {
            background: #fed7d7;
            color: #9b2c2c;
            border: 1px solid #feb2b2;
        }

        .text-muted {
            color: #a0aec0;
            font-style: italic;
        }

        .subscription-name {
            font-weight: 600;
            color: #2d3748;
        }
        .subscription-status {
            font-size: 6.5pt;
            color: #718096;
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
        <h1>Studentenlijst</h1>
        <div class="subtitle">Rijbewijs Guru</div>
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
                    <th style="width:7%;text-align:center;">Status</th>
                    <th style="width:18%;">Abonnement</th>
                    <th style="width:16%;">Partner</th>
                    <th style="width:9%;text-align:center;">Examens</th>
                    <th style="width:7%;text-align:center;">Geslaagd</th>
                    <th style="width:8%;text-align:center;">Slagings%</th>
                </tr>
            </thead>
            <tbody>
                @foreach($students as $index => $student)
                    @php
                        $subscription = $student['student_info']['subscription'] ?? null;
                        $partnerStudent = $student['student_info']['partner_student'] ?? null;
                        $examStats = $student['student_info']['exam_stats'] ?? [];
                        $name = trim(($student['profile']['first_name'] ?? '') . ' ' . ($student['profile']['last_name'] ?? ''));
                        $name = $name ?: $student['email'];
                    @endphp
                    <tr>
                        <td style="text-align:center;color:#a0aec0;font-size:7pt;">{{ $index + 1 }}</td>
                        <td><strong>{{ $name }}</strong></td>
                        <td style="color:#4a5568;">{{ $student['email'] }}</td>
                        <td style="text-align:center;">
                            <span class="status-badge {{ $student['is_enable'] ? 'active' : 'inactive' }}">
                                {{ $student['is_enable'] ? 'Actief' : 'Uit' }}
                            </span>
                        </td>
                        <td>
                            @if($subscription)
                                @php
                                    $statusMap = ['ACTIVE' => 'Actief', 'CANCELED' => 'Geannuleerd', 'PENDING' => 'In behandeling', 'EXPIRED' => 'Verlopen'];
                                    $subStatus = $statusMap[$subscription['status']] ?? $subscription['status'] ?? '-';
                                @endphp
                                <span class="subscription-name">{{ $subscription['plan']['name'] ?? '-' }}</span><br>
                                <span class="subscription-status">{{ $subStatus }}</span>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td>
                            @if($partnerStudent && $partnerStudent['partner'])
                                {{ $partnerStudent['partner']['profile']['partner_name'] ?? $partnerStudent['partner']['email'] }}
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td style="text-align:center;">{{ $examStats['total_exams_taken'] ?? 0 }}</td>
                        <td style="text-align:center;">{{ $examStats['passed_count'] ?? 0 }}</td>
                        <td style="text-align:center;">{{ $examStats['success_rate_percent'] ?? 0 }}%</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <div class="no-data">Geen studenten gevonden.</div>
    @endif

    <div class="footer">
        Rijbewijs Guru — Studentenlijst — {{ now()->format('d-m-Y H:i') }} — Pagina 1
    </div>
</body>
</html>
