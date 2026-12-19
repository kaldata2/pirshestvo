{{--
    Общият вид на всички писма (като в Uroci.bg): тъмнозелена шапка с логото и златна линия,
    бяло тяло, тъмна долна част с контактите и данните на фирмата. Подредено с таблици и с
    ширина в атрибути, за да изглежда добре и в Outlook. Цветовете са повторени тук, защото
    пощата не вижда site.css; логото е картинка (public/brand/mail-logo.png), защото пощата
    няма шрифта Forum.
--}}
@php
    $green = '#0E1D18';
    $gold = '#D8B26A';
    $font = "'Segoe UI', Roboto, Helvetica, Arial, sans-serif";
    $serif = "Georgia, 'Times New Roman', serif";
    $phone = (string) setting('contact.phone', '');
    $email = (string) setting('contact.email', '');
    $host = (string) parse_url((string) config('app.url'), PHP_URL_HOST);
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" xmlns="http://www.w3.org/1999/xhtml" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <meta name="color-scheme" content="light only">
    <meta name="supported-color-schemes" content="light">
    <title>{{ brand() }}</title>
    <!--[if mso]><xml><o:OfficeDocumentSettings><o:PixelsPerInch>96</o:PixelsPerInch></o:OfficeDocumentSettings></xml><![endif]-->
    <style>
        @media (max-width: 620px) {
            .mail-pad { padding-left: 22px !important; padding-right: 22px !important; }
            .mail-title { font-size: 23px !important; }
        }
    </style>
</head>
<body style="margin:0;padding:0;width:100%;background-color:#F1EDE3;-webkit-text-size-adjust:100%;">
<center style="width:100%;background-color:#F1EDE3;">
    @hasSection('preheader')
        <div style="display:none;max-height:0;overflow:hidden;opacity:0;mso-hide:all;">@yield('preheader')</div>
    @endif
    <table role="presentation" width="100%" align="center" cellpadding="0" cellspacing="0" border="0" bgcolor="#F1EDE3" style="width:100%;background-color:#F1EDE3;">
        <tr>
            <td align="center" style="padding:32px 12px;">
                <!--[if mso]><table role="presentation" width="600" align="center" cellpadding="0" cellspacing="0" border="0"><tr><td><![endif]-->
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" align="center" bgcolor="#FFFFFF" style="width:100%;max-width:600px;margin:0 auto;background-color:#FFFFFF;">
                    {{-- Шапка с логото. --}}
                    <tr>
                        <td align="center" bgcolor="{{ $green }}" style="background-color:{{ $green }};padding:26px 24px 20px;">
                            <a href="{{ config('app.url') }}" style="text-decoration:none;"><img src="{{ asset('brand/mail-logo.png') }}" width="236" height="69" alt="{{ brand() }}" style="display:block;border:0;width:236px;height:69px;font-family:{{ $serif }};font-size:26px;letter-spacing:3px;color:#EFE6D2;"></a>
                        </td>
                    </tr>
                    <tr><td height="3" bgcolor="{{ $gold }}" style="height:3px;line-height:3px;font-size:0;background-color:{{ $gold }};">&nbsp;</td></tr>

                    {{-- Съдържание. --}}
                    <tr>
                        <td class="mail-pad" style="padding:38px 40px 34px;font-family:{{ $font }};font-size:16px;line-height:1.6;color:#33403A;">
                            @hasSection('title')
                                <h1 class="mail-title" style="margin:0;padding:0 0 18px;mso-line-height-rule:exactly;font-family:{{ $serif }};font-size:26px;line-height:1.25;font-weight:normal;color:{{ $green }};">@yield('title')</h1>
                            @endif
                            @yield('content')
                        </td>
                    </tr>

                    {{-- Долна част: контакти и фирма. --}}
                    <tr>
                        <td class="mail-pad" align="center" bgcolor="{{ $green }}" style="background-color:{{ $green }};padding:26px 40px 28px;font-family:{{ $font }};font-size:13px;line-height:1.7;color:#AEBAB1;">
                            <div style="font-family:{{ $serif }};font-size:17px;color:{{ $gold }};padding-bottom:8px;">{{ __('shop.tagline') }}</div>
                            @if ($phone !== '')<a href="tel:{{ preg_replace('/[^+0-9]/', '', $phone) }}" style="color:#EFE6D2;text-decoration:none;">{{ $phone }}</a>@endif
                            @if ($phone !== '' && $email !== '')<span style="color:#5E7268;">&nbsp;|&nbsp;</span>@endif
                            @if ($email !== '')<a href="mailto:{{ $email }}" style="color:#EFE6D2;text-decoration:none;">{{ $email }}</a>@endif
                            <br><a href="{{ config('app.url') }}" style="color:{{ $gold }};text-decoration:none;">{{ $host }}</a>
                            @if (setting('company.name'))
                                <div style="padding-top:10px;font-size:12px;color:#7F9087;">{{ \App\Support\LocalText::name(setting('company.name')) }}@if (setting('company.eik')), {{ __('shop.eik') }} {{ setting('company.eik') }}@endif @if (setting('company.address')), {{ \App\Support\LocalText::name(setting('company.address')) }}@endif</div>
                            @endif
                        </td>
                    </tr>
                </table>
                <!--[if mso]></td></tr></table><![endif]-->
            </td>
        </tr>
    </table>
</center>
</body>
</html>
