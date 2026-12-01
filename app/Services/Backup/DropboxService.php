<?php

namespace App\Services\Backup;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/** Dropbox HTTP API. Scopes: files.content.write (backup) and files.content.read (download). */
class DropboxService
{
    private const API = 'https://api.dropboxapi.com';
    private const CONTENT = 'https://content.dropboxapi.com';
    private const CHUNK = 8 * 1024 * 1024;      // multiple of 4 MB
    private const HASH_BLOCK = 4 * 1024 * 1024; // fixed by Dropbox
    private const TRIES = 4;

    private ?string $accessToken = null;

    /** Milliseconds before the first retry. */
    public int $retryDelay = 1000;

    public function __construct(private BackupSettings $settings)
    {
    }

    /** Page where the Dropbox owner presses "Allow" and gets a code. */
    public function authorizeUrl(): string
    {
        return 'https://www.dropbox.com/oauth2/authorize?' . http_build_query([
            'client_id' => $this->settings->get('dropbox_app_key'),
            'response_type' => 'code',
            'token_access_type' => 'offline',
        ]);
    }

    /** Exchange the code for a refresh token. */
    public function refreshTokenFromCode(string $code): string
    {
        // a code works only once, so this is not retried
        $response = Http::asForm()->timeout(60)->post(self::API . '/oauth2/token', [
            'grant_type' => 'authorization_code',
            'code' => trim($code),
            'client_id' => $this->settings->get('dropbox_app_key'),
            'client_secret' => $this->settings->secret('dropbox_app_secret'),
        ]);
        $token = $response->json('refresh_token');
        if (!$response->successful() || !$token) {
            throw new \RuntimeException($this->describe('Connect', $response));
        }

        return $token;
    }

    /** Cancels the access at Dropbox: the refresh token stops working too. */
    public function revoke(): void
    {
        $response = Http::withToken($this->token())->withBody('null', 'application/json')->timeout(60)
            ->post(self::API . '/2/auth/token/revoke');
        $this->accessToken = null;
        if (!$response->successful()) {
            throw new \RuntimeException($this->describe('Disconnect', $response));
        }
    }

    /** Uploads the file and verifies size + checksum. Returns the path in Dropbox. */
    public function upload(string $file, string $path): string
    {
        $size = filesize($file);
        $handle = fopen($file, 'rb');
        if (!$handle) {
            throw new \RuntimeException('Cannot open the backup file for upload.');
        }

        try {
            $sessionId = $this->content('/2/files/upload_session/start', ['close' => false], '')->json('session_id');
            if (!$sessionId) {
                throw new \RuntimeException('Dropbox did not start the upload session.');
            }

            $offset = 0;
            while ($offset < $size) {
                $chunk = stream_get_contents($handle, self::CHUNK);
                if ($chunk === false || $chunk === '') {
                    throw new \RuntimeException('Cannot read the backup file during upload.');
                }
                $next = $offset + strlen($chunk);
                $this->content('/2/files/upload_session/append_v2', [
                    'cursor' => ['session_id' => $sessionId, 'offset' => $offset],
                    'close' => false,
                ], $chunk, $next);
                $offset = $next;
            }

            $meta = $this->content('/2/files/upload_session/finish', [
                'cursor' => ['session_id' => $sessionId, 'offset' => $size],
                'commit' => ['path' => $path, 'mode' => 'overwrite', 'autorename' => false, 'mute' => true],
            ], '')->json();
        } finally {
            fclose($handle);
        }

        if ((int) ($meta['size'] ?? -1) !== $size || ($meta['content_hash'] ?? '') !== $this->contentHash($file)) {
            throw new \RuntimeException('The uploaded file does not match the local backup (size or checksum).');
        }

        return $meta['path_display'] ?? $path;
    }

    /** True when the file is gone (deleted now or already missing). */
    public function delete(string $path): bool
    {
        $response = $this->send(fn () => Http::withToken($this->token())->timeout(60)
            ->post(self::API . '/2/files/delete_v2', ['path' => $path]));

        if ($response->successful() || str_contains((string) $response->json('error_summary'), 'path_lookup/not_found')) {
            return true;
        }

        throw new \RuntimeException($this->describe('Delete', $response));
    }

