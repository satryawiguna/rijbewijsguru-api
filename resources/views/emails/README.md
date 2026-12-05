# Email Templates

This folder contains all email templates for Rijbewijs Guru, built using a consistent, professional layout system.

## 📁 Files

- **layout.blade.php** - Master email layout (extend this for all new emails)
- **reset-password.blade.php** - Password reset email
- **send-pin.blade.php** - PIN code email
- **two-factor-verification.blade.php** - 2FA verification code
- **two-factor-verification-text.blade.php** - Plain text version of 2FA
- **welcome.blade.php** - Welcome/onboarding email
- **template.html** - Reference design template (HTML only, not for use)

## 🚀 Quick Start

### 1. Create New Email Template

```blade
@extends('emails.layout')

@section('hero')
<h1 style="font-family:'Unbounded',Arial,sans-serif;font-size:26px;color:#21AFE3;margin:0 0 16px;">
  Title 🎉
</h1>
@endsection

@section('content')
<p style="font-size:16px;color:#333333;line-height:1.7;margin:0;text-align:center;">
  Content
</p>
@endsection

@section('button')
<a href="{{ $url }}" class="button" style="...">Click Me</a>
@endsection
```

### 2. Create Mailable Class in `app/Mail/`

See examples in `app/Mail/` folder.

## 📚 Documentation

- **Full Guide**: `/docs/EMAIL_TEMPLATES.md`
- **Quick Reference**: `/docs/EMAIL_QUICK_REFERENCE.md`
- **Migration Summary**: `/docs/EMAIL_MIGRATION_SUMMARY.md`

## 🎨 Design System

- **Colors**: Primary (#21AFE3), Secondary (#06C459)
- **Fonts**: Unbounded (headings), Inter (body)
- **Layout**: 600px centered, responsive
- **Language**: Dutch (nl)

## ✅ All Emails Use This System

Every email extends `layout.blade.php` for consistency.

Need help? Check the existing templates for examples!
