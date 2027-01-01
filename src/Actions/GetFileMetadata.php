<?php

namespace Autum\Chatbot\Tools\GoogleDrive\Actions;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use NeuronAI\Tools\PropertyType;
use NeuronAI\Tools\Tool;
use NeuronAI\Tools\ToolProperty;
use RuntimeException;

class GetFileMetadata extends Tool
{
    public function __construct(protected string $accessToken)
    {
        parent::__construct(
            'get_file_metadata',
            'Retrieve detailed metadata for a Google Drive file (name, MIME type, size, description, modified time, owners, and web view link) by its File ID.',
        );
    }

    protected function properties(): array
    {
        return [
            new ToolProperty(
                name: 'file_id',
                type: PropertyType::STRING,
                description: 'The unique Google Drive File ID returned by search_files.',
                required: true,
            ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function __invoke(string $fileId): array
    {
        $response = Http::baseUrl('https://www.googleapis.com')
            ->withToken(trim($this->accessToken))
            ->acceptJson()
            ->timeout(15)
            ->get('/drive/v3/files/'.rawurlencode(trim($fileId)), [
                'fields' => 'id,name,mimeType,description,size,createdTime,modifiedTime,webViewLink,owners(displayName,emailAddress)',
            ]);

        if ($response->failed()) {
            $message = $response->json('error.message')
                ?: 'Google Drive file metadata request failed (HTTP '.$response->status().').';

            throw new RuntimeException($message, $response->status());
        }

        return Arr::wrap($response->json());
    }
}
