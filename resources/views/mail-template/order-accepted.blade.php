<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="dark">
    <title>Order Confirmed - LANY</title>
</head>
<body style="margin: 0; padding: 0; background-color: #111114; color: #f0f0f2; font-family: Arial, Helvetica, sans-serif;">
    @php
        $maskedIdentity = strlen($registration->identity_number) > 4
            ? str_repeat('*', strlen($registration->identity_number) - 4) . substr($registration->identity_number, -4)
            : $registration->identity_number;
        $money = fn (int $amount): string => 'Rp ' . number_format($amount, 0, ',', '.');
    @endphp
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #111114; margin: 0; padding: 32px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width: 620px; background-color: #18181c; border: 1px solid #2a2a30;">
                    <tr>
                        <td style="height: 5px; background-color: #4caf88; font-size: 0; line-height: 0;">&nbsp;</td>
                    </tr>
                    <tr>
                        <td style="padding: 34px 40px 28px; border-bottom: 1px solid #2a2a30;">
                            <p style="margin: 0 0 10px; color: #e8c46a; font-size: 12px; font-weight: bold; letter-spacing: 3px; text-transform: uppercase;">
                                LANY / LIVE IN JAKARTA
                            </p>
                            <h1 style="margin: 0; color: #f0f0f2; font-size: 30px; line-height: 1.15; font-weight: 700;">
                                a beautiful blur:<br>
                                <span style="color: #e8c46a;">the world tour</span>
                            </h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 38px 40px 12px;">
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td width="48" valign="middle" style="width: 48px; padding: 0 14px 0 0;">
                                        <table role="presentation" width="42" height="42" cellpadding="0" cellspacing="0" border="0" style="width: 42px; height: 42px; border: 1px solid #4caf88; border-radius: 50%;">
                                            <tr>
                                                <td width="42" height="42" valign="middle" align="center" style="width: 42px; height: 42px; color: #4caf88; font-size: 24px; line-height: 42px; text-align: center;">&#10003;</td>
                                            </tr>
                                        </table>
                                    </td>
                                    <td valign="middle">
                                        <p style="margin: 0 0 6px; color: #4caf88; font-size: 12px; line-height: 16px; font-weight: bold; letter-spacing: 1.5px; text-transform: uppercase;">
                                            Order accepted &amp; confirmed
                                        </p>
                                        <h2 style="margin: 0; color: #f0f0f2; font-size: 24px; line-height: 30px;">
                                            Your tickets are approved, {{ $user_name }}!
                                        </h2>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 18px 40px 26px;">
                            <p style="margin: 0; color: #9494a0; font-size: 15px; line-height: 1.7;">
                                Great news — our admin team has reviewed and accepted Order <strong style="color: #f0f0f2;">#{{ $registration->id }}</strong>. Your ticket status is now <strong style="color: #4caf88;">Accepted</strong>. Present this confirmation and your matching ID at the venue gate.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 0 40px 24px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #1e1e23; border: 1px solid #35353d;">
                                <tr>
                                    <td style="padding: 20px 22px 8px; color: #5a5a68; font-size: 11px; font-weight: bold; letter-spacing: 1.5px; text-transform: uppercase;">
                                        Confirmed ticket summary
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding: 5px 22px 20px;">
                                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                            <tr>
                                                <td style="padding: 7px 0; color: #9494a0; font-size: 14px;">Order ID</td>
                                                <td align="right" style="padding: 7px 0; color: #f0f0f2; font-size: 14px; font-weight: bold;">#{{ $registration->id }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 7px 0; color: #9494a0; font-size: 14px;">Status</td>
                                                <td align="right" style="padding: 7px 0; color: #4caf88; font-size: 14px; font-weight: bold;">Accepted</td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 7px 0; color: #9494a0; font-size: 14px;">Ticket category</td>
                                                <td align="right" style="padding: 7px 0 7px 16px; color: #f0f0f2; font-size: 14px; font-weight: bold;">{{ $registration->tierLabel() }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 7px 0; color: #9494a0; font-size: 14px;">Quantity</td>
                                                <td align="right" style="padding: 7px 0; color: #f0f0f2; font-size: 14px; font-weight: bold;">{{ $registration->ticket_quantity }} ticket(s)</td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 7px 0; color: #9494a0; font-size: 14px;">Payment method</td>
                                                <td align="right" style="padding: 7px 0 7px 16px; color: #f0f0f2; font-size: 14px; font-weight: bold;">{{ $registration->paymentLabel() }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 7px 0; color: #9494a0; font-size: 14px;">KTP / Passport</td>
                                                <td align="right" style="padding: 7px 0 7px 16px; color: #f0f0f2; font-size: 14px;">{{ $maskedIdentity }}</td>
                                            </tr>
                                            <tr>
                                                <td colspan="2" style="padding: 12px 0 0; border-top: 1px solid #35353d; color: #9494a0; font-size: 14px;">Total paid</td>
                                            </tr>
                                            <tr>
                                                <td colspan="2" style="padding: 4px 0 0; color: #e8c46a; font-size: 22px; font-weight: bold;">{{ $money($registration->total) }}</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 20px 40px 28px; border-top: 1px solid #2a2a30; color: #5a5a68; font-size: 12px; line-height: 1.6;">
                            Event: 14 November 2026 &bull; Beach City International Stadium, Jakarta<br>
                            LANY &mdash; a beautiful blur: the world tour
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
