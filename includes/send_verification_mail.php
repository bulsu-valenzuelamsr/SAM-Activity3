<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';

// Set your Gmail credentials here
const GMAIL_ADDRESS = 'markstevienv24@gmail.com';
const GMAIL_APP_PASSWORD = 'onke bflk kbhh qdfe';
const FROM_NAME = 'Cafejoy Admin';

function sendVerificationMail($to, $username, $verification_link) {
    $mail = new PHPMailer(true);
    try {
        //Server settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = GMAIL_ADDRESS;
        $mail->Password   = GMAIL_APP_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        //Recipients
        $mail->setFrom(GMAIL_ADDRESS, FROM_NAME);
        $mail->addAddress($to, $username);

        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Verify your email address';
        $mail->Body    = "Hi $username,<br><br>Please verify your email by clicking the link below:<br><a href='$verification_link'>$verification_link</a><br><br>Thank you!";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('Mailer Error (Verification): ' . $mail->ErrorInfo);
        return false;
    }
}

function sendCustomMail($to, $username, $subject, $body) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = GMAIL_ADDRESS;
        $mail->Password   = GMAIL_APP_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->setFrom(GMAIL_ADDRESS, FROM_NAME);
        $mail->addAddress($to, $username);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('Mailer Error (Custom): ' . $mail->ErrorInfo);
        return false;
    }
} 