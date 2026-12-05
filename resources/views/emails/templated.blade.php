<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $mailSubject }}</title>
</head>
<body style="margin:0;padding:0;background:#F6F1EA;font-family:Georgia,'Times New Roman',serif;color:#1C1B1A;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#F6F1EA;padding:32px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;background:#FFFFFF;border:1px solid rgba(28,27,26,0.08);">
                    <tr>
                        <td style="padding:28px 32px 8px;font-size:22px;letter-spacing:0.18em;text-transform:uppercase;">
                            @if (! empty($brandLogoUrl))
                                <img src="{{ $brandLogoUrl }}" alt="{{ $brandName }}" style="display:block;max-height:40px;max-width:180px;width:auto;height:auto;">
                            @else
                                {{ $brandName }}
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 32px 8px;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.7;color:#3A3835;">
                            {!! nl2br(e($body)) !!}
                        </td>
                    </tr>
                    @if ($button)
                        <tr>
                            <td style="padding:16px 32px 8px;">
                                <a href="{{ $button['url'] }}" style="display:inline-block;background:#8C6D46;color:#FFFFFF;text-decoration:none;padding:12px 22px;font-family:Arial,Helvetica,sans-serif;font-size:13px;letter-spacing:0.12em;text-transform:uppercase;">{{ $button['label'] }}</a>
                            </td>
                        </tr>
                    @endif
                    <tr>
                        <td style="padding:24px 32px 28px;font-family:Arial,Helvetica,sans-serif;font-size:12px;color:#8A857E;">
                            @if ($footerNote)
                                {!! nl2br(e($footerNote)) !!}<br>
                            @endif
                            {{ $brandName }} · {{ config('app.url') }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
