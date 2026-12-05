<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Voortgangsrapport - {{ $name }}</title>
    <style>
        @page { margin: 2cm 1.8cm 2.2cm; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11pt;
            line-height: 1.4;
            color: #333;
            padding: 0.3cm 0.5cm;
        }

        .header {
            text-align: center;
            margin-bottom: 25px;
            padding: 14px;
            border-bottom: 3px solid #21AFE3;
            background: linear-gradient(to bottom, #f0f9ff, #ffffff);
            border-radius: 4px 4px 0 0;
        }

        .header h1 {
            color: #1a7a9e;
            font-size: 18pt;
            margin-bottom: 5px;
            font-weight: 700;
        }

        .header .generated-date {
            font-size: 8pt;
            color: #999;
            margin-top: 3px;
        }

        .student-header {
            margin: 20px 0;
            overflow: hidden;
        }

        .student-info {
            float: left;
            width: 65%;
        }

        .student-name {
            font-size: 18pt;
            color: #21AFE3;
            font-weight: bold;
            margin-bottom: 3px;
        }

        .student-email {
            font-size: 10pt;
            color: #6b7280;
        }

        .success-circle {
            float: right;
            width: 90px;
            height: 90px;
            border-radius: 50%;
            background: #21AFE3;
            color: white;
            text-align: center;
            padding-top: 20px;
        }

        .success-circle .percentage {
            font-size: 26pt;
            font-weight: bold;
            display: block;
            line-height: 1;
        }

        .success-circle .label {
            font-size: 7pt;
            text-transform: uppercase;
            margin-top: 3px;
        }

        .stats-row {
            margin: 20px 0;
            overflow: hidden;
        }

        .stat-box {
            background-color: #f8fafc;
            padding: 15px;
            text-align: center;
            border-radius: 6px;
            width: 48%;
            float: left;
            margin-right: 4%;
        }

        .stat-box:last-child {
            margin-right: 0;
        }

        .stat-value {
            font-size: 22pt;
            font-weight: bold;
            display: block;
            margin-bottom: 3px;
        }

        .stat-value.green { color: #06C459; }
        .stat-value.blue { color: #21AFE3; }

        .stat-label {
            font-size: 8pt;
            color: #666;
        }

        .section-title {
            font-size: 14pt;
            color: #21AFE3;
            font-weight: bold;
            margin: 20px 0 12px;
            padding-bottom: 5px;
            border-bottom: 2px solid #e5e7eb;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }

        th {
            background: #21AFE3;
            color: white;
            padding: 8px 8px;
            text-align: left;
            font-size: 9pt;
        }

        td {
            padding: 8px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 9pt;
            vertical-align: middle;
        }

        tr:nth-child(even) td { background: #f8fafc; }

        .progress-bar-container {
            background-color: #e5e7eb;
            height: 10px;
            border-radius: 5px;
            overflow: hidden;
            min-width: 80px;
        }

        .progress-bar {
            height: 100%;
            border-radius: 5px;
        }

        .progress-bar.green { background-color: #06C459; }
        .progress-bar.orange { background-color: #f59e0b; }
        .progress-bar.red { background-color: #ef4444; }

        .percentage-value {
            font-weight: bold;
            text-align: right;
        }
        .percentage-value.green { color: #06C459; }
        .percentage-value.orange { color: #f59e0b; }
        .percentage-value.red { color: #ef4444; }

        .weakest-list {
            list-style: none;
            padding: 0;
            margin: 10px 0;
        }

        .weakest-list li {
            padding: 8px 12px;
            margin-bottom: 5px;
            background: #fef2f2;
            border-left: 4px solid #ef4444;
            border-radius: 4px;
            font-size: 10pt;
            color: #991b1b;
        }

        .recommendation-box {
            padding: 15px;
            margin: 15px 0;
            border-radius: 6px;
            font-size: 10pt;
            line-height: 1.6;
            background-color: #e8f5e9;
            border-left: 4px solid #06C459;
            color: #1b5e20;
        }

        .recommendation-box strong {
            display: block;
            margin-bottom: 5px;
            font-size: 11pt;
        }

        .footer {
            margin-top: 25px;
            padding-top: 10px;
            border-top: 1px solid #e5e7eb;
            text-align: center;
            font-size: 8pt;
            color: #999;
        }

        .clearfix::after {
            content: "";
            display: table;
            clear: both;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Voortgangsrapport</h1>
        <div class="generated-date">Rijbewijs Guru — Gegenereerd op: {{ now()->format('d-m-Y H:i') }}</div>
    </div>

    <div class="student-header clearfix">
        <div class="student-info">
            <div class="student-name">{{ $name }}</div>
            <div class="student-email">{{ $email }}</div>
        </div>
        <div class="success-circle">
            <span class="percentage">{{ $successProbability }}%</span>
            <span class="label">Slagingskans</span>
        </div>
    </div>

    <div class="stats-row clearfix">
        <div class="stat-box">
            <span class="stat-value blue">{{ $totalExams }}</span>
            <span class="stat-label">Totaal examens</span>
        </div>
        <div class="stat-box">
            <span class="stat-value green">{{ $passedExams }}</span>
            <span class="stat-label">Geslaagd</span>
        </div>
    </div>

    <div class="section-title">Prestatie per categorie</div>

    @if(count($categories) > 0)
        <table>
            <thead>
                <tr>
                    <th style="width:30%;">Categorie</th>
                    <th style="width:40%;">Voortgang</th>
                    <th style="width:12%;">Score</th>
                    <th style="width:18%;">Vragen</th>
                </tr>
            </thead>
            <tbody>
                @foreach($categories as $category)
                    @php
                        $rate = $category['correct_rate'];
                        $barColor = $rate >= 70 ? 'green' : ($rate >= 50 ? 'orange' : 'red');
                        $textColor = $barColor;
                    @endphp
                    <tr>
                        <td>
                            <strong>{{ $category['emoji'] }} {{ $category['name'] }}</strong>
                        </td>
                        <td>
                            <div class="progress-bar-container">
                                <div class="progress-bar {{ $barColor }}" style="width: {{ $rate }}%;"></div>
                            </div>
                        </td>
                        <td class="percentage-value {{ $textColor }}">{{ $rate }}%</td>
                        <td>{{ $category['correct_answers'] }} / {{ $category['total_questions'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p style="color: #999;">Nog geen categoriedata beschikbaar.</p>
    @endif

    @if(count($weakestCategories) > 0)
        <div class="section-title">Zwakste categorieën</div>
        <ul class="weakest-list">
            @foreach($weakestCategories as $weakCat)
                <li>{{ $weakCat }}</li>
            @endforeach
        </ul>
    @endif

    <div class="section-title">Aanbeveling</div>
    <div class="recommendation-box">
        <strong>💡 Aanbeveling voor {{ $name }}</strong>
        {{ $recommendation }}
    </div>

    <div class="footer">
        Rijbewijs Guru — Voortgangsrapport — {{ $name }} — {{ now()->format('d-m-Y H:i') }}
    </div>
</body>
</html>
