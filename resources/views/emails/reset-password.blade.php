@extends('emails.layout')

@section('hero')
<h1 style="font-family:'Unbounded',Arial,sans-serif;font-size:26px;color:#21AFE3;margin:0 0 16px;">Wachtwoord Resetten 🔐</h1>
@endsection

@section('content')
<p style="font-size:16px;color:#333333;line-height:1.7;margin:0;text-align:center;">
  Hallo,<br><br>
  Je ontvangt deze e-mail omdat we een verzoek hebben ontvangen om je wachtwoord te resetten voor je account bij Rijbewijs Guru.
</p>
@endsection

@section('button')
<a href="{{ $resetUrl }}"
  class="button"
  style="background-color:#21AFE3;color:#ffffff;text-decoration:none;padding:14px 28px;border-radius:8px;display:inline-block;font-weight:600;font-family:'Inter',sans-serif;font-size:16px;">
  Reset Wachtwoord
</a>
@endsection

@section('additional')
<div style="background-color:#fef3c7;border-left:4px solid #f59e0b;padding:15px;margin:20px 0;border-radius:4px;">
  <p style="margin:0;font-size:14px;color:#92400e;">
    <strong>⚠️ Belangrijk:</strong>
  </p>
  <ul style="margin:10px 0 0 0;padding-left:20px;font-size:14px;color:#92400e;">
    <li>Deze link is <strong>{{ config('auth.passwords.users.expire') }} minuten</strong> geldig</li>
    <li>Als je geen wachtwoord reset hebt aangevraagd, kun je deze e-mail negeren</li>
    <li>Deel deze link nooit met anderen</li>
  </ul>
</div>

<p style="font-size:14px;color:#666666;line-height:1.6;margin:20px 0 0 0;text-align:center;">
  Als je problemen hebt met de bovenstaande knop, kopieer en plak dan deze link in je browser:<br>
  <a href="{{ $resetUrl }}" style="color:#21AFE3;word-break:break-all;font-size:12px;">{{ $resetUrl }}</a>
</p>
@endsection