@extends('emails.layout')

@section('hero')
<h1 style="font-family:'Unbounded',Arial,sans-serif;font-size:26px;color:#FF6B6B;margin:0 0 16px;">Je toegang is beëindigd</h1>
@endsection

@section('content')
<p style="font-size:16px;color:#333333;line-height:1.7;margin:0;text-align:center;">
  Hallo <strong>{{ $studentName }}</strong>,<br><br>
  We willen je laten weten dat <strong>{{ $partnerName }}</strong> je toegang tot Rijbewijs Guru heeft beëindigd per <strong>{{ $releasedDate }}</strong>.
</p>

<div style="background-color:#fff5f5;border:2px solid #FF6B6B;border-radius:12px;padding:30px;text-align:center;margin:30px 0;">
  <p style="margin:0;font-size:15px;color:#333333;line-height:1.7;">
    Je kunt niet langer oefenexamens maken die via {{ $partnerName }} zijn aangeboden. 
    Als je denkt dat dit een vergissing is, neem dan contact op met je rijschool.
  </p>
</div>
@endsection

@section('additional')
<h2 style="font-family:'Unbounded',Arial,sans-serif;font-size:20px;color:#21AFE3;margin:0 0 12px;">Wil je toch blijven oefenen?</h2>
<p style="font-size:15px;color:#333333;line-height:1.7;margin:0 0 15px 0;">
  Je kunt altijd een eigen abonnement afsluiten om toegang te houden tot alle functies van Rijbewijs Guru:
</p>

<ul style="padding-left:18px;margin:0 0 20px 0;color:#333333;font-size:15px;line-height:1.8;">
  <li>Onbeperkt oefenen met examenvragen</li>
  <li>Persoonlijke AI-coach feedback</li>
  <li>Voortgangsrapportages en statistieken</li>
  <li>Toegang tot alle categorieën en examens</li>
</ul>

<div style="text-align:center;margin:20px 0;">
  <a href="{{ config('app.frontend_url') }}/plans"
    class="button"
    style="background-color:#21AFE3;color:#ffffff;text-decoration:none;padding:14px 28px;border-radius:8px;display:inline-block;font-weight:600;font-family:'Inter',sans-serif;font-size:16px;">
    Bekijk onze abonnementen
  </a>
</div>

<div style="background-color:#e8f5e9;border-left:4px solid #06C459;padding:15px;margin:20px 0;border-radius:4px;">
  <p style="margin:0;font-size:14px;color:#1b5e20;">
    <strong>💡 Tip:</strong> Met een eigen abonnement blijf je altijd toegang houden tot je voortgang en kun je op je eigen tempo blijven oefenen!
  </p>
</div>

<p style="font-size:14px;color:#666666;line-height:1.6;margin:20px 0 0 0;text-align:center;">
  Heb je vragen? Neem contact op met <strong>{{ $partnerName }}</strong> of mail naar <a href="mailto:info@rijbewijsguru.nl" style="color:#21AFE3;text-decoration:none;">info@rijbewijsguru.nl</a>.
</p>
@endsection
