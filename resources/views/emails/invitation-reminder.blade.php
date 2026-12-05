@extends('emails.layout')

@section('hero')
<h1 style="font-family:'Unbounded',Arial,sans-serif;font-size:26px;color:#21AFE3;margin:0 0 16px;">{{ __('emails.invitation_reminder.title') }}</h1>
@endsection

@section('content')
<p style="font-size:16px;color:#333333;line-height:1.7;margin:0;text-align:center;">
  {!! __('emails.invitation_reminder.greeting', ['name' => $studentName]) !!}<br><br>
  {!! __('emails.invitation_reminder.intro', ['partner' => $partnerName]) !!}
</p>

<div style="background-color:#f8fafc;border:2px solid #21AFE3;border-radius:12px;padding:30px;text-align:center;margin:30px 0;">
  <p style="margin:0 0 20px 0;font-size:14px;color:#6b7280;text-transform:uppercase;letter-spacing:1px;font-weight:600;">{{ __('emails.invitation_reminder.cta_title') }}</p>
  <p style="font-size:15px;color:#333333;line-height:1.7;margin:0;">
    {{ __('emails.invitation_reminder.cta_text') }}
  </p>
</div>
@endsection

@section('button')
<a href="{{ $acceptInvitationUrl }}"
  class="button"
  style="background-color:#21AFE3;color:#ffffff;text-decoration:none;padding:14px 28px;border-radius:8px;display:inline-block;font-weight:600;font-family:'Inter',sans-serif;font-size:16px;">
  {{ __('emails.invitation_reminder.button') }}
</a>
@endsection

@section('additional')
<div style="background-color:#fff8e1;border-left:4px solid #f59e0b;padding:15px;margin:0 0 20px 0;border-radius:4px;">
  <p style="margin:0;font-size:14px;color:#78350f;">
    {{ __('emails.invitation_reminder.expires_note') }}
  </p>
</div>

<p style="font-size:14px;color:#666666;line-height:1.6;margin:0;text-align:center;">
  {!! __('emails.invitation_reminder.questions', ['partner' => $partnerName]) !!}
  <a href="mailto:info@rijbewijsguru.nl" style="color:#21AFE3;text-decoration:none;">info@rijbewijsguru.nl</a>.
</p>
@endsection
