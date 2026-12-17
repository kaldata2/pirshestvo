{{--
    Бутон, който изглежда еднакво навсякъде: в Outlook за Windows се рисува като VML
    (там CSS фон и отстъпи на връзка не работят), другаде е обикновена връзка с фон.
    Разстоянието над и под бутона е в клетка, защото Outlook не уважава margin на таблица.
--}}
@php($w = max(200, mb_strlen($label) * 10 + 64))
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td style="padding:26px 0 10px;">
<!--[if mso]>
<v:roundrect xmlns:v="urn:schemas-microsoft-com:vml" xmlns:w="urn:schemas-microsoft-com:office:word" href="{{ $url }}" style="height:50px;v-text-anchor:middle;width:{{ $w }}px;" arcsize="16%" stroke="f" fillcolor="#D8B26A">
<w:anchorlock/>
<center style="color:#1A1408;font-family:Arial,sans-serif;font-size:16px;font-weight:bold;">{{ $label }}</center>
</v:roundrect>
<![endif]-->
<!--[if !mso]><!-- --><a href="{{ $url }}" style="display:inline-block;background-color:#D8B26A;border-radius:8px;padding:15px 30px;font-family:'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:16px;font-weight:bold;line-height:20px;color:#1A1408;text-decoration:none;mso-hide:all;">{{ $label }}</a><!--<![endif]-->
</td></tr></table>
