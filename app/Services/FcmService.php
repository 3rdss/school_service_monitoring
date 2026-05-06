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
    public function sendToUser(int $userId, string $title, string $body, array $data = []): array
    {
        $tokens = FcmToken::where('user_id', $userId)->pluck('token')->all();

        if (empty($tokens)) {
            Log::info("[FCM] No tokens found for user {$userId}. Skipping send.");

            return ['sent' => 0, 'failed' => 0, 'skipped_reason' => 'no_tokens'];
        }

        return $this->sendToTokens($tokens, $title, $body, $data, $userId);
    }

    /**
     * Send a notification to a list of FCM device tokens.
     *
     * @param  array       $tokens  List of FCM registration tokens.
     * @param  string      $title   Notification title.
     * @param  string      $body    Notification body text.
     * @param  array       $data    Optional key-value data payload.
     * @param  int|null    $userId  User ID for cleanup context (optional).
     * @return array       Summary with 'sent' and 'failed' counts.
     */
    public function sendToTokens(array $tokens, string $title, string $body, array $data = [], ?int $userId = null): array
    {
        $accessToken = $this->getAccessToken();
        $projectId = config('firebase.project_id');
        $url = sprintf(self::FCM_URL, $projectId);

        $client = new Client(['timeout' => 10]);

        $sent = 0;
        $failed = 0;

        foreach ($tokens as $token) {
            $message = [
                'message' => [
                    'token' => $token,
                    'notification' => [
                        'title' => $title,
                        'body' => $body,
                    ],
                ],
            ];

            // Attach optional data payload if provided.
            if (!empty($data)) {
                // FCM v1 data values must all be strings.
                $message['message']['data'] = array_map('strval', $data);
            }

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
                    Log::info("[FCM] Sent to token: " . substr($token, 0, 20) . '...');
                }
            } catch (RequestException $e) {
                $failed++;
                $errorBody = $e->hasResponse()
                    ? $e->getResponse()->getBody()->getContents()
                    : $e->getMessage();

                Log::warning("[FCM] Failed to send to token: " . substr($token, 0, 20) . '...', [
                    'error' => $errorBody,
                ]);

                // Remove invalid/expired tokens from the database.
                if ($this->isTokenInvalid($errorBody)) {
                    FcmToken::where('token', $token)->delete();
                    Log::info("[FCM] Removed invalid token: " . substr($token, 0, 20) . '...');
                }
            }
        }

        Log::info("[FCM] Send summary for user {$userId}: sent={$sent}, failed={$failed}");

        return ['sent' => $sent, 'failed' => $failed];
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
}
