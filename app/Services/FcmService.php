<?php

namespace App\Services;

use App\Models\FcmToken;
use Google\Auth\Credentials\ServiceAccountCredentials;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Log;

/**
 * FCM HTTP v1 Sending Service.
 *
 * Sends push notifications to registered devices via
 * the Firebase Cloud Messaging v1 API.
 *
 * Usage:
 *   app(FcmService::class)->sendToUser($userId, 'Title', 'Body');
 */
class FcmService
{
    /**
     * FCM v1 API endpoint template.
     */
    private const FCM_URL = 'https://fcm.googleapis.com/v1/projects/%s/messages:send';

    /**
     * Required OAuth2 scope for FCM.
     */
    private const FCM_SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    /**
     * Cached OAuth2 access token.
     */
    private ?string $accessToken = null;

    /**
     * Send a notification to all registered devices of a given user.
     *
     * @param  int    $userId  Target user ID.
     * @param  string $title   Notification title.
     * @param  string $body    Notification body text.
     * @param  array  $data    Optional key-value data payload.
     * @return array  Summary with 'sent' and 'failed' counts.
     */
    public function sendToUser(int $userId, string $title, string $body, array $data = [], bool $deleteInvalidTokens = true): array
    {
        $tokenRecords = FcmToken::where('user_id', $userId)->get();

        if ($tokenRecords->isEmpty()) {
            $this->debugLog("[FCM] No tokens found for user {$userId}. Skipping send.");

            return ['sent' => 0, 'failed' => 0, 'skipped_reason' => 'no_tokens'];
        }

        return $this->sendToTokenRecords($tokenRecords, $title, $body, $data, $userId, $deleteInvalidTokens);
    }

    /**
     * Send a notification to a list of FCM device tokens.
     *
     * @param  array       $tokens  List of FCM registration tokens.
     * @param  string      $title   Notification title.
     * @param  string      $body    Notification body text.
     * @param  array       $data    Optional key-value data payload.
     * @param  int|null    $userId  User ID for cleanup context (optional).
     * @param  bool        $deleteInvalidTokens  Remove permanently invalid tokens after send failures.
     * @return array       Summary with 'sent' and 'failed' counts.
     */
    public function sendToTokens(array $tokens, string $title, string $body, array $data = [], ?int $userId = null, bool $deleteInvalidTokens = true): array
    {
        $accessToken = $this->getAccessToken();
        $projectId = config('firebase.project_id');
        $url = sprintf(self::FCM_URL, $projectId);

        $client = new Client(['timeout' => 10]);

        $sent = 0;
        $failed = 0;

        foreach ($tokens as $token) {
            $message = $this->buildMessagePayload($token, $title, $body, $data);

            try {
                $response = $client->post($url, [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $accessToken,
                        'Content-Type' => 'application/json',
                    ],
                    'json' => $message,
                ]);

                if ($response->getStatusCode() === 200) {
                    $sent++;
                    $this->debugLog("[FCM] Sent to token: " . substr($token, 0, 20) . '...');
                }
            } catch (RequestException $e) {
                $failed++;
                $errorBody = $e->hasResponse()
                    ? $e->getResponse()->getBody()->getContents()
                    : $e->getMessage();

                Log::warning("[FCM] Failed to send to token: " . substr($token, 0, 20) . '...', [
                    'error' => $errorBody,
                ]);

                // Remove invalid/expired tokens from the database unless a diagnostics command opts out.
                if ($deleteInvalidTokens && $this->isTokenInvalid($errorBody)) {
                    FcmToken::where('token', $token)->delete();
                    $this->debugLog("[FCM] Removed invalid token: " . substr($token, 0, 20) . '...');
                } elseif (!$deleteInvalidTokens && $this->isTokenInvalid($errorBody)) {
                    $this->debugLog("[FCM] Invalid token detected but cleanup was disabled for this diagnostic send: " . substr($token, 0, 20) . '...');
                }
            }
        }

        $this->debugLog("[FCM] Send summary for user {$userId}: sent={$sent}, failed={$failed}");

