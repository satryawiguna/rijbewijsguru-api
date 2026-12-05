@extends('emails.layout')

@section('hero')
<h1 style="font-family:'Unbounded',Arial,sans-serif;font-size:26px;color:#21AFE3;margin:0 0 16px;">{{ __('emails.forgot_password.title') }}</h1>
@endsection

@section('content')
<p style="font-size:16px;color:#333333;line-height:1.7;margin:0;text-align:center;">
  {{ __('emails.pin.greeting') }}<br><br>
  {{ __('emails.forgot_password.intro') }}
</p>

<p style="font-size:16px;color:#333333;line-height:1.7;margin:20px 0 0 0;text-align:center;">
  {{ __('emails.forgot_password.instruction') }}
</p>
@endsection

@section('button')
<a href="{{ $url }}"
  class="button"
  style="background-color:#06C459;color:#ffffff;text-decoration:none;padding:14px 28px;border-radius:8px;display:inline-block;font-weight:600;font-family:'Inter',sans-serif;font-size:16px;">
  {{ __('emails.forgot_password.button') }}
</a>
@endsection

@section('additional')
<div style="background-color:#fef3c7;border-left:4px solid #f59e0b;padding:15px;margin:20px 0;border-radius:4px;">
  <p style="margin:0;font-size:14px;color:#92400e;">
    <strong>{{ __('emails.forgot_password.important_title') }}</strong>
  </p>
  <ul style="margin:10px 0 0 0;padding-left:20px;font-size:14px;color:#92400e;">
    @foreach(__('emails.forgot_password.important_points') as $point)
    <li>{!! $point !!}</li>
    @endforeach
  </ul>
</div>

<p style="font-size:14px;color:#666666;line-height:1.6;margin:20px 0 0 0;text-align:center;">
  {{ __('emails.forgot_password.button_problem') }}<br>
  <a href="{{ $url }}" style="color:#21AFE3;word-break:break-all;font-size:12px;">{{ $url }}</a>
</p>

<p style="font-size:14px;color:#666666;line-height:1.6;margin:20px 0 0 0;text-align:center;">
  {{ __('emails.forgot_password.support') }} <a href="mailto:{{ __('emails.common.support_email') }}" style="color:#21AFE3;text-decoration:none;">{{ __('emails.common.support_email') }}</a>
</p>
@endsection
