<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>LuckyPlay Verification Code</title>
</head>
<body style="font-family: Arial, sans-serif; background-color: #0f172a; color: #f8fafc; padding: 32px;">
    <div style="max-width: 520px; margin: 0 auto; background: #1e293b; border-radius: 16px; padding: 32px; border: 1px solid #334155;">
        <h2 style="margin-top: 0; color: #fbbf24;">LuckyPlay Verification Code</h2>
        <p>Hello {{ $recipientName }},</p>
        <p>Use the 6-digit verification code below to verify your email address on LuckyPlay:</p>
        <div style="font-size: 32px; font-weight: bold; letter-spacing: 8px; text-align: center; background: #0f172a; color: #34d399; padding: 16px; border-radius: 12px; margin: 24px 0;">
            {{ $otpCode }}
        </div>
        <p style="color: #cbd5e1; font-size: 14px;">
            This code expires in <strong>{{ $expiryMinutes }} minutes</strong> and allows up to 5 attempts.
            Never share this code with anyone.
        </p>
        <hr style="border-color: #334155; margin: 24px 0;">
        <p style="color: #94a3b8; font-size: 12px;">
            LuckyPlay is a 100% Free-to-Play Virtual Coin entertainment platform with no real-money gambling, deposits, or withdrawals.
        </p>
    </div>
</body>
</html>
