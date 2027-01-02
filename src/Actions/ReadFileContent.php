<?php

namespace Autum\Chatbot\Tools\GoogleDrive\Actions;

use Illuminate\Support\Facades\Http;
use NeuronAI\Tools\PropertyType;
use NeuronAI\Tools\Tool;
use NeuronAI\Tools\ToolProperty;
use RuntimeException;

class ReadFileContent extends Tool
{
    public const MAX_CONTENT_BYTES = 16384;

    public function __construct(protected string $accessToken)
    {
        parent::__construct(
            'read_drive_file_content',
            'Read text content from a Google Drive file (auto-exports Google Docs as plain text and Google Sheets as CSV; truncates safely at 16 KB).',
        );
    }

    protected function properties(): array
    {
        return [
            new ToolProperty(
                name: 'file_id',
                type: PropertyType::STRING,
                description: 'The unique Google Drive File ID to read.',
                required: true,
            ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function __invoke(string $fileId): array
    {
        $cleanId = trim($fileId);
        $client = Http::baseUrl('https://www.googleapis.com')
            ->withToken(trim($this->accessToken))
            ->timeout(20);

        $metaResponse = $client->acceptJson()->get('/drive/v3/files/'.rawurlencode($cleanId), [
            'fields' => 'id,name,mimeType,size,webViewLink',
        ]);

        if ($metaResponse->failed()) {
            $message = $metaResponse->json('error.message')
                ?: 'Failed to inspect Google Drive file metadata (HTTP '.$metaResponse->status().').';
            throw new RuntimeException($message, $metaResponse->status());
        }

        $meta = $metaResponse->json() ?? [];
        $mimeType = (string) ($meta['mimeType'] ?? '');

        if ($mimeType === 'application/vnd.google-apps.document') {
            $downloadResponse = $client->get('/drive/v3/files/'.rawurlencode($cleanId).'/export', [
                'mimeType' => 'text/plain',
            ]);
            $resolvedMime = 'text/plain';
        } elseif ($mimeType === 'application/vnd.google-apps.spreadsheet') {
            $downloadResponse = $client->get('/drive/v3/files/'.rawurlencode($cleanId).'/export', [
                'mimeType' => 'text/csv',
            ]);
            $resolvedMime = 'text/csv';
        } elseif ($mimeType === 'application/vnd.google-apps.presentation') {
            $downloadResponse = $client->get('/drive/v3/files/'.rawurlencode($cleanId).'/export', [
                'mimeType' => 'text/plain',
            ]);
            $resolvedMime = 'text/plain';
        } else {
            $downloadResponse = $client->get('/drive/v3/files/'.rawurlencode($cleanId), [
                'alt' => 'media',
            ]);
            $resolvedMime = $mimeType !== '' ? $mimeType : 'application/octet-stream';
        }

        if ($downloadResponse->failed()) {
            $message = $downloadResponse->json('error.message')
                ?: 'Failed to download Google Drive file content (HTTP '.$downloadResponse->status().').';
            throw new RuntimeException($message, $downloadResponse->status());
        }

        $raw = $downloadResponse->body();
        $size = strlen($raw);
        $truncated = $size > self::MAX_CONTENT_BYTES;
        $content = $truncated ? substr($raw, 0, self::MAX_CONTENT_BYTES) : $raw;

        return [
            'id' => $meta['id'] ?? $cleanId,
            'name' => $meta['name'] ?? null,
            'mimeType' => $resolvedMime,
            'webViewLink' => $meta['webViewLink'] ?? null,
            'size_bytes' => $size,
            'truncated' => $truncated,
            'content' => $content,
        ];
    }
}
