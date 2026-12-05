@extends('emails.layout')

@section('hero')
<h1 style="font-family:'Unbounded',Arial,sans-serif;font-size:26px;color:#06C459;margin:0 0 16px;">Wachtwoord Gewijzigd ✓</h1>
@endsection

@section('content')
<p style="font-size:16px;color:#333333;line-height:1.7;margin:0;text-align:center;">
  Hallo,<br><br>
  Dit is een bevestiging dat het wachtwoord voor je account <strong>{{ $email }}</strong> bij Rijbewijs Guru succesvol is gewijzigd.
</p>

<div style="background-color:#e8f5e9;border:2px solid #06C459;border-radius:12px;padding:20px;text-align:center;margin:30px 0;">
  <p style="margin:0;font-size:16px;color:#1b5e20;">
    <strong>✓ Je wachtwoord is succesvol bijgewerkt</strong>
  </p>
  <p style="margin:10px 0 0 0;font-size:14px;color:#2e7d32;">
    Wijziging op: <strong>{{ now()->setTimezone('Europe/Amsterdam')->format('d-m-Y H:i') }} (CET)</strong>
  </p>
</div>
@endsection

@section('additional')
<div style="background-color:#f8fafc;border-left:4px solid #21AFE3;padding:15px;margin:20px 0;border-radius:4px;">
  <p style="margin:0;font-size:14px;color:#1e3a8a;">
    <strong>ℹ️ Wat betekent dit?</strong>
  </p>
  <ul style="margin:10px 0 0 0;padding-left:20px;font-size:14px;color:#1e40af;">
    <li>Als <strong>jij</strong> deze wijziging hebt aangebracht, is er geen verdere actie nodig</li>
    <li>Je kunt nu inloggen met je nieuwe wachtwoord</li>
    <li>Je account is veilig en up-to-date</li>
  </ul>
</div>

<div style="background-color:#fee2e2;border-left:4px solid #dc2626;padding:15px;margin:20px 0;border-radius:4px;">
  <p style="margin:0;font-size:14px;color:#991b1b;">
    <strong>⚠️ Heb je dit niet zelf gedaan?</strong>
  </p>
  <p style="margin:10px 0 0 0;font-size:14px;color:#991b1b;">
    Als je deze wachtwoordwijziging <strong>niet</strong> hebt aangevraagd, neem dan <strong>onmiddellijk</strong> contact op met ons supportteam of reset je wachtwoord opnieuw om je account te beveiligen.
  </p>
</div>

<p style="font-size:14px;color:#666666;line-height:1.6;margin:20px 0 0 0;text-align:center;">
  Vragen of zorgen? Neem contact op via <a href="mailto:info@rijbewijsguru.nl" style="color:#21AFE3;text-decoration:none;">info@rijbewijsguru.nl</a> of bezoek onze <a href="https://rijbewijsguru.nl/faq" style="color:#21AFE3;text-decoration:none;">FAQ pagina</a>.
</p>
@endsection
