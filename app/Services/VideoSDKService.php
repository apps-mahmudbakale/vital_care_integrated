<?php

namespace App\Services;

use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Http;

class VideoSDKService
{
    private string $apiKey;
    private string $secret;
    private string $apiBase = 'https://api.videosdk.live/v2';

    public function __construct()
    {
        $this->apiKey = config('services.videosdk.api_key');
        $this->secret = config('services.videosdk.secret');
    }

    /**
     * Token for server-side API calls (create room, etc.)
     */
    public function generateApiToken(int $expiresInSeconds = 3600): string
    {
        $payload = [
            'apikey'      => $this->apiKey,
            'permissions' => ['allow_join', 'allow_mod'],
            'version'     => 2,
            'roles'       => ['crawler'],
            'iat'         => time(),
            'exp'         => time() + $expiresInSeconds,
        ];

        return JWT::encode($payload, $this->secret, 'HS256');
    }

    /**
     * Token for client-side meeting join (participant).
     */
    public function generateToken(int $expiresInSeconds = 86400): string
    {
        $payload = [
            'apikey'      => $this->apiKey,
            'permissions' => ['allow_join', 'allow_mod'],
            'version'     => 2,
            'roles'       => ['rtc'],
            'iat'         => time(),
            'exp'         => time() + $expiresInSeconds,
        ];

        return JWT::encode($payload, $this->secret, 'HS256');
    }

    public function createMeeting(): ?string
    {
        $token = $this->generateApiToken();

        $response = Http::withHeaders([
                'Authorization' => $token,
                'Content-Type'  => 'application/json',
            ])->post("{$this->apiBase}/rooms");

        if ($response->successful()) {
            return $response->json('roomId');
        }

        \Log::error('VideoSDK createMeeting failed', [
            'status' => $response->status(),
            'body'   => $response->body(),
        ]);

        return null;
    }

    /**
     * Start cloud recording for a meeting.
     */
    public function startRecording(string $meetingId, ?string $webhookUrl = null): bool
    {
        $token = $this->generateApiToken();

        $payload = [
            'roomId' => $meetingId,
        ];

        if ($webhookUrl) {
            $payload['webhookUrl'] = $webhookUrl;
        }

        $response = Http::withHeaders([
                'Authorization' => $token,
                'Content-Type'  => 'application/json',
            ])->post("{$this->apiBase}/recordings/start", $payload);

        if (!$response->successful()) {
            \Log::error('VideoSDK startRecording failed', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);
        }

        return $response->successful();
    }

    /**
     * Stop cloud recording for a meeting.
     */
    public function stopRecording(string $meetingId): bool
    {
        $token = $this->generateApiToken();

        $response = Http::withHeaders([
                'Authorization' => $token,
                'Content-Type'  => 'application/json',
            ])->post("{$this->apiBase}/recordings/end", [
                'roomId' => $meetingId,
            ]);

        if (!$response->successful()) {
            \Log::error('VideoSDK stopRecording failed', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);
        }

        return $response->successful();
    }
}
