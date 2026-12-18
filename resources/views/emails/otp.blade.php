<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LuckyPlay Sign-In Code</title>
</head>
<body style="margin: 0; padding: 24px 12px; background-color: #F7F4EF; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif; color: #191316;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width: 560px; margin: 0 auto; background-color: #FFFFFF; border-radius: 20px; overflow: hidden; border: 1px solid #F0D9D5; box-shadow: 0 12px 30px rgba(139, 0, 0, 0.12);">
        <!-- Royal Red Header Banner with Mascot Logo -->
        <tr>
            <td align="center" style="background: linear-gradient(135deg, #720000 0%, #B00018 65%, #D71920 100%); background-color: #8B0000; padding: 28px 24px 22px; border-bottom: 3px solid #D4AF37;">
                <table role="presentation" cellspacing="0" cellpadding="0" border="0">
                    <tr>
                        <td align="center" style="padding-bottom: 10px;">
                            <img src="{{ asset('images/luckyplay_logo.png') }}" alt="LuckyPlay" width="76" height="76" style="display: block; width: 76px; height: 76px; border-radius: 50%; border: 3px solid #F4D77B; object-fit: cover; background-color: #5C0009;">
                        </td>
                    </tr>
                    <tr>
                        <td align="center">
                            <span style="display: inline-block; padding: 4px 12px; border-radius: 999px; background-color: rgba(0, 0, 0, 0.25); border: 1px solid #F4D77B; color: #F4D77B; font-size: 11px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase;">
                                Royal Security Pass
                            </span>
                            <h1 style="margin: 10px 0 4px; font-size: 24px; line-height: 1.2; font-weight: 800; color: #FFFFFF;">
                                Lucky<span style="color: #F4D77B;">Play</span>
                            </h1>
                            <p style="margin: 0; font-size: 12px; color: #F4D77B; font-weight: 600;">
                                Play. Win. Enjoy.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

        <!-- Warm Ivory / White Card Body -->
        <tr>
            <td style="padding: 28px 28px 24px;">
                <p style="margin: 0 0 12px; font-size: 15px; font-weight: 700; color: #191316;">
                    Hello {{ $recipientName }},
                </p>
                <p style="margin: 0 0 22px; font-size: 14px; line-height: 1.6; color: #77717A;">
                    @if (($purpose ?? 'login') === 'login')
                        Use the one-time 6-digit security code below to sign in to your LuckyPlay player account:
                    @else
                        Use the one-time 6-digit security code below to complete your LuckyPlay account registration:
                    @endif
                </p>

                <!-- Gold-Framed OTP Code Vault -->
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin: 0 0 22px;">
                    <tr>
                        <td align="center" style="background-color: #FFF9EB; border: 2px dashed #D4AF37; border-radius: 16px; padding: 20px 16px;">
                            <div style="font-size: 11px; font-weight: 700; letter-spacing: 1.5px; text-transform: uppercase; color: #8B0000; margin-bottom: 8px;">
                                One-Time Passcode
                            </div>
                            <div style="font-size: 36px; line-height: 1.1; font-weight: 900; letter-spacing: 10px; color: #8B0000; font-family: 'Courier New', Courier, monospace;">
                                {{ $otpCode }}
                            </div>
                        </td>
                    </tr>
                </table>

                <p style="margin: 0 0 10px; font-size: 13px; line-height: 1.5; color: #191316;">
                    This code expires in <strong style="color: #C8102E;">{{ $expiryMinutes }} minutes</strong> and allows up to 5 verification attempts.
                </p>
                <p style="margin: 0; font-size: 12px; line-height: 1.5; color: #77717A;">
                    For your account safety, never share this code with anyone, including support staff. If you did not request this email, you may safely ignore it.
                </p>
            </td>
        </tr>

        <!-- Royal Red Footer -->
        <tr>
            <td align="center" style="background-color: #720000; padding: 16px 24px; border-top: 2px solid #D4AF37;">
                <p style="margin: 0 0 4px; font-size: 11px; font-weight: 700; color: #F4D77B;">
                    LuckyPlay Entertainment Platform
                </p>
                <p style="margin: 0; font-size: 11px; line-height: 1.4; color: #F7F4EF;">
                    100% Virtual Coin Entertainment Platform • Strictly No Real-Money Gambling, Deposits, or Cash Withdrawals.
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
