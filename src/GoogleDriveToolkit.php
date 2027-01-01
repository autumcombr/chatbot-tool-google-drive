<?php

namespace Autum\Chatbot\Tools\GoogleDrive;

use Autum\Chatbot\Tools\GoogleDrive\Actions\GetFileMetadata;
use Autum\Chatbot\Tools\GoogleDrive\Actions\SearchFiles;
use NeuronAI\Tools\Toolkits\AbstractToolkit;

class GoogleDriveToolkit extends AbstractToolkit
{
    public function __construct(protected string $accessToken) {}

    public function guidelines(): ?string
    {
        return 'Use Google Drive tools to search for documents and files by name with search_files, and call get_file_metadata with a File ID to fetch links, owners, sizes, and modification details.';
    }

    public function provide(): array
    {
        return [
            SearchFiles::make(accessToken: $this->accessToken),
            GetFileMetadata::make(accessToken: $this->accessToken),
        ];
    }
}