    /** Direct link to the file, valid for 4 hours. Needs the scope files.content.read. */
    public function temporaryLink(string $path): string
    {
        $response = $this->send(fn () => Http::withToken($this->token())->timeout(60)
            ->post(self::API . '/2/files/get_temporary_link', ['path' => $path]));
        $summary = (string) $response->json('error_summary');

        if (str_contains($summary, 'missing_scope')) {
            throw new \RuntimeException('Dropbox does not allow downloads yet. Enable files.content.read in the Dropbox app, then disconnect and connect Dropbox again.');
        }
        if (str_contains($summary, 'path/not_found')) {
            throw new \RuntimeException('This backup file no longer exists in Dropbox.');
        }
        $link = $response->json('link');
        if (!$response->successful() || !$link) {
            throw new \RuntimeException($this->describe('Download', $response));
        }

        return $link;
    }

    /** Uploads and deletes a tiny file, so the keys and the write permission are both checked. */
    public function test(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'dbx');
        file_put_contents($file, 'connection test ' . now());

        try {
            $this->delete($this->upload($file, $this->settings->folder() . '/connection-test-' . uniqid() . '.txt'));
        } finally {
            @unlink($file);
        }
    }

    /** https://www.dropbox.com/developers/reference/content-hash */
    public function contentHash(string $file): string
    {
        $handle = fopen($file, 'rb');
        $hashes = '';
        while (!feof($handle)) {
            $block = stream_get_contents($handle, self::HASH_BLOCK);
            if ($block === false || $block === '') {
                break;
            }
            $hashes .= hash('sha256', $block, true);
        }
        fclose($handle);

        return hash('sha256', $hashes);
    }

    private function token(): string
    {
        if ($this->accessToken) {
            return $this->accessToken;
        }

        $response = $this->send(fn () => Http::asForm()->timeout(60)->post(self::API . '/oauth2/token', [
            'grant_type' => 'refresh_token',
            'refresh_token' => $this->settings->secret('dropbox_refresh_token'),
            'client_id' => $this->settings->get('dropbox_app_key'),
            'client_secret' => $this->settings->secret('dropbox_app_secret'),
        ]));
        $token = $response->json('access_token');
        if (!$response->successful() || !$token) {
            throw new \RuntimeException($this->describe('Login', $response));
        }

        return $this->accessToken = $token;
    }

    /** $acceptOffset: a retried append whose first try had already reached Dropbox is fine. */
    private function content(string $endpoint, array $arg, string $body, ?int $acceptOffset = null): Response
    {
        $response = $this->send(fn () => Http::withToken($this->token())
            ->withHeaders(['Dropbox-API-Arg' => json_encode($arg)])
            ->withBody($body, 'application/octet-stream')
            ->timeout(300)
            ->post(self::CONTENT . $endpoint));

        if ($response->successful()) {
            return $response;
        }

        if ($acceptOffset !== null && $response->status() === 409 && str_contains((string) $response->json('error_summary'), 'incorrect_offset')) {
            $correct = $response->json('error.correct_offset') ?? $response->json('error.lookup_failed.correct_offset');
            if ((int) $correct === $acceptOffset) {
                return $response;
            }
        }

        throw new \RuntimeException($this->describe('Upload', $response));
    }

    /** Retries network problems, rate limits and Dropbox server errors. */
    private function send(callable $request): Response
    {
        for ($try = 1; ; $try++) {
            try {
                $response = $request();
                if ($try >= self::TRIES || !($response->status() === 429 || $response->serverError())) {
                    return $response;
                }
                $wait = min(60, (int) $response->header('Retry-After')) * 1000;
            } catch (ConnectionException $e) {
                if ($try >= self::TRIES) {
                    throw new \RuntimeException('Cannot reach Dropbox. Please check the internet connection of the server.');
                }
                $wait = 0;
            }
            usleep(max($wait, $this->retryDelay * $try) * 1000);
        }
    }

    /** Short reason only: never the request, which carries the keys. */
    private function describe(string $action, Response $response): string
    {
        $reason = $response->json('error_summary') ?? $response->json('error_description') ?? $response->json('error');
        if (!is_string($reason)) {
            $reason = 'no details';
        }

        return "Dropbox {$action} failed (HTTP {$response->status()}): " . mb_substr($reason, 0, 200);
    }
}
