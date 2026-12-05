@extends('emails.layout')

@section('hero')
<h1 style="font-family:'Unbounded',Arial,sans-serif;font-size:26px;color:#21AFE3;margin:0 0 16px;">Verifieer je E-mailadres ✉️</h1>
@endsection

@section('content')
<p style="font-size:16px;color:#333333;line-height:1.7;margin:0;text-align:center;">
  Hallo,<br><br>
  Welkom bij Rijbewijs Guru! Om aan de slag te kunnen met je oefenexamens, hebben we eerst een kleine bevestiging nodig.
</p>

<p style="font-size:16px;color:#333333;line-height:1.7;margin:20px 0 0 0;text-align:center;">
  Klik op de onderstaande knop om je e-mailadres te verifiëren en je account te activeren.
</p>
@endsection

@section('button')
<a href="{{ $url }}"
  class="button"
  style="background-color:#06C459;color:#ffffff;text-decoration:none;padding:14px 28px;border-radius:8px;display:inline-block;font-weight:600;font-family:'Inter',sans-serif;font-size:16px;">
  Verifieer E-mailadres
</a>
@endsection

@section('additional')
<div style="background-color:#fef3c7;border-left:4px solid #f59e0b;padding:15px;margin:20px 0;border-radius:4px;">
  <p style="margin:0;font-size:14px;color:#92400e;">
    <strong>⚠️ Belangrijk:</strong>
  </p>
  <ul style="margin:10px 0 0 0;padding-left:20px;font-size:14px;color:#92400e;">
    <li>Deze verificatielink is beperkt geldig</li>
    <li>Als je geen account hebt aangemaakt, kun je deze e-mail negeren</li>
    <li>Deel deze link nooit met anderen</li>
  </ul>
</div>

<p style="font-size:14px;color:#666666;line-height:1.6;margin:20px 0 0 0;text-align:center;">
  Als je problemen hebt met de bovenstaande knop, kopieer en plak dan deze link in je browser:<br>
  <a href="{{ $url }}" style="color:#21AFE3;word-break:break-all;font-size:12px;">{{ $url }}</a>
</p>

<p style="font-size:14px;color:#666666;line-height:1.6;margin:20px 0 0 0;text-align:center;">
  Vragen? Neem contact op met ons supportteam via <a href="mailto:info@rijbewijsguru.nl" style="color:#21AFE3;text-decoration:none;">info@rijbewijsguru.nl</a>
</p>
@endsection
