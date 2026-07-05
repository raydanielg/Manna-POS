<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Reset — {{ $appName }}</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f5f7;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f5f7;min-height:100vh;">
        <tr>
            <td align="center" style="padding:32px 16px;">
                <table role="presentation" width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%;background-color:#ffffff;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,0.06);overflow:hidden;">

                    <!-- Header -->
                    <tr>
                        <td style="background:linear-gradient(135deg,#2563eb 0%,#1d4ed8 100%);padding:32px 40px;text-align:center;">
                            <h1 style="margin:0;color:#ffffff;font-size:22px;font-weight:700;letter-spacing:-0.3px;">{{ $appName }}</h1>
                            <p style="margin:6px 0 0;color:#bfdbfe;font-size:13px;font-weight:500;">Password Reset Request</p>
                        </td>
                    </tr>

                    <!-- Body -->
                    <tr>
                        <td style="padding:36px 40px 20px;">
                            <h2 style="margin:0 0 8px;color:#1e293b;font-size:18px;font-weight:700;">Hello, {{ $userName }}</h2>
                            <p style="margin:0 0 16px;color:#64748b;font-size:14px;line-height:1.6;">
                                We received a request to reset the password for your {{ $appName }} account associated with
                                <strong style="color:#334155;">{{ $email }}</strong>. Click the button below to choose a new password.
                            </p>

                            <!-- CTA Button -->
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:24px 0;">
                                <tr>
                                    <td align="center">
                                        <a href="{{ $resetUrl }}" target="_blank" style="display:inline-block;background-color:#2563eb;color:#ffffff;font-size:15px;font-weight:600;text-decoration:none;padding:14px 40px;border-radius:8px;letter-spacing:0.2px;">
                                            Reset My Password
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0 0 12px;color:#94a3b8;font-size:13px;line-height:1.6;">
                                If the button doesn't work, copy and paste this link into your browser:
                            </p>
                            <p style="margin:0 0 24px;background-color:#f1f5f9;border-radius:6px;padding:10px 14px;color:#2563eb;font-size:12px;word-break:break-all;font-family:monospace;">
                                {{ $resetUrl }}
                            </p>

                            <p style="margin:0 0 8px;color:#94a3b8;font-size:13px;line-height:1.6;">
                                <strong style="color:#64748b;">This link will expire in {{ $minutes }} minutes.</strong>
                            </p>

                            <p style="margin:0;color:#94a3b8;font-size:13px;line-height:1.6;">
                                If you did not request a password reset, you can safely ignore this email. Your password will remain unchanged.
                            </p>
                        </td>
                    </tr>

                    <!-- Divider -->
                    <tr>
                        <td style="padding:0 40px;">
                            <hr style="border:none;border-top:1px solid #e2e8f0;margin:0;">
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="padding:24px 40px 32px;text-align:center;">
                            <p style="margin:0 0 4px;color:#cbd5e1;font-size:12px;">This is an automated message — please do not reply.</p>
                            <p style="margin:0;color:#cbd5e1;font-size:12px;">&copy; {{ date('Y') }} {{ $appName }}. All rights reserved.</p>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>
