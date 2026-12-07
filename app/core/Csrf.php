<?php

class Csrf
{
    public static function jeton()
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['_csrf'];
    }

    public static function verifier()
    {
        $jeton = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        $attendu = $_SESSION['_csrf'] ?? '';

        if (!is_string($jeton) || $attendu === '' || !hash_equals($attendu, $jeton)) {
            http_response_code(403);
            Flight::json(array('data' => null, 'error' => array('message' => 'Jeton CSRF invalide.')), 403);
            exit;
        }
    }
}
