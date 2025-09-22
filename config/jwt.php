<?php
// Simple JWT helper (HS256)
function generate_jwt($payload, $secret = "supersecretkey", $exp = 3600) {
    $header = json_encode(['typ' => 'JWT', 'alg' => 'HS256']);
    $payload['iat'] = time();
    $payload['exp'] = time() + $exp;

    // Force lowercase email (optional)
    if (isset($payload['email'])) {
        $payload['email'] = strtolower($payload['email']);
    }

    $base64UrlHeader = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($header));
    $base64UrlPayload = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode(json_encode($payload)));

    $signature = hash_hmac('sha256', $base64UrlHeader . "." . $base64UrlPayload, $secret, true);
    $base64UrlSignature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));

    return $base64UrlHeader . "." . $base64UrlPayload . "." . $base64UrlSignature;
}

function validate_jwt($jwt, $secret = "supersecretkey") {
    $parts = explode('.', $jwt);
    if (count($parts) !== 3) return false;

    list($header, $payload, $signature) = $parts;
    $expected = str_replace(['+', '/', '='], ['-', '_', ''],
        base64_encode(hash_hmac('sha256', $header . "." . $payload, $secret, true))
    );

    if (!hash_equals($expected, $signature)) {
        return false; // invalid signature
    }

    $data = json_decode(base64_decode($payload), true);
    if (!$data) return false;

    if (isset($data['exp']) && $data['exp'] < time()) {
        return false; // expired token
    }

    return $data; // valid token payload (contains role, email, user_id, etc.)
}