        return ['sent' => $sent, 'failed' => $failed];
    }

    /**
     * Send to token model rows and return safe per-token diagnostics.
     *
     * @param  iterable<FcmToken> $tokenRecords
     * @return array{sent:int,failed:int,details:array<int,array<string,mixed>>}
     */
    public function sendToTokenRecords(iterable $tokenRecords, string $title, string $body, array $data = [], ?int $userId = null, bool $deleteInvalidTokens = true): array
    {
        $accessToken = $this->getAccessToken();
        $projectId = config('firebase.project_id');
        $url = sprintf(self::FCM_URL, $projectId);

        $client = new Client(['timeout' => 10]);

        $sent = 0;
        $failed = 0;
        $details = [];

        foreach ($tokenRecords as $tokenRecord) {
            $token = (string) $tokenRecord->token;
            $detail = [
                'token_id' => $tokenRecord->id,
                'token_preview' => substr($token, 0, 20) . '...',
                'token_hash' => substr(hash('sha256', $token), 0, 12),
                'sent' => false,
                'failed' => false,
                'invalid' => false,
                'error_summary' => null,
            ];

            $message = $this->buildMessagePayload(
                $token,
                $title,
                $body,
                $data,
                $tokenRecord->device_type
            );

            try {
                $response = $client->post($url, [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $accessToken,
                        'Content-Type' => 'application/json',
                    ],
                    'json' => $message,
                ]);

                if ($response->getStatusCode() === 200) {
                    $sent++;
                    $detail['sent'] = true;
                    $this->debugLog("[FCM] Sent to token: " . substr($token, 0, 20) . '...');
                }
            } catch (RequestException $e) {
                $failed++;
                $errorBody = $e->hasResponse()
                    ? $e->getResponse()->getBody()->getContents()
                    : $e->getMessage();

                $isInvalid = $this->isTokenInvalid($errorBody);

                $detail['failed'] = true;
                $detail['invalid'] = $isInvalid;
                $detail['error_summary'] = $this->summarizeFcmError($errorBody);

                Log::warning("[FCM] Failed to send to token: " . substr($token, 0, 20) . '...', [
                    'error' => $errorBody,
                ]);

                if ($deleteInvalidTokens && $isInvalid) {
                    FcmToken::whereKey($tokenRecord->id)->delete();
                    $this->debugLog("[FCM] Removed invalid token: " . substr($token, 0, 20) . '...');
                } elseif (!$deleteInvalidTokens && $isInvalid) {
                    $this->debugLog("[FCM] Invalid token detected but cleanup was disabled for this diagnostic send: " . substr($token, 0, 20) . '...');
                }
            }

            $details[] = $detail;
        }

        $this->debugLog("[FCM] Send summary for user {$userId}: sent={$sent}, failed={$failed}");

        return ['sent' => $sent, 'failed' => $failed, 'details' => $details];
    }

    private function debugLog(string $message, array $context = []): void
    {
        if (config('app.debug')) {
            Log::info($message, $context);
        }
    }

    /**
     * Get a valid OAuth2 access token for the FCM v1 API.
     *
     * Uses the Firebase service account JSON credentials.
     *
     * @return string
     * @throws \RuntimeException If credentials file is missing or invalid.
     */
    private function getAccessToken(): string
    {
        if ($this->accessToken !== null) {
            return $this->accessToken;
        }

        $credentialsPath = config('firebase.credentials_path');

        if (!file_exists($credentialsPath)) {
            throw new \RuntimeException(
                "[FCM] Service account file not found at: {$credentialsPath}"
            );
        }

        $credentials = new ServiceAccountCredentials(
            self::FCM_SCOPE,
            json_decode(file_get_contents($credentialsPath), true)
        );

        $token = $credentials->fetchAuthToken();

        if (empty($token['access_token'])) {
            throw new \RuntimeException('[FCM] Failed to obtain OAuth2 access token.');
        }

        $this->accessToken = $token['access_token'];

        return $this->accessToken;
    }

    private function buildMessagePayload(
        string $token,
        string $title,
        string $body,
        array $data = [],
        ?string $deviceType = null
    ): array {
        $message = [
            'message' => [
                'token' => $token,
                'data' => $this->stringDataPayload($title, $body, $data),
            ],
        ];

        if (!$this->isWebTokenDeviceType($deviceType)) {
            $message['message']['notification'] = [
                'title' => $title,
                'body' => $body,
            ];
        }

        return $message;
    }

    private function stringDataPayload(string $title, string $body, array $data = []): array
    {
        return array_map('strval', array_merge($data, [
            'notification_title' => $title,
            'notification_body' => $body,
        ]));
    }

    private function isWebTokenDeviceType(?string $deviceType): bool
    {
        $normalizedDeviceType = strtolower(trim((string) $deviceType));

        return $normalizedDeviceType === 'web'
            || str_starts_with($normalizedDeviceType, 'web:');
    }

    /**
     * Check if an FCM error response indicates the token is permanently invalid.
     *
     * @param  string $errorBody  Raw error response body from FCM.
     * @return bool
     */
    private function isTokenInvalid(string $errorBody): bool
    {
        $invalidIndicators = [
            'UNREGISTERED',
            'INVALID_ARGUMENT',
            'registration-token-not-registered',
            'invalid-registration-token',
        ];

        foreach ($invalidIndicators as $indicator) {
            if (stripos($errorBody, $indicator) !== false) {
                return true;
            }
        }

        return false;
    }

    private function summarizeFcmError(string $errorBody): string
    {
        $decoded = json_decode($errorBody, true);

        if (is_array($decoded)) {
            $message = data_get($decoded, 'error.message');
            $status = data_get($decoded, 'error.status');
            $errorCode = data_get($decoded, 'error.details.0.errorCode');

            return collect([$message, $status, $errorCode])
                ->filter()
                ->unique()
                ->implode(' | ') ?: 'FCM request failed';
        }

        return str($errorBody)->limit(160)->toString();
    }
}
