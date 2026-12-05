@extends('emails.layout')

@section('hero')
<h1 style="font-family:'Unbounded',Arial,sans-serif;font-size:26px;color:#21AFE3;margin:0 0 16px;">{{ __('emails.badge_earned.title') }} 🎉</h1>
@endsection

@section('content')
<p style="font-size:16px;color:#333333;line-height:1.7;margin:0;text-align:center;">
  {{ __('emails.badge_earned.greeting', ['name' => $studentName]) }}
</p>

@if($badgeImageUrl)
<div style="text-align:center;margin:30px 0;">
  <img src="{{ $badgeImageUrl }}" alt="{{ $badgeName }}" style="max-width:150px;max-height:150px;border-radius:12px;">
</div>
@endif

<div style="background-color:#f0fdf4;border:2px solid #06C459;border-radius:12px;padding:30px;text-align:center;margin:20px 0;">
  <p style="margin:0 0 10px 0;font-size:14px;color:#6b7280;text-transform:uppercase;letter-spacing:1px;font-weight:600;">{{ __('emails.badge_earned.badge_name_label') }}</p>
  <h2 style="font-family:'Unbounded',Arial,sans-serif;font-size:24px;color:#06C459;margin:10px 0;">{{ $badgeName }}</h2>
  <p style="font-size:16px;color:#4b5563;line-height:1.6;margin:15px 0 0 0;">{{ $badgeDescription }}</p>
</div>

<p style="font-size:16px;color:#333333;line-height:1.7;margin:20px 0 0 0;text-align:center;">
  {{ __('emails.badge_earned.keep_going') }}
</p>
@endsection

@section('button')
<a href="{{ $dashboardUrl }}"
  class="button"
  style="background-color:#06C459;color:#ffffff;text-decoration:none;padding:14px 28px;border-radius:8px;display:inline-block;font-weight:600;font-family:'Inter',sans-serif;font-size:16px;">
  {{ __('emails.badge_earned.view_badges') }}
</a>
@endsection

@section('additional')
<div style="background-color:#e8f5e9;border-left:4px solid #06C459;padding:15px;margin:20px 0;border-radius:4px;">
  <p style="margin:0;font-size:14px;color:#1b5e20;">
    <strong>💡 {{ __('emails.badge_earned.tip_title') }}</strong> {{ __('emails.badge_earned.tip_text') }}
  </p>
</div>

<p style="font-size:14px;color:#666666;line-height:1.6;margin:20px 0 0 0;text-align:center;">
  {{ __('emails.badge_earned.support') }} <a href="mailto:info@rijbewijsguru.nl" style="color:#21AFE3;text-decoration:none;">info@rijbewijsguru.nl</a>.
</p>
@endsection
