@extends('emails.layout')

@section('hero')
<h1 style="font-family:'Unbounded',Arial,sans-serif;font-size:26px;color:#21AFE3;margin:0 0 16px;">Je bent uitgenodigd! 🚗💨</h1>
@endsection

@section('content')
<p style="font-size:16px;color:#333333;line-height:1.7;margin:0;text-align:center;">
  Hallo <strong>{{ $studentName }}</strong>,<br><br>
  Goed nieuws! <strong>{{ $partnerName }}</strong> heeft je uitgenodigd om te starten met Rijbewijs Guru. 
  Je kunt nu oefenen voor je CBR theorie-examen en je voortgang delen met je rijschool.
</p>

<div style="background-color:#f8fafc;border:2px solid #21AFE3;border-radius:12px;padding:30px;text-align:center;margin:30px 0;">
  <p style="margin:0 0 20px 0;font-size:14px;color:#6b7280;text-transform:uppercase;letter-spacing:1px;font-weight:600;">Klaar om te beginnen?</p>
  <p style="font-size:15px;color:#333333;line-height:1.7;margin:0;">
    Accepteer de uitnodiging en start direct met oefenen. Je rijschool kan je voortgang volgen en je persoonlijk begeleiden.
  </p>
</div>
@endsection

@section('button')
<a href="{{ $acceptInvitationUrl }}"
  class="button"
  style="background-color:#21AFE3;color:#ffffff;text-decoration:none;padding:14px 28px;border-radius:8px;display:inline-block;font-weight:600;font-family:'Inter',sans-serif;font-size:16px;">
  Accepteer uitnodiging
</a>
@endsection

@section('additional')
<h2 style="font-family:'Unbounded',Arial,sans-serif;font-size:20px;color:#06C459;margin:0 0 12px;">Wat krijg je met Rijbewijs Guru?</h2>
<ul style="padding-left:18px;margin:0;color:#333333;font-size:15px;line-height:1.8;">
  <li>Oefen met realistische CBR theorie-examenvragen</li>
  <li>Ontvang persoonlijke feedback van onze AI-coach</li>
  <li>Volg je voortgang en identificeer verbeterpunten</li>
  <li>Deel je resultaten automatisch met {{ $partnerName }}</li>
  <li>Krijg persoonlijke begeleiding tijdens je rijlessen</li>
</ul>

<div style="background-color:#e8f5e9;border-left:4px solid #06C459;padding:15px;margin:20px 0;border-radius:4px;">
  <p style="margin:0;font-size:14px;color:#1b5e20;">
    <strong>💡 Tip:</strong> Door regelmatig te oefenen en je resultaten te delen, kan {{ $partnerName }} je beter helpen om eerste keer te slagen!
  </p>
</div>

<p style="font-size:14px;color:#666666;line-height:1.6;margin:20px 0 0 0;text-align:center;">
  Heb je vragen? Neem contact op met <strong>{{ $partnerName }}</strong> of mail naar <a href="mailto:info@rijbewijsguru.nl" style="color:#21AFE3;text-decoration:none;">info@rijbewijsguru.nl</a>.
</p>
@endsection
