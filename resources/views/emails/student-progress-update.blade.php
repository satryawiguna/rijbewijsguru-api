@extends('emails.layout')

@section('hero')
<h1 style="font-family:'Unbounded',Arial,sans-serif;font-size:26px;color:#21AFE3;margin:0 0 16px;">Voortgangsrapport Studenten 📊</h1>
@endsection

@section('content')
<p style="font-size:16px;color:#333333;line-height:1.7;margin:0;text-align:center;">
  Hallo <strong>{{ $partnerName }}</strong>,<br><br>
  Uw <strong style="color:#21AFE3;">{{ $reportPeriod === 'weekly' ? 'wekelijkse' : 'maandelijkse' }}</strong> voortgangsrapport is klaar!
</p>

<!-- Summary Card -->
<div style="background:linear-gradient(135deg, #21AFE3 0%, #06C459 100%);border-radius:12px;padding:30px;text-align:center;margin:30px 0;color:#ffffff;">
  <p style="margin:0 0 10px 0;font-size:14px;text-transform:uppercase;letter-spacing:1px;opacity:0.9;">Totaal Actieve Studenten</p>
  <div style="font-size:52px;font-weight:bold;margin:10px 0;font-family:'Unbounded',Arial,sans-serif;">{{ count($students) }}</div>
  <p style="margin:10px 0 0 0;font-size:14px;opacity:0.9;">Rapport per {{ $reportDate }}</p>
</div>

<p style="font-size:16px;color:#333333;line-height:1.7;margin:20px 0;text-align:center;">
  Het volledige voortgangsrapport van al uw actieve studenten vindt u als <strong>PDF-bijlage</strong> bij deze email.
</p>

<!-- Info Box -->
<div style="background-color:#f8fafc;border-radius:8px;padding:20px;margin:20px 0;">
  <p style="margin:0 0 10px 0;font-size:14px;color:#333333;line-height:1.6;">
    <strong>📄 In de PDF vindt u:</strong>
  </p>
  <ul style="margin:0;padding-left:20px;font-size:13px;color:#6b7280;line-height:1.8;">
    <li>Gedetailleerde prestaties per student</li>
    <li>Slagingskans percentage</li>
    <li>Examstatistieken (geslaagd, totaal, percentage)</li>
    <li>Prestaties per categorie met visuele voortgangsbalk</li>
    <li>Aandachtspunten per student</li>
    <li>Persoonlijke aanbevelingen voor coaching</li>
  </ul>
</div>
@endsection

@section('button')
<a href="{{ $dashboardUrl }}"
  class="button"
  style="background-color:#21AFE3;color:#ffffff;text-decoration:none;padding:14px 28px;border-radius:8px;display:inline-block;font-weight:600;font-family:'Inter',sans-serif;font-size:16px;">
  Bekijk alle studenten online
</a>
@endsection

@section('additional')
<div style="background-color:#e8f5e9;border-left:4px solid #06C459;padding:15px;margin:20px 0;border-radius:4px;">
  <p style="margin:0;font-size:13px;color:#1b5e20;line-height:1.6;">
    <strong>💡 Tip:</strong> Open de PDF-bijlage om het complete overzicht te bekijken. 
    U kunt het rapport ook uitprinten of delen met collega's.
  </p>
</div>

<div style="background-color:#f8fafc;border-radius:8px;padding:20px;margin:20px 0;">
  <p style="margin:0 0 10px 0;font-size:14px;color:#333333;line-height:1.6;">
    <strong>📌 Over dit rapport:</strong>
  </p>
  <p style="margin:0;font-size:13px;color:#6b7280;line-height:1.6;">
    Dit {{ $reportPeriod === 'weekly' ? 'wekelijkse' : 'maandelijkse' }} rapport toont de voortgang van al uw actieve studenten. 
    De slagingskans wordt berekend op basis van hun prestaties in oefenexamens. 
    U kunt deze instellingen op elk moment wijzigen via uw dashboard.
  </p>
</div>

<p style="font-size:13px;color:#6b7280;text-align:center;margin:20px 0 0 0;">
  Vragen over dit rapport? <a href="mailto:info@rijbewijsguru.nl" style="color:#21AFE3;text-decoration:none;">Neem contact met ons op</a>
</p>
@endsection
