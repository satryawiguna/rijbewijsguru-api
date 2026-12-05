@extends('emails.layout')

@section('hero')
<h1 style="font-family:'Unbounded',Arial,sans-serif;font-size:26px;color:#21AFE3;margin:0 0 16px;">{{ __('emails.custom_subscription_submitted.title', [], 'nl') }}</h1>
@endsection

@section('content')
<p style="font-size:16px;color:#333333;line-height:1.7;margin:0;text-align:center;">
  Hallo,<br><br>
  {{ __('emails.custom_subscription_submitted.intro', [], 'nl') }}
</p>

<div style="background-color:#f8fafc;border:2px solid #21AFE3;border-radius:12px;padding:30px;margin:30px 0;">
  <p style="margin:0 0 10px 0;font-size:14px;color:#6b7280;text-transform:uppercase;letter-spacing:1px;font-weight:600;">{{ __('emails.custom_subscription_submitted.request_reference', [], 'nl') }}</p>
  <div style="font-size:28px;font-weight:bold;color:#21AFE3;letter-spacing:2px;font-family:'Courier New',monospace;margin:10px 0;">{{ $requestCode }}</div>
</div>

<p style="font-size:16px;color:#333333;line-height:1.7;margin:20px 0;text-align:center;">
  {!! __('emails.custom_subscription_submitted.details', ['slots' => $requestedSlots, 'partner' => '<strong>' . $partnerName . '</strong>'], 'nl') !!}<br><br>
  {{ __('emails.custom_subscription_submitted.review', [], 'nl') }}
</p>
@endsection

@section('button')
<a href="{{ $contactUsUrl }}"
  class="button"
  style="background-color:#21AFE3;color:#ffffff;text-decoration:none;padding:14px 28px;border-radius:8px;display:inline-block;font-weight:600;font-family:'Inter',sans-serif;font-size:16px;">
  {{ __('emails.custom_subscription_submitted.button', [], 'nl') }}
</a>
@endsection

@section('additional')
<h2 style="font-family:'Unbounded',Arial,sans-serif;font-size:20px;color:#06C459;margin:0 0 12px;">{{ __('emails.custom_subscription_submitted.what_next_title', [], 'nl') }}</h2>
<ul style="padding-left:18px;margin:0;color:#333333;font-size:15px;line-height:1.8;">
  @foreach(__('emails.custom_subscription_submitted.what_next', [], 'nl') as $item)
  <li>{{ $item }}</li>
  @endforeach
</ul>

<div style="background-color:#e8f5e9;border-left:4px solid #06C459;padding:15px;margin:20px 0;border-radius:4px;">
  <p style="margin:0;font-size:14px;color:#1b5e20;">
    <strong>{{ __('emails.custom_subscription_submitted.tip', ['code' => $requestCode], 'nl') }}</strong>
  </p>
</div>

<p style="font-size:14px;color:#666666;line-height:1.6;margin:20px 0 0 0;text-align:center;">
  Heb je vragen? Neem contact op via <a href="mailto:info@rijbewijsguru.nl" style="color:#21AFE3;text-decoration:none;">info@rijbewijsguru.nl</a>.
</p>
@endsection
