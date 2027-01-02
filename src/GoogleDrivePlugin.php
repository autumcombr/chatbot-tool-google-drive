<?php

namespace Autum\Chatbot\Tools\GoogleDrive;

use Autum\Chatbot\ToolSdk\AbstractToolPlugin;
use Autum\Chatbot\ToolSdk\Contracts\OAuth2PluginInterface;
use Autum\Chatbot\ToolSdk\Data\CredentialCheckResult;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use NeuronAI\Tools\Toolkits\ToolkitInterface;
use RuntimeException;

class GoogleDrivePlugin extends AbstractToolPlugin implements OAuth2PluginInterface
{
    public function appName(): string
    {
        return 'google_drive';
    }

    public function name(): string
    {
        return 'Google Drive';
    }

    public function description(): string
    {
        return 'Connect Google Drive via OAuth2 as cloud document storage: search files, inspect metadata, read Docs/Sheets/text content, create folders, and upload files.';
    }

    public function version(): string
    {
        return '2.0.0';
    }

    public function categories(): array
    {
        return ['Storage', 'Collaboration', 'Productivity'];
    }

    public function resources(): array
    {
        return [
            'search_files',
            'get_file_metadata',
            'read_drive_file_content',
            'create_drive_folder',
            'upload_drive_file',
        ];
    }

    public function configurationSchema(): array
    {
        return [
            'client_id' => [
                'label' => 'OAuth Client ID',
                'type' => 'string',
                'input_type' => 'text',
                'required' => true,
                'encrypted' => false,
                'placeholder' => '1234567890-xxxx.apps.googleusercontent.com',
                'description' => 'Google Cloud OAuth 2.0 Client ID.',
            ],
            'client_secret' => [
                'label' => 'OAuth Client Secret',
                'type' => 'string',
                'input_type' => 'password',
                'required' => true,
                'encrypted' => true,
                'secret' => true,
                'placeholder' => 'GOCSPX-...',
                'description' => 'Google Cloud OAuth 2.0 Client Secret.',
            ],
            'access_token' => [
                'label' => 'Access Token',
                'type' => 'string',
                'input_type' => 'password',
                'required' => false,
                'encrypted' => true,
                'secret' => true,
                'advanced' => true,
                'placeholder' => 'ya29....',
                'description' => 'Populated automatically after connecting with Google.',
            ],
            'refresh_token' => [
                'label' => 'Refresh Token',
                'type' => 'string',
                'input_type' => 'password',
                'required' => false,
                'encrypted' => true,
                'secret' => true,
                'advanced' => true,
                'placeholder' => '1//...',
                'description' => 'Populated automatically after connecting with Google for offline access.',
            ],
            'root_folder_id' => [
                'label' => 'Root Folder ID (optional isolation)',
                'type' => 'string',
                'input_type' => 'text',
                'required' => false,
                'encrypted' => false,
                'advanced' => true,
                'placeholder' => '1A2B3C4D5E6F7G8H9I',
                'description' => 'Optional Google Drive Folder ID to scope searches, folder creation, and file uploads.',
            ],
            'allow_write_actions' => [
                'label' => 'Allow Storage Write Actions (Upload / Create Folder)',
                'type' => 'boolean',
                'input_type' => 'checkbox',
                'required' => false,
                'encrypted' => false,
                'advanced' => true,
                'default' => false,
                'description' => 'Disabled by default (read-only). Enable to expose create_drive_folder and upload_drive_file.',
            ],
        ];
    }

    public function setupGuide(): ?array
    {
        return [
            'accent' => 'blue',
            'test_enabled' => true,
            'oauth2' => [
                'connect_label_key' => 'connect_google_btn',
                'reconnect_label_key' => 'reconnect_google_btn',
                'redirect_uri_label_key' => 'redirect_uri_label',
                'save_first_hint_key' => 'oauth_save_first_hint',
                'connected_token_field' => 'access_token',
            ],
            'primary_action' => [
                'url' => 'https://console.cloud.google.com/apis/credentials',
                'label_key' => 'open_console_btn',
            ],
            'secondary_action' => [
                'url' => 'https://console.cloud.google.com/apis/library/drive.googleapis.com',
                'label_key' => 'enable_api_badge',
            ],
            'docs_url' => 'https://developers.google.com/workspace/drive/api/quickstart/php',
            'steps' => [
                'step_1',
                'step_2',
                'step_3',
            ],
        ];
    }

    public function iconSvg(): ?string
    {
        return $this->loadSvgFile(__DIR__.'/../resources/icon.svg');
    }

    public function translations(): array
    {
        return $this->loadTranslationsFromDirectory(__DIR__.'/../resources/lang');
    }

    public function oauth2Scopes(): array
    {
        return [
            'https://www.googleapis.com/auth/drive.readonly',
            'https://www.googleapis.com/auth/drive.file',
        ];
    }

