<?php

namespace Autum\Chatbot\Tools\GoogleDrive\Actions;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use NeuronAI\Tools\PropertyType;
use NeuronAI\Tools\Tool;
use NeuronAI\Tools\ToolProperty;
use RuntimeException;

class SearchFiles extends Tool
{
    public function __construct(
        protected string $accessToken,
        protected ?string $rootFolderId = null,
    ) {
        parent::__construct(
            'search_files',
            'Search for files in Google Drive by name and return their IDs, names, MIME types, modified timestamps, and web links.',
        );
    }

    protected function properties(): array
    {
        return [
            new ToolProperty(
                name: 'search_term',
                type: PropertyType::STRING,
                description: 'The search term to match against file names in Google Drive.',
                required: true,
            ),
            new ToolProperty(
                name: 'page_size',
                type: PropertyType::INTEGER,
                description: 'Maximum number of files to return (1 to 100). Defaults to 20.',
                required: false,
            ),
            new ToolProperty(
                name: 'page_token',
                type: PropertyType::STRING,
                description: 'Optional pagination token returned from a previous search_files call.',
                required: false,
            ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function __invoke(string $searchTerm, int $pageSize = 20, ?string $pageToken = null): array
    {
        $escapedTerm = str_replace(['\\', "'"], ['\\\\', "\\'"], trim($searchTerm));

        $clauses = [
            "name contains '{$escapedTerm}'",
            "mimeType != 'application/vnd.google-apps.folder'",
            'trashed = false',
        ];
        if (is_string($this->rootFolderId) && trim($this->rootFolderId) !== '') {
            $escapedFolder = str_replace(['\\', "'"], ['\\\\', "\\'"], trim($this->rootFolderId));
            $clauses[] = "'{$escapedFolder}' in parents";
        }

        $query = array_filter([
            'q' => implode(' and ', $clauses),
            'fields' => 'nextPageToken,files(id,name,mimeType,size,modifiedTime,webViewLink)',
            'orderBy' => 'modifiedTime desc,name asc',
            'pageSize' => max(1, min($pageSize, 100)),
            'pageToken' => $pageToken !== null && trim($pageToken) !== '' ? trim($pageToken) : null,
        ], fn ($value): bool => $value !== null);

        $response = Http::baseUrl('https://www.googleapis.com')
            ->withToken(trim($this->accessToken))
            ->acceptJson()
            ->timeout(15)
            ->get('/drive/v3/files', $query);

        if ($response->failed()) {
            $message = $response->json('error.message')
                ?: 'Google Drive search request failed (HTTP '.$response->status().').';

            throw new RuntimeException($message, $response->status());
        }

        return Arr::wrap($response->json());
    }
}
