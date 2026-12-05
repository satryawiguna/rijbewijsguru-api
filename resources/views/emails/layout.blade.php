<!DOCTYPE html>
<html lang="nl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{{ $subject ?? 'Rijbewijs Guru' }}</title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600&family=Unbounded:wght@600&display=swap');
@media only screen and (max-width:600px){
  .container{width:100%!important;padding:20px!important;}
  .button{width:100%!important;}
  .content{padding:30px 20px!important;}
}
</style>
</head>
<body style="margin:0;padding:0;background-color:#f7f8fa;font-family:'Inter',Arial,sans-serif;">

  <table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%">
    <tr>
      <td align="center" style="padding:40px 0;background-color:#f7f8fa;">
        <table role="presentation" border="0" cellpadding="0" cellspacing="0" width="600" class="container" style="max-width:600px;background-color:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 4px 12px rgba(0,0,0,0.05);">
          
          <!-- Header -->
          <tr>
            <td align="center" style="background:linear-gradient(90deg,#21AFE3,#06C459);padding:24px;">
              <img src="https://rijbewijsguru.nl/wp-content/uploads/2025/09/11-2.svg" alt="Rijbewijs Guru" width="140" style="display:block;">
            </td>
          </tr>

          <!-- Hero section -->
          <tr>
            <td class="content" style="padding:40px 30px 20px 30px;text-align:center;">
              @yield('hero')
            </td>
          </tr>

          <!-- Main content -->
          <tr>
            <td class="content" style="padding:20px 30px;">
              @yield('content')
            </td>
          </tr>

          <!-- Call-to-action (if provided) -->
          @hasSection('button')
          <tr>
            <td align="center" style="padding:30px;">
              @yield('button')
            </td>
          </tr>
          @endif

          <!-- Divider -->
          <tr>
            <td align="center" style="padding:0 30px;">
              <hr style="border:none;height:1px;background-color:#e5e7eb;margin:0;">
            </td>
          </tr>

          <!-- Additional info (optional) -->
          @hasSection('additional')
          <tr>
            <td class="content" style="padding:30px;">
              @yield('additional')
            </td>
          </tr>
          @endif

          <!-- Footer -->
          <tr>
            <td style="background-color:#f7f8fa;text-align:center;padding:20px;font-size:12px;color:#777777;">
              © {{ date('Y') }} Rijbewijs Guru - Alle rechten voorbehouden<br>
              <a href="https://rijbewijsguru.nl" style="color:#21AFE3;text-decoration:none;">www.rijbewijsguru.nl</a>
            </td>
          </tr>

        </table>
      </td>
    </tr>
  </table>

</body>
</html>
