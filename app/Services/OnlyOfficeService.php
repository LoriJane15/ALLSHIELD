<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class OnlyOfficeService
{
    public function isEnabled(): bool
    {
        return (bool) config('onlyoffice.enabled', false)
            && $this->documentServerUrl() !== ''
            && $this->jwtSecret() !== '';
    }

    public function documentServerUrl(): string
    {
        return rtrim((string) config('onlyoffice.document_server_url', ''), '/');
    }

    public function internalAppUrl(): string
    {
        $configured = rtrim((string) config('onlyoffice.internal_app_url', ''), '/');

        return $configured !== '' ? $configured : rtrim((string) config('app.url', ''), '/');
    }

    public function jwtSecret(): string
    {
        return (string) config('onlyoffice.jwt_secret', '');
    }

    /**
     * Rewrite an app-generated URL so the ONLYOFFICE container can reach Laravel
     * using ONLYOFFICE_INTERNAL_APP_URL instead of localhost.
     */
    public function toInternalUrl(string $url): string
    {
        $appBase = rtrim((string) config('app.url', ''), '/');
        $internalBase = $this->internalAppUrl();

        if ($appBase !== '' && str_starts_with($url, $appBase)) {
            return $internalBase.substr($url, strlen($appBase));
        }

        $parsed = parse_url($url);
        if (! is_array($parsed) || ! isset($parsed['path'])) {
            return $url;
        }

        $suffix = $parsed['path'].(isset($parsed['query']) ? '?'.$parsed['query'] : '');

        return $internalBase.$suffix;
    }

    /**
     * Build a signed ONLYOFFICE Docs Editor configuration array.
     *
     * @return array<string, mixed>
     */
    public function buildEditorConfig(
        string $documentKey,
        string $title,
        string $fileUrl,
        string $callbackUrl,
        User $user,
        bool $canEdit,
    ): array {
        $config = [
            'documentType' => 'word',
            'type' => 'desktop',
            'document' => [
                'fileType' => 'docx',
                'key' => $documentKey,
                'title' => $title,
                'url' => $fileUrl,
                'permissions' => [
                    'edit' => $canEdit,
                    'download' => true,
                    'print' => true,
                    'review' => false,
                    'comment' => false,
                ],
            ],
            'editorConfig' => [
                'mode' => $canEdit ? 'edit' : 'view',
                'lang' => 'en',
                'callbackUrl' => $callbackUrl,
                'user' => [
                    'id' => (string) $user->id,
                    'name' => (string) $user->name,
                ],
                'customization' => [
                    'autosave' => true,
                    'forcesave' => true,
                    'compactHeader' => false,
                    'feedback' => false,
                    'help' => false,
                ],
            ],
        ];

        $config['token'] = $this->signJwt($config);

        return $config;
    }

    /**
     * Sign a short-lived token for ONLYOFFICE container-to-Laravel file fetch requests.
     */
    public function createFileAccessToken(int $enrollmentId, string $documentKey, int $ttlSeconds = 3600): string
    {
        return $this->signJwt([
            'sub' => 'onlyoffice-file',
            'enrollment_id' => $enrollmentId,
            'key' => $documentKey,
            'iat' => time(),
            'exp' => time() + $ttlSeconds,
        ]);
    }

    /** @return array<string, mixed>|null */
    public function verifyFileAccessToken(?string $token, int $expectedEnrollmentId): ?array
    {
        if (! is_string($token) || $token === '') {
            return null;
        }

        $payload = $this->verifyJwt($token);
        if (! is_array($payload)) {
            return null;
        }

        if (($payload['sub'] ?? null) !== 'onlyoffice-file'
            || (int) ($payload['enrollment_id'] ?? 0) !== $expectedEnrollmentId
            || (int) ($payload['exp'] ?? 0) < time()) {
            return null;
        }

        return $payload;
    }

    /**
     * Sign a short-lived token for generic scoped ONLYOFFICE draft file access.
     */
    public function createScopedFileAccessToken(string $scope, int $entityId, string $documentKey, int $ttlSeconds = 3600, ?int $revisionId = null): string
    {
        return $this->signJwt([
            'sub' => 'onlyoffice-scoped-file',
            'scope' => $scope,
            'entity_id' => $entityId,
            'key' => $documentKey,
            ...($revisionId === null ? [] : ['revision_id' => $revisionId]),
            'iat' => time(),
            'exp' => time() + $ttlSeconds,
        ]);
    }

    /** @return array<string, mixed>|null */
    public function verifyScopedFileAccessToken(?string $token, string $expectedScope, int $expectedEntityId): ?array
    {
        if (! is_string($token) || $token === '') {
            return null;
        }

        $payload = $this->verifyJwt($token);
        if (! is_array($payload)) {
            return null;
        }

        if (($payload['sub'] ?? null) !== 'onlyoffice-scoped-file'
            || ($payload['scope'] ?? null) !== $expectedScope
            || (int) ($payload['entity_id'] ?? 0) !== $expectedEntityId
            || (int) ($payload['exp'] ?? 0) < time()) {
            return null;
        }

        return $payload;
    }

    /**
     * Sign a short-lived token for ONLYOFFICE ConvertService to fetch ephemeral HTML.
     */
    public function createConvertSourceToken(string $tokenId, int $ttlSeconds = 120): string
    {
        return $this->signJwt([
            'sub' => 'onlyoffice-convert-source',
            'token_id' => $tokenId,
            'iat' => time(),
            'exp' => time() + $ttlSeconds,
        ]);
    }

    public function verifyConvertSourceToken(?string $token, string $expectedTokenId): bool
    {
        if (! is_string($token) || $token === '') {
            return false;
        }

        $payload = $this->verifyJwt($token);

        return is_array($payload)
            && ($payload['sub'] ?? null) === 'onlyoffice-convert-source'
            && ($payload['token_id'] ?? null) === $expectedTokenId
            && (int) ($payload['exp'] ?? 0) >= time();
    }

    /**
     * Start or poll an asynchronous HTML -> DOCX conversion via ONLYOFFICE
     * ConvertService (non-blocking, safe on single-threaded PHP dev servers).
     *
     * @return array{endConvert: bool, fileUrl: ?string, percent: int}
     */
    public function convertHtmlUrlAsync(string $sourceUrl, string $key, string $title = 'draft.html'): array
    {
        $payload = [
            'async' => true,
            'filetype' => 'html',
            'key' => $key,
            'outputtype' => 'docx',
            'title' => $title,
            'url' => $sourceUrl,
        ];
        $payload['token'] = $this->signJwt($payload);

        $response = Http::timeout((int) config('onlyoffice.callback_timeout', 15))
            ->acceptJson()
            ->withHeaders([
                (string) config('onlyoffice.jwt_header', 'Authorization') => 'Bearer '.$payload['token'],
            ])
            ->post($this->documentServerUrl().'/ConvertService.ashx', $payload);

        if (! $response->successful()) {
            throw new RuntimeException('ONLYOFFICE conversion request failed (HTTP '.$response->status().').');
        }

        $json = $response->json();
        if (! is_array($json)) {
            throw new RuntimeException('ONLYOFFICE conversion returned an unexpected response.');
        }

        if (isset($json['error'])) {
            throw new RuntimeException('ONLYOFFICE conversion error code: '.$json['error']);
        }

        return [
            'endConvert' => (bool) ($json['endConvert'] ?? false),
            'fileUrl' => is_string($json['fileUrl'] ?? null) ? $json['fileUrl'] : null,
            'percent' => (int) ($json['percent'] ?? 0),
        ];
    }

    /**
     * Convert an HTML document served at $sourceUrl into a .docx binary using
     * ONLYOFFICE Docs' built-in Conversion Service.
     */
    public function convertHtmlUrlToDocx(string $sourceUrl, string $key, string $title = 'draft.html'): string
    {
        $payload = [
            'async' => false,
            'filetype' => 'html',
            'key' => $key,
            'outputtype' => 'docx',
            'title' => $title,
            'url' => $sourceUrl,
        ];
        $payload['token'] = $this->signJwt($payload);

        $response = Http::timeout((int) config('onlyoffice.callback_timeout', 15) * 2)
            ->acceptJson()
            ->withHeaders([
                (string) config('onlyoffice.jwt_header', 'Authorization') => 'Bearer '.$payload['token'],
            ])
            ->post($this->documentServerUrl().'/ConvertService.ashx', $payload);

        if (! $response->successful()) {
            throw new RuntimeException('ONLYOFFICE conversion request failed (HTTP '.$response->status().').');
        }

        $json = $response->json();
        if (! is_array($json)) {
            throw new RuntimeException('ONLYOFFICE conversion returned an unexpected response.');
        }

        if (isset($json['error'])) {
            throw new RuntimeException('ONLYOFFICE conversion error code: '.$json['error']);
        }

        $fileUrl = $json['fileUrl'] ?? null;
        if (! is_string($fileUrl) || $fileUrl === '') {
            throw new RuntimeException('ONLYOFFICE conversion did not return a fileUrl.');
        }

        return $this->fetchEditedDocument($fileUrl);
    }

    /**
     * Verify and extract the ONLYOFFICE callback payload from either the
     * Authorization header JWT or body `token` JWT.
     *
     * @return array<string, mixed>|null
     */
    public function verifyCallbackRequest(Request $request): ?array
    {
        $body = $request->json()->all();
        if (! is_array($body)) {
            return null;
        }

        $token = null;
        if (is_string($body['token'] ?? null) && $body['token'] !== '') {
            $token = $body['token'];
        } else {
            $headerName = (string) config('onlyoffice.jwt_header', 'Authorization');
            $header = (string) $request->header($headerName, '');
            if (str_starts_with($header, 'Bearer ')) {
                $token = trim(substr($header, 7));
            }
        }

        if (! is_string($token) || $token === '') {
            return null;
        }

        $decoded = $this->verifyJwt($token);
        if (! is_array($decoded)) {
            return null;
        }

        // ONLYOFFICE wraps header JWT claims inside a top-level `payload` object.
        if (isset($decoded['payload']) && is_array($decoded['payload'])) {
            return $decoded['payload'];
        }

        return $decoded;
    }

    /**
     * Download the edited .docx from ONLYOFFICE Document Server while ensuring
     * the URL belongs to the configured ONLYOFFICE host (SSRF protection).
     */
    public function fetchEditedDocument(string $downloadUrl, bool $allowRedirects = true): string
    {
        $configured = parse_url($this->documentServerUrl());
        $target = parse_url($downloadUrl);

        if (! is_array($configured) || ! is_array($target)
            || ($target['host'] ?? null) !== ($configured['host'] ?? null)
            || ($target['port'] ?? null) !== ($configured['port'] ?? null)
            || ! in_array($target['scheme'] ?? '', ['http', 'https'], true)) {
            throw new RuntimeException('Rejected ONLYOFFICE download URL with unexpected host.');
        }

        $response = Http::timeout((int) config('onlyoffice.callback_timeout', 15))
            ->withOptions(['allow_redirects' => $allowRedirects])
            ->get($downloadUrl);

        if (! $response->successful()) {
            throw new RuntimeException('Failed to fetch edited .docx from ONLYOFFICE (HTTP '.$response->status().').');
        }

        return $response->body();
    }

    /** @param array<string, mixed> $payload */
    public function signJwt(array $payload): string
    {
        $secret = $this->jwtSecret();
        if ($secret === '') {
            throw new RuntimeException('ONLYOFFICE_JWT_SECRET is not configured.');
        }

        $header = $this->base64UrlEncode((string) json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $body = $this->base64UrlEncode((string) json_encode($payload, JSON_UNESCAPED_SLASHES));
        $signature = $this->base64UrlEncode(hash_hmac('sha256', $header.'.'.$body, $secret, true));

        return $header.'.'.$body.'.'.$signature;
    }

    /** @return array<string, mixed>|null */
    public function verifyJwt(string $token): ?array
    {
        $secret = $this->jwtSecret();
        if ($secret === '') {
            return null;
        }

        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        [$headerB64, $bodyB64, $signatureB64] = $parts;
        $header = json_decode($this->base64UrlDecode($headerB64), true);
        if (! is_array($header) || ($header['alg'] ?? null) !== 'HS256') {
            return null;
        }

        $expected = $this->base64UrlEncode(hash_hmac('sha256', $headerB64.'.'.$bodyB64, $secret, true));
        if (! hash_equals($expected, $signatureB64)) {
            return null;
        }

        $payload = json_decode($this->base64UrlDecode($bodyB64), true);

        return is_array($payload) ? $payload : null;
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        return (string) base64_decode(strtr($data, '-_', '+/'));
    }
}
