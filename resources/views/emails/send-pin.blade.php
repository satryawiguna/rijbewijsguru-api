@extends('emails.layout')

@section('hero')
<h1 style="font-family:'Unbounded',Arial,sans-serif;font-size:26px;color:#21AFE3;margin:0 0 16px;">{{ __('emails.pin.title') }}</h1>
@endsection

@section('content')
<p style="font-size:16px;color:#333333;line-height:1.7;margin:0 0 20px 0;text-align:center;">
  {{ __('emails.pin.greeting') }}<br><br>
  {{ __('emails.pin.intro') }}
</p>

<div style="background-color:#f8fafc;border:2px solid #21AFE3;border-radius:12px;padding:30px;text-align:center;margin:20px 0;">
  <p style="margin:0 0 10px 0;font-size:14px;color:#6b7280;text-transform:uppercase;letter-spacing:1px;font-weight:600;">{{ __('emails.pin.your_pin') }}</p>
  <div style="font-size:42px;font-weight:bold;color:#21AFE3;letter-spacing:8px;font-family:'Courier New',monospace;margin:10px 0;">{{ $pin }}</div>
</div>

<p style="font-size:14px;color:#666666;line-height:1.6;margin:20px 0 0 0;text-align:center;">
  {{ __('emails.pin.use_code') }}
</p>
@endsection

@section('additional')
<div style="background-color:#fef3c7;border-left:4px solid #f59e0b;padding:15px;margin:20px 0;border-radius:4px;">
  <p style="margin:0;font-size:14px;color:#92400e;">
    <strong>{{ __('emails.pin.security_title') }}</strong>
  </p>
  <ul style="margin:10px 0 0 0;padding-left:20px;font-size:14px;color:#92400e;">
    @foreach(__('emails.pin.security_tips') as $tip)
    <li>{{ $tip }}</li>
    @endforeach
  </ul>
</div>
@endsection
