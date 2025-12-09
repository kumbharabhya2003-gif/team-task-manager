<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php'; // PHPMailer

$filename = 'members.pdf';
if(!file_exists($filename)){
    die("PDF file not found!");
}

$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = 'your_email@gmail.com'; // your Gmail
    $mail->Password = 'your_app_password'; // Gmail App Password
    $mail->SMTPSecure = 'tls';
    $mail->Port = 587;

    $mail->setFrom('your_email@gmail.com', 'Your Company');
    $mail->addAddress('recipient_email@example.com');

    $mail->Subject = 'Members List PDF';
    $mail->Body    = 'Please find attached the latest members list.';
    $mail->addAttachment($filename);

    $mail->send();
    echo 'Email sent successfully!';
} catch (Exception $e) {
    echo "Mailer Error: {$mail->ErrorInfo}";
}
?>
