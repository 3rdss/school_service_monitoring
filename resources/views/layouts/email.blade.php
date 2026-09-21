<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>@yield('email_title', 'School Service Monitoring')</title>
    <style type="text/css">
        /* Reset */
        body, table, td, a { -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
        table, td { mso-table-lspace: 0pt; mso-table-rspace: 0pt; }
        img { -ms-interpolation-mode: bicubic; border: 0; height: auto; line-height: 100%; outline: none; text-decoration: none; }

        body {
            background-color: #f0f2f5;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
        }

        .email-wrapper {
            background-color: #f0f2f5;
            padding: 40px 16px;
            width: 100%;
        }

        .email-card {
            background-color: #ffffff;
            border-radius: 8px;
            margin: 0 auto;
            max-width: 580px;
            width: 100%;
        }

        .email-header {
            background-color: #1a5c2a;
            border-radius: 8px 8px 0 0;
            padding: 28px 32px;
            text-align: center;
        }
        .email-header-title {
            color: #ffffff;
            font-size: 17px;
            font-weight: 600;
            letter-spacing: 0.3px;
            margin: 0;
        }

        .email-body {
            padding: 36px 40px 28px 40px;
        }

        .email-heading {
            color: #1a1a1a;
            font-size: 20px;
            font-weight: 700;
            letter-spacing: -0.3px;
            margin: 0 0 16px 0;
        }

        .email-body p {
            color: #444444;
            font-size: 15px;
            line-height: 1.65;
            margin: 0 0 14px 0;
        }
        .email-body p:last-child { margin-bottom: 0; }

        .email-btn-wrap {
            margin: 28px 0;
            text-align: center;
        }
        .email-btn {
            background-color: #1a5c2a;
            border-radius: 5px;
            color: #ffffff !important;
            display: inline-block;
            font-size: 14px;
            font-weight: 600;
            letter-spacing: 0.3px;
            padding: 13px 32px;
            text-decoration: none !important;
        }

        .email-divider {
            border: none;
            border-top: 1px solid #e8e8e8;
            margin: 24px 0;
        }

        .email-footer {
            border-top: 1px solid #e8e8e8;
            padding: 20px 40px 28px 40px;
            text-align: center;
        }
        .email-footer p {
            color: #999999;
            font-size: 12px;
            line-height: 1.5;
            margin: 0 0 4px 0;
        }
        .email-footer p:last-child { margin-bottom: 0; }

        .info-table { border-collapse: collapse; width: 100%; }
        .info-table td { font-size: 14px; padding: 7px 0; vertical-align: top; }
        .info-label { color: #555555; font-weight: 600; padding-right: 14px; white-space: nowrap; width: 140px; }
        .info-value { color: #222222; }

        .reason-block {
            background-color: #fdf6f6;
            border-left: 4px solid #c0392b;
            border-radius: 0 4px 4px 0;
            margin: 16px 0 20px 0;
            padding: 14px 16px;
        }
        .reason-block p { color: #5a1a1a !important; font-size: 14px !important; margin: 0 !important; }

        .notice-block {
            background-color: #f8f9fa;
            border-radius: 4px;
            margin-top: 20px;
            padding: 14px 16px;
        }
        .notice-block p { color: #777777 !important; font-size: 13px !important; margin: 0 !important; }

        .message-block {
            background-color: #f8f9fa;
            border-radius: 4px;
            margin: 10px 0;
            padding: 14px 16px;
        }
        .message-block p { color: #333333 !important; font-size: 14px !important; margin: 0 !important; white-space: pre-wrap; }

        @media only screen and (max-width: 600px) {
            .email-card { border-radius: 0 !important; }
            .email-body { padding: 28px 24px 20px 24px !important; }
            .email-footer { padding: 16px 24px 24px 24px !important; }
            .email-header { padding: 24px 24px !important; }
        }
    </style>
</head>
<body>
@php
    $emailLogoUrl = config('mail.logo_url')
        ?: rtrim(config('app.url'), '/').'/images/school-service-monitoring-logo-web.png';
@endphp
<table border="0" cellpadding="0" cellspacing="0" width="100%">
    <tr>
        <td class="email-wrapper" align="center">
            <table border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width:580px;">
                <tr>
                    <td>
                        <table border="0" cellpadding="0" cellspacing="0" width="100%" class="email-card">

                            {{-- Header --}}
                            <tr>
                                <td class="email-header">
                                    <img
                                        src="{{ $emailLogoUrl }}"
                                        alt="School Service Monitoring Logo"
                                        width="64"
                                        height="64"
                                        style="display:block;margin:0 auto 12px auto;border-radius:12px;"
                                    />
                                    <p class="email-header-title">School Service Monitoring</p>
                                </td>
                            </tr>

                            {{-- Body --}}
                            <tr>
                                <td class="email-body">
                                    @yield('email_body')
                                </td>
                            </tr>

                            {{-- Footer --}}
                            <tr>
                                <td class="email-footer">
                                    <p>&copy; {{ date('Y') }} School Service Monitoring. All rights reserved.</p>
                                    <p>This is an automated system message. Please do not reply to this email.</p>
                                </td>
                            </tr>

                        </table>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