    public function buildAuthorizationUrl(
        string $clientId,
        string $redirectUri,
        ?string $state = null,
        ?array $scopes = null,
    ): string {
        $resolvedScopes = $scopes !== null && $scopes !== [] ? $scopes : $this->oauth2Scopes();

        $query = http_build_query(array_filter([
            'client_id' => trim($clientId),
            'redirect_uri' => trim($redirectUri),
            'scope' => implode(' ', $resolvedScopes),
            'state' => $state,
            'response_type' => 'code',
            'access_type' => 'offline',
            'prompt' => 'consent',
        ], fn (?string $value): bool => $value !== null && $value !== ''));

        return 'https://accounts.google.com/o/oauth2/v2/auth?'.$query;
    }

    public function exchangeAuthorizationCode(
        string $code,
        string $clientId,
        string $clientSecret,
        string $redirectUri,
    ): array {
        $response = Http::baseUrl('https://oauth2.googleapis.com')
            ->asForm()
            ->acceptJson()
            ->timeout(15)
            ->post('/token', [
                'code' => trim($code),
                'client_id' => trim($clientId),
                'client_secret' => trim($clientSecret),
                'redirect_uri' => trim($redirectUri),
                'grant_type' => 'authorization_code',
            ]);

        if ($response->failed()) {
            $message = $response->json('error_description')
                ?: $response->json('error')
                ?: 'Failed to exchange Google OAuth2 authorization code (HTTP '.$response->status().').';

            throw new RuntimeException($message, $response->status());
        }

        return Arr::wrap($response->json());
    }

    public function refreshAccessToken(
        string $refreshToken,
        string $clientId,
        string $clientSecret,
    ): array {
        $response = Http::baseUrl('https://oauth2.googleapis.com')
            ->asForm()
            ->acceptJson()
            ->timeout(15)
            ->post('/token', [
                'refresh_token' => trim($refreshToken),
                'client_id' => trim($clientId),
                'client_secret' => trim($clientSecret),
                'grant_type' => 'refresh_token',
            ]);

        if ($response->failed()) {
            $message = $response->json('error_description')
                ?: $response->json('error')
                ?: 'Failed to refresh Google OAuth2 access token (HTTP '.$response->status().').';

            throw new RuntimeException($message, $response->status());
        }

        return Arr::wrap($response->json());
    }

    public function testCredentials(array $credentials): CredentialCheckResult
    {
        $accessToken = is_string($credentials['access_token'] ?? null) ? trim($credentials['access_token']) : '';
        $refreshToken = is_string($credentials['refresh_token'] ?? null) ? trim($credentials['refresh_token']) : '';
        $clientId = is_string($credentials['client_id'] ?? null) ? trim($credentials['client_id']) : '';
        $clientSecret = is_string($credentials['client_secret'] ?? null) ? trim($credentials['client_secret']) : '';

        if ($accessToken === '' && ($refreshToken === '' || $clientId === '' || $clientSecret === '')) {
            return CredentialCheckResult::fail('Connect your Google account via OAuth2 (or provide a valid Access Token) before testing.');
        }

        try {
            if ($accessToken === '') {
                $refreshed = $this->refreshAccessToken($refreshToken, $clientId, $clientSecret);
                $accessToken = (string) ($refreshed['access_token'] ?? '');
            }

            $response = Http::baseUrl('https://www.googleapis.com')
                ->withToken($accessToken)
                ->acceptJson()
                ->timeout(15)
                ->get('/drive/v3/about', [
                    'fields' => 'user(displayName,emailAddress)',
                ]);

            if ($response->status() === 401 && $refreshToken !== '' && $clientId !== '' && $clientSecret !== '') {
                $refreshed = $this->refreshAccessToken($refreshToken, $clientId, $clientSecret);
                $accessToken = (string) ($refreshed['access_token'] ?? '');

                $response = Http::baseUrl('https://www.googleapis.com')
                    ->withToken($accessToken)
                    ->acceptJson()
                    ->timeout(15)
                    ->get('/drive/v3/about', [
                        'fields' => 'user(displayName,emailAddress)',
                    ]);
            }

            if ($response->failed()) {
                $message = $response->json('error.message')
                    ?: 'Failed to authenticate with Google Drive API (HTTP '.$response->status().').';

                return CredentialCheckResult::fail($message);
            }

            $user = $response->json('user') ?? [];
            $email = (string) ($user['emailAddress'] ?? '');
            $displayName = (string) ($user['displayName'] ?? '');
            $sampleItems = array_values(array_filter([$displayName, $email]));

            return CredentialCheckResult::ok([
                'user' => $user,
                'items_count' => count($this->resources()),
                'sample_items' => $sampleItems,
            ]);
        } catch (\Throwable $exception) {
            return CredentialCheckResult::fail($exception->getMessage());
        }
    }

    public function makeNeuronToolkit(array $settings): ?ToolkitInterface
    {
        $accessToken = is_string($settings['access_token'] ?? null) ? trim($settings['access_token']) : '';
        if ($accessToken === '') {
            return null;
        }

        $rootFolderId = is_string($settings['root_folder_id'] ?? null) && trim($settings['root_folder_id']) !== ''
            ? trim($settings['root_folder_id'])
            : null;
        $allowWriteActions = filter_var($settings['allow_write_actions'] ?? false, FILTER_VALIDATE_BOOLEAN);

        return new GoogleDriveToolkit(
            accessToken: $accessToken,
            rootFolderId: $rootFolderId,
            allowWriteActions: $allowWriteActions,
        );
    }
}
