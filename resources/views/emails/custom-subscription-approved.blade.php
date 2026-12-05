@extends('emails.layout')

@section('hero')
<h1 style="font-family:'Unbounded',Arial,sans-serif;font-size:26px;color:#06C459;margin:0 0 16px;">{{ __('emails.custom_subscription_approved.title', [], 'nl') }}</h1>
@endsection

@section('content')
<p style="font-size:16px;color:#333333;line-height:1.7;margin:0;text-align:center;">
  Hallo,<br><br>
  {{ __('emails.custom_subscription_approved.intro', [], 'nl') }}
</p>

<div style="background-color:#f8fafc;border:2px solid #06C459;border-radius:12px;padding:30px;margin:30px 0;">
  <table style="width:100%;border-collapse:collapse;">
    <tr>
      <td style="padding:8px 0;font-weight:600;color:#6b7280;font-size:14px;">{{ __('emails.custom_subscription_approved.request_code', [], 'nl') }}:</td>
      <td style="padding:8px 0;color:#21AFE3;font-weight:bold;font-size:16px;">{{ $requestCode }}</td>
    </tr>
    <tr>
      <td style="padding:8px 0;font-weight:600;color:#6b7280;font-size:14px;">{{ __('emails.custom_subscription_approved.partner_name', [], 'nl') }}:</td>
      <td style="padding:8px 0;color:#333333;font-size:14px;">{{ $partnerName }}</td>
    </tr>
    <tr>
      <td style="padding:8px 0;font-weight:600;color:#6b7280;font-size:14px;">{{ __('emails.custom_subscription_approved.approved_slots', [], 'nl') }}:</td>
      <td style="padding:8px 0;color:#06C459;font-weight:bold;font-size:16px;">{{ $approvedSlots }}</td>
    </tr>
    <tr>
      <td style="padding:8px 0;font-weight:600;color:#6b7280;font-size:14px;">{{ __('emails.custom_subscription_approved.price', [], 'nl') }}:</td>
      <td style="padding:8px 0;color:#333333;font-weight:bold;font-size:16px;">€{{ number_format($approvedPrice, 2, ',', '.') }}</td>
    </tr>
  </table>
</div>

<p style="font-size:16px;color:#333333;line-height:1.7;margin:20px 0;text-align:center;">
  {{ __('emails.custom_subscription_approved.details', [], 'nl') }}
</p>
@endsection

@section('button')
<a href="{{ $billingUrl }}"
  class="button"
  style="background-color:#06C459;color:#ffffff;text-decoration:none;padding:14px 28px;border-radius:8px;display:inline-block;font-weight:600;font-family:'Inter',sans-serif;font-size:16px;">
  {{ __('emails.custom_subscription_approved.button', [], 'nl') }}
</a>
@endsection

@section('additional')
<h2 style="font-family:'Unbounded',Arial,sans-serif;font-size:20px;color:#21AFE3;margin:0 0 12px;">{{ __('emails.custom_subscription_approved.next_steps_title', [], 'nl') }}</h2>
<ul style="padding-left:18px;margin:0;color:#333333;font-size:15px;line-height:1.8;">
  @foreach(__('emails.custom_subscription_approved.next_steps', [], 'nl') as $step)
  <li>{{ $step }}</li>
  @endforeach
</ul>

<div style="background-color:#e8f5e9;border-left:4px solid #06C459;padding:15px;margin:20px 0;border-radius:4px;">
  <p style="margin:0;font-size:14px;color:#1b5e20;">
    <strong>{{ __('emails.custom_subscription_approved.note', [], 'nl') }}</strong>
  </p>
</div>

<p style="font-size:14px;color:#666666;line-height:1.6;margin:20px 0 0 0;text-align:center;">
  Heb je vragen? Neem contact op via <a href="mailto:info@rijbewijsguru.nl" style="color:#21AFE3;text-decoration:none;">info@rijbewijsguru.nl</a>.
</p>
@endsection
