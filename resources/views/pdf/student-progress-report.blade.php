<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Student Voortgangsrapport - {{ $partnerName }}</title>
    <style>
        @page {
            margin: 2cm 1.8cm 2.2cm;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11pt;
            line-height: 1.4;
            color: #333;
            padding: 0.3cm 0.5cm;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
            padding: 14px;
            border-bottom: 3px solid #21AFE3;
        }
        
        .header h1 {
            color: #1a7a9e;
            font-size: 24pt;
            margin-bottom: 8px;
            font-weight: bold;
        }
        
        .header .partner-name {
            font-size: 14pt;
            color: #666;
            margin-bottom: 5px;
        }
        
        .header .report-info {
            font-size: 10pt;
            color: #999;
        }
        
        .summary-box {
            background: #21AFE3;
            color: white;
            padding: 20px;
            text-align: center;
            margin: 20px 0;
            border-radius: 8px;
        }
        
        .summary-box .label {
            font-size: 9pt;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 5px;
        }
        
        .summary-box .value {
            font-size: 36pt;
            font-weight: bold;
        }
        
        .student-card {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
            page-break-inside: avoid;
        }
        
        .student-header {
            border-bottom: 2px solid #f3f4f6;
            padding-bottom: 15px;
            margin-bottom: 15px;
            overflow: hidden;
        }
        
        .student-info {
            float: left;
            width: 65%;
        }
        
        .student-name {
            font-size: 16pt;
            color: #21AFE3;
            font-weight: bold;
            margin-bottom: 3px;
        }
        
        .student-email {
            font-size: 9pt;
            color: #6b7280;
        }
        
        .success-circle {
            float: right;
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: #21AFE3;
            color: white;
            text-align: center;
            padding-top: 18px;
        }
        
        .success-circle .percentage {
            font-size: 22pt;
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
            margin: 15px 0;
            overflow: hidden;
        }
        
        .stat-box {
            background-color: #f8fafc;
            padding: 12px;
            text-align: center;
            border-radius: 6px;
            width: 31%;
            float: left;
            margin-right: 3.5%;
        }
        
        .stat-box:last-child {
            margin-right: 0;
        }
        
        .stat-value {
            font-size: 20pt;
            font-weight: bold;
            display: block;
            margin-bottom: 3px;
        }
        
        .stat-value.green { color: #06C459; }
        .stat-value.blue { color: #21AFE3; }
        .stat-value.orange { color: #f59e0b; }
        
        .stat-label {
            font-size: 8pt;
            color: #666;
        }
        
        .section-title {
            font-size: 13pt;
            color: #21AFE3;
            font-weight: bold;
            margin: 15px 0 10px;
        }
        
        .category-item {
            margin-bottom: 10px;
        }
        
        .category-header {
            margin-bottom: 3px;
            overflow: hidden;
        }
        
        .category-name {
            font-size: 10pt;
            font-weight: 600;
            color: #333;
            float: left;
            width: 75%;
        }
        
        .category-percentage {
            font-size: 10pt;
            font-weight: bold;
            float: right;
            width: 25%;
            text-align: right;
        }
        
        .category-percentage.green { color: #06C459; }
        .category-percentage.orange { color: #f59e0b; }
        .category-percentage.red { color: #ef4444; }
        
        .progress-bar-container {
            background-color: #e5e7eb;
            height: 8px;
            border-radius: 4px;
            overflow: hidden;
        }
        
        .progress-bar {
            height: 100%;
            border-radius: 4px;
        }
        
        .progress-bar.green { background-color: #06C459; }
        .progress-bar.orange { background-color: #f59e0b; }
        .progress-bar.red { background-color: #ef4444; }
        
        .category-details {
            font-size: 8pt;
            color: #6b7280;
            margin-top: 2px;
        }
        
        .alert-box {
            padding: 12px;
            margin: 15px 0;
            border-radius: 4px;
            font-size: 9pt;
            line-height: 1.6;
        }
        
        .alert-box.warning {
            background-color: #fef2f2;
            border-left: 4px solid #ef4444;
            color: #991b1b;
        }
        
        .alert-box.success {
            background-color: #e8f5e9;
            border-left: 4px solid #06C459;
            color: #1b5e20;
        }
        
        .alert-box strong {
            display: block;
            margin-bottom: 5px;
        }
        
        .footer {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid #e5e7eb;
            text-align: center;
            font-size: 8pt;
            color: #999;
        }
        
        .page-break {
            page-break-after: always;
        }
        
        .clearfix::after {
            content: "";
            display: table;
            clear: both;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <h1>Voortgangsrapport Studenten</h1>
        <div class="partner-name">{{ $partnerName }}</div>
        <div class="report-info">
            {{ $reportPeriod === 'weekly' ? 'Wekelijks Rapport' : 'Maandelijks Rapport' }} | {{ $reportDate }}
        </div>
    </div>

    <!-- Summary -->
    <div class="summary-box">
        <div class="label">Totaal Actieve Studenten</div>
        <div class="value">{{ count($students) }}</div>
    </div>

    @if(!empty($students))
        @foreach($students as $index => $student)
            <!-- Student Card -->
            <div class="student-card">
                <!-- Student Header -->
                <div class="student-header clearfix">
                    <div class="student-info">
                        <div class="student-name">{{ $student['name'] }}</div>
                        <div class="student-email">{{ $student['email'] }}</div>
                    </div>
                    <div class="success-circle">
                        <span class="percentage">{{ $student['success_probability'] }}%</span>
                        <span class="label">Slagingskans</span>
                    </div>
                </div>

                <!-- Stats Row -->
                <div class="stats-row clearfix">
                    <div class="stat-box">
                        <span class="stat-value green">{{ $student['passed_exams'] }}</span>
                        <span class="stat-label">Examens Gehaald</span>
                    </div>
                    <div class="stat-box">
                        <span class="stat-value blue">{{ $student['total_exams'] }}</span>
                        <span class="stat-label">Totaal Examens</span>
                    </div>
                    <div class="stat-box">
                        <span class="stat-value orange">
                            {{ $student['total_exams'] > 0 ? round(($student['passed_exams'] / $student['total_exams']) * 100) : 0 }}%
                        </span>
                        <span class="stat-label">Slagingspercentage</span>
                    </div>
                </div>

                <!-- Categories Performance -->
                @if(!empty($student['categories']))
                    <div class="section-title">Prestaties per Categorie</div>
                    @foreach(array_slice($student['categories'], 0, 6) as $category)
                        @if($category['total_questions'] > 0)
                            <div class="category-item">
                                <div class="category-header clearfix">
                                    <span class="category-name">{{ $category['name'] }}</span>
                                    <span class="category-percentage {{ $category['correct_rate'] >= 80 ? 'green' : ($category['correct_rate'] >= 60 ? 'orange' : 'red') }}">
                                        {{ $category['correct_rate'] }}%
                                    </span>
                                </div>
                                <div class="progress-bar-container">
                                    <div class="progress-bar {{ $category['correct_rate'] >= 80 ? 'green' : ($category['correct_rate'] >= 60 ? 'orange' : 'red') }}" 
                                         style="width: {{ $category['correct_rate'] }}%;"></div>
                                </div>
                                <div class="category-details">
                                    {{ $category['correct_answers'] }} van {{ $category['total_questions'] }} correct
                                </div>
                            </div>
                        @endif
                    @endforeach
                @endif

                <!-- Weakest Categories -->
                @if(!empty($student['weakest_categories']))
                    <div class="alert-box warning">
                        <strong>Aandachtspunten:</strong>
                        @foreach($student['weakest_categories'] as $category)
                            • {{ $category }}<br>
                        @endforeach
                    </div>
                @endif

                <!-- Recommendation -->
                @if(!empty($student['recommendation']))
                    <div class="alert-box success">
                        <strong>Aanbeveling:</strong>
                        {{ $student['recommendation'] }}
                    </div>
                @endif
            </div>

            @if($index < count($students) - 1)
                <div class="page-break"></div>
            @endif
        @endforeach
    @else
        <div style="text-align: center; padding: 40px; color: #6b7280;">
            <p>Geen actieve studenten gevonden voor deze periode.</p>
        </div>
    @endif

    <!-- Footer -->
    <div class="footer">
        <p>Dit {{ $reportPeriod === 'weekly' ? 'wekelijkse' : 'maandelijkse' }} rapport is automatisch gegenereerd door Rijbewijs Guru</p>
        <p>© {{ date('Y') }} Rijbewijs Guru - Alle rechten voorbehouden</p>
    </div>
</body>
</html>
