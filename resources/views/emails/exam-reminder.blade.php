@extends('emails.layout')

@section('hero')
<h1 style="font-family:'Unbounded',Arial,sans-serif;font-size:26px;color:#21AFE3;margin:0 0 16px;">Je Examen Komt Eraan! 📚</h1>
@endsection

@section('content')
<p style="font-size:16px;color:#333333;line-height:1.7;margin:0;text-align:center;">
  Hallo <strong>{{ $studentName }}</strong>,<br><br>
  Over <strong style="color:#21AFE3;">{{ $daysUntilExam }} dagen</strong> is het zover! Op <strong>{{ $examDate }}</strong> ga je je CBR theorie-examen doen. 
  Hier is een overzicht van je huidige voortgang en prestaties.
</p>

<!-- Success Probability Card -->
<div style="background:linear-gradient(135deg, #21AFE3 0%, #06C459 100%);border-radius:12px;padding:30px;text-align:center;margin:30px 0;color:#ffffff;">
  <p style="margin:0 0 10px 0;font-size:14px;text-transform:uppercase;letter-spacing:1px;opacity:0.9;">Jouw Slagingskans</p>
  <div style="font-size:52px;font-weight:bold;margin:10px 0;font-family:'Unbounded',Arial,sans-serif;">{{ $successProbability }}%</div>
  <p style="margin:10px 0 0 0;font-size:14px;opacity:0.9;">Gebaseerd op {{ $totalExams }} oefenexamens</p>
</div>

<!-- Stats -->
<table style="width:100%;margin:20px 0;" cellpadding="0" cellspacing="0">
  <tr>
    <td style="width:50%;padding:15px;background-color:#f8fafc;border-radius:8px;text-align:center;">
      <div style="font-size:32px;font-weight:bold;color:#06C459;font-family:'Unbounded',Arial,sans-serif;">{{ $passedExams }}</div>
      <div style="font-size:13px;color:#666666;margin-top:5px;">Examens Gehaald</div>
    </td>
    <td style="width:10px;"></td>
    <td style="width:50%;padding:15px;background-color:#f8fafc;border-radius:8px;text-align:center;">
      <div style="font-size:32px;font-weight:bold;color:#21AFE3;font-family:'Unbounded',Arial,sans-serif;">{{ $totalExams }}</div>
      <div style="font-size:13px;color:#666666;margin-top:5px;">Totaal Oefenexamens</div>
    </td>
  </tr>
</table>

<p style="font-size:16px;color:#333333;line-height:1.7;margin:20px 0;text-align:center;">
  {{ $recommendation }}
</p>
@endsection

@section('button')
<a href="{{ $dashboardUrl }}"
  class="button"
  style="background-color:#21AFE3;color:#ffffff;text-decoration:none;padding:14px 28px;border-radius:8px;display:inline-block;font-weight:600;font-family:'Inter',sans-serif;font-size:16px;">
  Ga verder met oefenen
</a>
@endsection

@section('additional')
@if(!empty($weakestCategories))
<h2 style="font-family:'Unbounded',Arial,sans-serif;font-size:20px;color:#ef4444;margin:0 0 12px;">⚠️ Aandachtspunten</h2>
<div style="background-color:#fef2f2;border-left:4px solid #ef4444;padding:15px;margin:15px 0;border-radius:4px;">
  <p style="margin:0;font-size:14px;color:#991b1b;line-height:1.6;">
    <strong>Focus op deze categorieën:</strong><br>
    @foreach($weakestCategories as $category)
      • {{ $category }}<br>
    @endforeach
  </p>
</div>
@endif

@if(!empty($categories))
<h2 style="font-family:'Unbounded',Arial,sans-serif;font-size:20px;color:#21AFE3;margin:20px 0 12px;">📊 Jouw Prestaties per Categorie</h2>
<div style="margin:15px 0;">
  @foreach(array_slice($categories, 0, 5) as $category)
    @if($category['total_questions'] > 0)
    <div style="margin-bottom:12px;">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px;">
        <span style="font-size:14px;color:#333333;font-weight:600;">{{ $category['emoji'] ?? '📚' }} {{ $category['name'] }}</span>
        <span style="font-size:14px;font-weight:bold;
          @if($category['correct_rate'] >= 80)
            color:#06C459;
          @elseif($category['correct_rate'] >= 60)
            color:#f59e0b;
          @else
            color:#ef4444;
          @endif
        ">{{ $category['correct_rate'] }}%</span>
      </div>
      <div style="background-color:#e5e7eb;border-radius:8px;height:8px;overflow:hidden;">
        <div style="background-color:
          @if($category['correct_rate'] >= 80)
            #06C459;
          @elseif($category['correct_rate'] >= 60)
            #f59e0b;
          @else
            #ef4444;
          @endif
          height:100%;border-radius:8px;width:{{ $category['correct_rate'] }}%;"></div>
      </div>
      <div style="font-size:12px;color:#6b7280;margin-top:2px;">{{ $category['correct_answers'] }} van {{ $category['total_questions'] }} correct</div>
    </div>
    @endif
  @endforeach
</div>
@endif

<div style="background-color:#e8f5e9;border-left:4px solid #06C459;padding:15px;margin:20px 0;border-radius:4px;">
  <p style="margin:0;font-size:14px;color:#1b5e20;line-height:1.6;">
    <strong>💡 Tips voor de laatste dagen:</strong><br>
    • Blijf dagelijks oefenen, maar rust ook voldoende<br>
    • Focus op je zwakke punten, maar vergeet de sterke niet<br>
    • Lees vragen goed door tijdens het examen<br>
    • Blijf kalm en vertrouw op je voorbereiding
  </p>
</div>

<p style="font-size:14px;color:#666666;line-height:1.6;margin:20px 0 0 0;text-align:center;">
  Succes met je voorbereiding! Je kunt het! 💪<br><br>
  Heb je vragen? Neem contact op via <a href="mailto:info@rijbewijsguru.nl" style="color:#21AFE3;text-decoration:none;">info@rijbewijsguru.nl</a>
</p>
@endsection
