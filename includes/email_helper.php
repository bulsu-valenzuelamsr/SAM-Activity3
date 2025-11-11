<?php
require_once __DIR__ . '/../config.php';

function sendEmail($to, $subject, $body, $isHTML = true) {
    if (!EMAIL_ENABLED) {
        error_log("Email disabled (demo mode): To: $to | Subject: $subject");
        return true;
    }
    
    try {
        require_once __DIR__ . '/../vendor/autoload.php';
        
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'markstevienv24@gmail.com';
        $mail->Password = 'onke bflk kbhh qdfe';
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        
        $mail->setFrom('markstevienv24@gmail.com', 'Cafe Joy');
        $mail->addAddress($to);
        $mail->isHTML($isHTML);
        $mail->Subject = $subject;
        $mail->Body = $body;
        
        return $mail->send();
    } catch (Exception $e) {
        error_log('Email error: ' . $e->getMessage());
        return false;
    }
}

function sendVerificationEmail($email, $username, $verification_link) {
    $subject = 'Verify Your Cafe Joy Account';
    $body = "<h2>Welcome to Cafe Joy!</h2>
             <p>Hi $username,</p>
             <p>Click to verify: <a href='$verification_link'>$verification_link</a></p>";
    return sendEmail($email, $subject, $body);
}
?>
