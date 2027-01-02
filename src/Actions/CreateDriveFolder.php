<?php

namespace Autum\Chatbot\Tools\GoogleDrive\Actions;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use NeuronAI\Tools\PropertyType;
use NeuronAI\Tools\Tool;
use NeuronAI\Tools\ToolProperty;
use RuntimeException;

class CreateDriveFolder extends Tool
{
    public function __construct(
        protected string $accessToken,
        protected ?string $rootFolderId = null,
        protected bool $allowWriteActions = false,
    ) {
        parent::__construct(
            'create_drive_folder',
            'Create a new folder in Google Drive (defaults inside configured root_folder_id; requires allow_write_actions = true).',
        );
    }

    protected function properties(): array
    {
        return [
            new ToolProperty(
                name: 'folder_name',
                type: PropertyType::STRING,
                description: 'Name of the folder to create in Google Drive.',
                required: true,
            ),
            new ToolProperty(
                name: 'parent_folder_id',
                type: PropertyType::STRING,
                description: 'Optional parent folder ID (defaults to configured root_folder_id when omitted).',
                required: false,
            ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function __invoke(string $folderName, ?string $parentFolderId = null): array
    {
        if (! $this->allowWriteActions) {
            throw new RuntimeException('Write actions are disabled for Google Drive. Enable allow_write_actions in tool settings.');
        }

        $cleanName = trim($folderName);
        if ($cleanName === '') {
            throw new RuntimeException('folder_name is required.');
        }

        $parent = is_string($parentFolderId) && trim($parentFolderId) !== ''
            ? trim($parentFolderId)
            : ($this->rootFolderId !== null && trim($this->rootFolderId) !== '' ? trim($this->rootFolderId) : null);

        $payload = [
            'name' => $cleanName,
            'mimeType' => 'application/vnd.google-apps.folder',
        ];
        if ($parent !== null) {
            $payload['parents'] = [$parent];
        }

        $response = Http::baseUrl('https://www.googleapis.com')
            ->withToken(trim($this->accessToken))
            ->acceptJson()
            ->timeout(15)
            ->post('/drive/v3/files?fields=id,name,mimeType,webViewLink', $payload);

        if ($response->failed()) {
            $message = $response->json('error.message')
                ?: 'Failed to create Google Drive folder (HTTP '.$response->status().').';
            throw new RuntimeException($message, $response->status());
        }

        return Arr::wrap($response->json());
    }
}
