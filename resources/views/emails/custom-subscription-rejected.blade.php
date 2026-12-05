@extends('emails.layout')

@section('hero')
<h1 style="font-family:'Unbounded',Arial,sans-serif;font-size:26px;color:#EF4444;margin:0 0 16px;">{{ __('emails.custom_subscription_rejected.title', [], 'nl') }}</h1>
@endsection

@section('content')
<p style="font-size:16px;color:#333333;line-height:1.7;margin:0;text-align:center;">
  Hallo,<br><br>
  {{ __('emails.custom_subscription_rejected.intro', [], 'nl') }}
</p>

<div style="background-color:#fef2f2;border:2px solid #EF4444;border-radius:12px;padding:30px;margin:30px 0;">
  <table style="width:100%;border-collapse:collapse;">
    <tr>
      <td style="padding:8px 0;font-weight:600;color:#6b7280;font-size:14px;">{{ __('emails.custom_subscription_rejected.request_code', [], 'nl') }}:</td>
      <td style="padding:8px 0;color:#21AFE3;font-weight:bold;font-size:16px;">{{ $requestCode }}</td>
    </tr>
    <tr>
      <td style="padding:8px 0;font-weight:600;color:#6b7280;font-size:14px;">{{ __('emails.custom_subscription_rejected.partner_name', [], 'nl') }}:</td>
      <td style="padding:8px 0;color:#333333;font-size:14px;">{{ $partnerName }}</td>
    </tr>
    <tr>
      <td colspan="2" style="padding:16px 0 8px 0;font-weight:600;color:#6b7280;font-size:14px;">{{ __('emails.custom_subscription_rejected.rejection_reason', [], 'nl') }}:</td>
    </tr>
    <tr>
      <td colspan="2" style="padding:0 0 8px 0;">
        <div style="background-color:#ffffff;border-left:4px solid #EF4444;padding:12px 16px;border-radius:4px;">
          <p style="margin:0;color:#333333;font-size:14px;line-height:1.6;">{{ $rejectionReason }}</p>
        </div>
      </td>
    </tr>
  </table>
</div>

<p style="font-size:16px;color:#333333;line-height:1.7;margin:20px 0;text-align:center;">
  {{ __('emails.custom_subscription_rejected.details', [], 'nl') }}
</p>
@endsection

@section('button')
<a href="mailto:support@rijbewijsguru.nl"
  class="button"
  style="background-color:#21AFE3;color:#ffffff;text-decoration:none;padding:14px 28px;border-radius:8px;display:inline-block;font-weight:600;font-family:'Inter',sans-serif;font-size:16px;">
  {{ __('emails.custom_subscription_rejected.button', [], 'nl') }}
</a>
@endsection

@section('additional')
<h2 style="font-family:'Unbounded',Arial,sans-serif;font-size:20px;color:#21AFE3;margin:0 0 12px;">{{ __('emails.custom_subscription_rejected.contact_info_title', [], 'nl') }}</h2>
<ul style="padding-left:18px;margin:0;color:#333333;font-size:15px;line-height:1.8;">
  @foreach(__('emails.custom_subscription_rejected.contact_info', [], 'nl') as $info)
    <li style="margin-bottom:8px;">{{ $info }}</li>
  @endforeach
</ul>

<div style="background-color:#f0f9ff;border-left:4px solid #21AFE3;padding:16px;margin:24px 0;border-radius:4px;">
  <p style="margin:0;color:#1e40af;font-size:14px;line-height:1.6;">
    {{ __('emails.custom_subscription_rejected.note', [], 'nl') }}
  </p>
</div>
@endsection
