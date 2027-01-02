<?php

namespace Autum\Chatbot\Tools\GoogleDrive\Actions;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use NeuronAI\Tools\PropertyType;
use NeuronAI\Tools\Tool;
use NeuronAI\Tools\ToolProperty;
use RuntimeException;

class UploadDriveFile extends Tool
{
    public const MAX_UPLOAD_BYTES = 5 * 1024 * 1024;

    public function __construct(
        protected string $accessToken,
        protected ?string $rootFolderId = null,
        protected bool $allowWriteActions = false,
    ) {
        parent::__construct(
            'upload_drive_file',
            'Upload a text or base64-encoded file into Google Drive (defaults inside configured root_folder_id; requires allow_write_actions = true).',
        );
    }

    protected function properties(): array
    {
        return [
            new ToolProperty(
                name: 'file_name',
                type: PropertyType::STRING,
                description: 'Filename including extension (e.g. resumo-atendimento.txt or relatorio.json).',
                required: true,
            ),
            new ToolProperty(
                name: 'content',
                type: PropertyType::STRING,
                description: 'Plain text or base64-encoded binary content (max 5 MB).',
                required: true,
            ),
            new ToolProperty(
                name: 'mime_type',
                type: PropertyType::STRING,
                description: 'MIME type of the uploaded file (default: text/plain).',
                required: false,
            ),
            new ToolProperty(
                name: 'parent_folder_id',
                type: PropertyType::STRING,
                description: 'Optional destination folder ID (defaults to configured root_folder_id).',
                required: false,
            ),
            new ToolProperty(
                name: 'is_base64',
                type: PropertyType::BOOLEAN,
                description: 'Set true when content is base64-encoded binary data.',
                required: false,
            ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function __invoke(
        string $fileName,
        string $content,
        string $mimeType = 'text/plain',
        ?string $parentFolderId = null,
        bool $isBase64 = false,
    ): array {
        if (! $this->allowWriteActions) {
            throw new RuntimeException('Write actions are disabled for Google Drive. Enable allow_write_actions in tool settings.');
        }

        $cleanName = trim($fileName);
        if ($cleanName === '') {
            throw new RuntimeException('file_name is required.');
        }

        $bytes = $isBase64 ? base64_decode($content, true) : $content;
        if (! is_string($bytes) || strlen($bytes) === 0 || strlen($bytes) > self::MAX_UPLOAD_BYTES) {
            throw new RuntimeException('Upload payload must be valid and between 1 byte and 5 MB.');
        }

        $resolvedMime = trim($mimeType) !== '' ? trim($mimeType) : 'text/plain';
        $parent = is_string($parentFolderId) && trim($parentFolderId) !== ''
            ? trim($parentFolderId)
            : ($this->rootFolderId !== null && trim($this->rootFolderId) !== '' ? trim($this->rootFolderId) : null);

        $metadata = ['name' => $cleanName];
        if ($parent !== null) {
            $metadata['parents'] = [$parent];
        }

        $boundary = 'autum_drive_'.bin2hex(random_bytes(8));
        $multipartBody = "--{$boundary}\r\n"
            ."Content-Type: application/json; charset=UTF-8\r\n\r\n"
            .json_encode($metadata, JSON_UNESCAPED_UNICODE)."\r\n"
            ."--{$boundary}\r\n"
            ."Content-Type: {$resolvedMime}\r\n\r\n"
            .$bytes."\r\n"
            ."--{$boundary}--";

        $response = Http::baseUrl('https://www.googleapis.com')
            ->withToken(trim($this->accessToken))
            ->acceptJson()
            ->timeout(25)
            ->withBody($multipartBody, "multipart/related; boundary={$boundary}")
            ->post('/upload/drive/v3/files?uploadType=multipart&fields=id,name,mimeType,size,webViewLink');

        if ($response->failed()) {
            $message = $response->json('error.message')
                ?: 'Failed to upload file to Google Drive (HTTP '.$response->status().').';
            throw new RuntimeException($message, $response->status());
        }

        return Arr::wrap($response->json());
    }
}
