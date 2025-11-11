<?php
session_start();
// Remove remember me token if cookie exists
if (isset($_COOKIE['rememberme'])) {
    $remember_token = $_COOKIE['rememberme'];
    $users_xml = simplexml_load_file(__DIR__.'/xml/users.xml');
    foreach ($users_xml->user as $user) {
        if ((string)$user->remember_token === $remember_token) {
            unset($user->remember_token);
            break;
        }
    }
    $users_xml->asXML(__DIR__.'/xml/users.xml');
    setcookie('rememberme', '', time() - 3600, '');
}
// Unset all session variables
$_SESSION = array();
// Destroy the session
session_destroy();
// Redirect to login page
header('Location: /store/login.php');
exit; 