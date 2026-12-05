@extends('emails.layout')

@section('hero')
<h1 style="font-family:'Unbounded',Arial,sans-serif;font-size:26px;color:#21AFE3;margin:0 0 16px;">{{ __('emails.custom_subscription_received.title', [], 'nl') }}</h1>
@endsection

@section('content')
<p style="font-size:16px;color:#333333;line-height:1.7;margin:0;text-align:center;">
  {{ __('emails.custom_subscription_received.intro', [], 'nl') }}
</p>

<div style="background-color:#f8fafc;border:2px solid #21AFE3;border-radius:12px;padding:30px;margin:30px 0;">
  <table style="width:100%;border-collapse:collapse;">
    <tr>
      <td style="padding:8px 0;font-weight:600;color:#6b7280;font-size:14px;">{{ __('emails.custom_subscription_received.request_code', [], 'nl') }}:</td>
      <td style="padding:8px 0;color:#21AFE3;font-weight:bold;font-size:16px;">{{ $requestCode }}</td>
    </tr>
    <tr>
      <td style="padding:8px 0;font-weight:600;color:#6b7280;font-size:14px;">{{ __('emails.custom_subscription_received.partner_name', [], 'nl') }}:</td>
      <td style="padding:8px 0;color:#333333;font-size:14px;">{{ $partnerName }}</td>
    </tr>
    <tr>
      <td style="padding:8px 0;font-weight:600;color:#6b7280;font-size:14px;">{{ __('emails.custom_subscription_received.kvk', [], 'nl') }}:</td>
      <td style="padding:8px 0;color:#333333;font-size:14px;">{{ $kvk }}</td>
    </tr>
    <tr>
      <td style="padding:8px 0;font-weight:600;color:#6b7280;font-size:14px;">{{ __('emails.custom_subscription_received.email', [], 'nl') }}:</td>
      <td style="padding:8px 0;color:#333333;font-size:14px;">{{ $email }}</td>
    </tr>
    <tr>
      <td style="padding:8px 0;font-weight:600;color:#6b7280;font-size:14px;">{{ __('emails.custom_subscription_received.requested_slots', [], 'nl') }}:</td>
      <td style="padding:8px 0;color:#06C459;font-weight:bold;font-size:16px;">{{ $requestedSlots }}</td>
    </tr>
  </table>
</div>

@if($notes)
<div style="background-color:#fff9e6;border-left:4px solid #ffa726;padding:15px;margin:20px 0;border-radius:4px;">
  <p style="margin:0 0 5px 0;font-weight:600;color:#333333;font-size:14px;">{{ __('emails.custom_subscription_received.notes', [], 'nl') }}:</p>
  <p style="margin:0;font-size:14px;color:#555555;">{{ $notes }}</p>
</div>
@endif
@endsection

@section('button')
<a href="{{ $adminPanelUrl }}"
  class="button"
  style="background-color:#21AFE3;color:#ffffff;text-decoration:none;padding:14px 28px;border-radius:8px;display:inline-block;font-weight:600;font-family:'Inter',sans-serif;font-size:16px;">
  {{ __('emails.custom_subscription_received.button', [], 'nl') }}
</a>
@endsection

@section('additional')
<p style="font-size:14px;color:#666666;line-height:1.6;margin:20px 0 0 0;text-align:center;">
  {{ __('emails.custom_subscription_received.footer', [], 'nl') }}
</p>
@endsection
