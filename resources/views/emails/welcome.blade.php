@extends('emails.layout')

@section('hero')
<h1 style="font-family:'Unbounded',Arial,sans-serif;font-size:26px;color:#21AFE3;margin:0 0 16px;">Welkom bij Rijbewijs Guru 🚗💨</h1>
@endsection

@section('content')
<p style="font-size:16px;color:#333333;line-height:1.7;margin:0;text-align:center;">
  Hallo <strong>{{ $userName }}</strong>,<br><br>
  Je bestelling <strong>{{ $planName }}</strong> is gelukt! Je kunt nu inloggen om examens te oefenen ter voorbereiding op je CBR theorie-examen.
</p>

@if(isset($loginCode))
<div style="background-color:#f8fafc;border:2px solid #21AFE3;border-radius:12px;padding:30px;text-align:center;margin:30px 0;">
  <p style="margin:0 0 10px 0;font-size:14px;color:#6b7280;text-transform:uppercase;letter-spacing:1px;font-weight:600;">Jouw Inlogcode</p>
  <div style="font-size:42px;font-weight:bold;color:#21AFE3;letter-spacing:8px;font-family:'Courier New',monospace;margin:10px 0;">{{ $loginCode }}</div>
</div>
@endif

<p style="font-size:16px;color:#333333;line-height:1.7;margin:20px 0 0 0;text-align:center;">
  Met deze persoonlijke inlogcode heb je tot <strong>{{ $expiryDate }}</strong> toegang tot je dashboard waar je examens kunt oefenen, en met onze unieke AI gecoacht wordt.
</p>
@endsection

@section('button')
<a href="{{ $dashboardUrl }}"
  class="button"
  style="background-color:#21AFE3;color:#ffffff;text-decoration:none;padding:14px 28px;border-radius:8px;display:inline-block;font-weight:600;font-family:'Inter',sans-serif;font-size:16px;">
  Ga naar je dashboard
</a>
@endsection

@section('additional')
<h2 style="font-family:'Unbounded',Arial,sans-serif;font-size:20px;color:#06C459;margin:0 0 12px;">Wat kun je nu doen?</h2>
<ul style="padding-left:18px;margin:0;color:#333333;font-size:15px;line-height:1.8;">
  <li>Start direct met oefenen voor je CBR theorie-examen</li>
  <li>Krijg persoonlijke feedback van onze AI-coach</li>
  <li>Volg je voortgang en identificeer verbeterpunten</li>
  <li>Oefen met realistische examenvragen</li>
</ul>

<div style="background-color:#e8f5e9;border-left:4px solid #06C459;padding:15px;margin:20px 0;border-radius:4px;">
  <p style="margin:0;font-size:14px;color:#1b5e20;">
    <strong>💡 Tip:</strong> Start met de basisexamens om je kennis te testen, en werk daarna naar de moeilijkere examens toe. Onze AI-coach helpt je bij elke stap!
  </p>
</div>

<p style="font-size:14px;color:#666666;line-height:1.6;margin:20px 0 0 0;text-align:center;">
  Heb je vragen? Neem contact op via <a href="mailto:info@rijbewijsguru.nl" style="color:#21AFE3;text-decoration:none;">info@rijbewijsguru.nl</a> of bezoek onze <a href="https://rijbewijsguru.nl/faq" style="color:#21AFE3;text-decoration:none;">FAQ pagina</a>.
</p>
@endsection
