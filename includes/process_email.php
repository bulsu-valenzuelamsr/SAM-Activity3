<?php
require_once __DIR__ . '/send_verification_mail.php';

// Get email data file path from command line argument
$email_file = $argv[1] ?? null;
if (!$email_file || !file_exists($email_file)) {
    exit(1);
}

// Read email data
$email_data = json_decode(file_get_contents($email_file), true);
if (!$email_data) {
    unlink($email_file);
    exit(1);
}

// Create HTML email body
$htmlBody = '
<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e0e0e0; border-radius: 8px;">
    <div style="text-align: center; margin-bottom: 20px;">
        <h1 style="color: #6f4e37; margin: 0;">Cafe Joy</h1>
        <p style="color: #666; margin: 10px 0;">Order Confirmation</p>
    </div>
    
    <div style="background-color: #f9f9f9; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
        <p style="margin: 0;">Thank you for your order! Here\'s your order summary:</p>
    </div>
    
    <table style="width: 100%; border-collapse: collapse; margin-bottom: 20px;">
        <tr style="background-color: #f5f5f5;">
            <th style="padding: 10px; text-align: left; border-bottom: 1px solid #ddd;">Item</th>
            <th style="padding: 10px; text-align: right; border-bottom: 1px solid #ddd;">Quantity</th>
            <th style="padding: 10px; text-align: right; border-bottom: 1px solid #ddd;">Price</th>
        </tr>';

foreach ($email_data['items'] as $item) {
    $htmlBody .= '
        <tr>
            <td style="padding: 10px; border-bottom: 1px solid #eee;">' . htmlspecialchars($item['name']) . '</td>
            <td style="padding: 10px; text-align: right; border-bottom: 1px solid #eee;">' . $item['qty'] . '</td>
            <td style="padding: 10px; text-align: right; border-bottom: 1px solid #eee;">₱' . number_format($item['subtotal'], 2) . '</td>
        </tr>';
}

$htmlBody .= '
        <tr>
            <td colspan="2" style="padding: 10px; text-align: right; font-weight: bold;">Total:</td>
            <td style="padding: 10px; text-align: right; font-weight: bold;">₱' . number_format($email_data['total'], 2) . '</td>
        </tr>
    </table>
    
    <div style="text-align: center; color: #666; font-size: 14px; margin-top: 20px;">
        <p>We appreciate your support!</p>
        <p>Cafe Joy</p>
    </div>
</div>';

// Send email
$mail_sent = sendCustomMail(
    $email_data['to'],
    $email_data['username'],
    $email_data['subject'],
    $htmlBody
);

// Clean up
unlink($email_file);

// Exit with appropriate status
exit($mail_sent ? 0 : 1); 