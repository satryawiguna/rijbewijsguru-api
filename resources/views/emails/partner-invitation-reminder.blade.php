@extends('emails.layout')

@section('hero')
<h1 style="font-family:'Unbounded',Arial,sans-serif;font-size:26px;color:#21AFE3;margin:0 0 16px;">{{ __('emails.partner_invitation_reminder.title') }}</h1>
@endsection

@section('content')
<p style="font-size:16px;color:#333333;line-height:1.7;margin:0 0 24px 0;text-align:center;">
  {!! __('emails.partner_invitation_reminder.greeting', ['partner' => $partnerName]) !!}<br><br>
  {!! __('emails.partner_invitation_reminder.intro', ['student' => $studentName]) !!}
</p>

<div style="background-color:#f8fafc;border:1px solid #e5e7eb;border-radius:12px;padding:24px;margin:0 0 24px 0;">
  <p style="margin:0 0 16px 0;font-size:14px;color:#6b7280;text-transform:uppercase;letter-spacing:1px;font-weight:600;">{{ __('emails.partner_invitation_reminder.details_title') }}</p>
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;color:#333333;line-height:1.8;">
    <tr>
      <td style="padding:4px 0;font-weight:600;width:45%;">{{ __('emails.partner_invitation_reminder.student_label') }}</td>
      <td style="padding:4px 0;">{{ $studentName }} ({{ $studentEmail }})</td>
    </tr>
    <tr>
      <td style="padding:4px 0;font-weight:600;">{{ __('emails.partner_invitation_reminder.invited_on_label') }}</td>
      <td style="padding:4px 0;">{{ $invitedOn }}</td>
    </tr>
    <tr>
      <td style="padding:4px 0;font-weight:600;">{{ __('emails.partner_invitation_reminder.expires_on_label') }}</td>
      <td style="padding:4px 0;">{{ $expiresOn }}</td>
    </tr>
    <tr>
      <td style="padding:4px 0;font-weight:600;">{{ __('emails.partner_invitation_reminder.status_label') }}</td>
      <td style="padding:4px 0;">
        <span style="background-color:#fef3c7;color:#92400e;padding:2px 10px;border-radius:12px;font-size:13px;font-weight:600;">{{ __('emails.partner_invitation_reminder.status_value') }}</span>
      </td>
    </tr>
  </table>
</div>

<div style="background-color:#e8f5e9;border-left:4px solid #06C459;padding:15px;border-radius:4px;">
  <p style="margin:0 0 6px 0;font-size:14px;color:#1b5e20;font-weight:600;">{{ __('emails.partner_invitation_reminder.action_title') }}</p>
  <p style="margin:0;font-size:14px;color:#1b5e20;line-height:1.6;">{{ __('emails.partner_invitation_reminder.action_text') }}</p>
</div>
@endsection

@section('button')
<a href="{{ $dashboardUrl }}"
  class="button"
  style="background-color:#06C459;color:#ffffff;text-decoration:none;padding:14px 28px;border-radius:8px;display:inline-block;font-weight:600;font-family:'Inter',sans-serif;font-size:16px;">
  {{ __('emails.partner_invitation_reminder.button') }}
</a>
@endsection

@section('additional')
<p style="font-size:14px;color:#666666;line-height:1.6;margin:0;text-align:center;">
  {!! __('emails.partner_invitation_reminder.questions') !!}
  <a href="mailto:info@rijbewijsguru.nl" style="color:#21AFE3;text-decoration:none;">info@rijbewijsguru.nl</a>.
</p>
@endsection
