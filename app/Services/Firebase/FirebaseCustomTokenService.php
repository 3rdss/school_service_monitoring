<?php

namespace App\Services\Firebase;

use RuntimeException;

class FirebaseCustomTokenService
{
    public function createToken(string $uid, array $claims = []): string
    {
        $credentials = $this->getCredentials();

        $now = time();

        $header = [
            'alg' => 'RS256',
            'typ' => 'JWT',
        ];

        $payload = [
            'iss' => $credentials['client_email'],
            'sub' => $credentials['client_email'],
            'aud' => 'https://identitytoolkit.googleapis.com/google.identity.identitytoolkit.v1.IdentityToolkit',
            'iat' => $now,
            'exp' => $now + 3600,
            'uid' => $uid,
            'claims' => $claims,
        ];

        $encodedHeader = $this->base64UrlEncode(json_encode($header, JSON_UNESCAPED_SLASHES));
        $encodedPayload = $this->base64UrlEncode(json_encode($payload, JSON_UNESCAPED_SLASHES));

        $unsignedToken = $encodedHeader . '.' . $encodedPayload;

        $privateKey = $credentials['private_key'] ?? null;

        if (!$privateKey) {
            throw new RuntimeException('Firebase private key is missing.');
        }

        $signature = '';

        $result = openssl_sign($unsignedToken, $signature, $privateKey, OPENSSL_ALGO_SHA256);

        if (!$result) {
            throw new RuntimeException('Failed to sign Firebase custom token.');
        }

        return $unsignedToken . '.' . $this->base64UrlEncode($signature);
    }

    private function getCredentials(): array
    {
        $path = config('firebase.credentials_path');

        if (!$path || !file_exists($path)) {
            throw new RuntimeException('Firebase credentials file was not found.');
        }

        $decoded = json_decode(file_get_contents($path), true);

        if (!is_array($decoded)) {
            throw new RuntimeException('Firebase credentials file is invalid.');
        }

        if (empty($decoded['client_email'])) {
            throw new RuntimeException('Firebase credentials client_email is missing.');
        }

        return $decoded;
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}