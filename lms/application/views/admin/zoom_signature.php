<?php

function generateZoomSignature($sdkKey, $sdkSecret, $mn, $role = 1)
{
    $iat = time() - 30;
    $exp = $iat + (2 * 60 * 60);

    $payload = [
        'sdkKey' => $sdkKey,
        'mn' => $mn,
        'role' => $role,
        'iat' => $iat,
        'exp' => $exp,
        'tokenExp' => $exp
    ];

    $header = ['alg' => 'HS256', 'typ' => 'JWT'];

    $base64Header = rtrim(strtr(base64_encode(json_encode($header)), '+/', '-_'), '=');
    $base64Payload = rtrim(strtr(base64_encode(json_encode($payload)), '+/', '-_'), '=');

    $signature = hash_hmac('sha256', $base64Header.".".$base64Payload, $sdkSecret, true);
    $base64Signature = rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');

    echo $base64Header.".".$base64Payload.".".$base64Signature;
}
?>
