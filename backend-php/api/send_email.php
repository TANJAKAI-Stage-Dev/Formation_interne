<?php
function sendMailNotification($email, $subject, $message)
{
    // Sécuriser les headers
    $headers = "From: noreply@formation.com\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

    // Empêche l'erreur d'être affichée
    @mail($email, $subject, $message, $headers);

    return true;
}
