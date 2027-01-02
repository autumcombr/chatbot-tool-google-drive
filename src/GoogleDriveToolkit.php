<?php

namespace Autum\Chatbot\Tools\GoogleDrive;

use Autum\Chatbot\Tools\GoogleDrive\Actions\CreateDriveFolder;
use Autum\Chatbot\Tools\GoogleDrive\Actions\GetFileMetadata;
use Autum\Chatbot\Tools\GoogleDrive\Actions\ReadFileContent;
use Autum\Chatbot\Tools\GoogleDrive\Actions\SearchFiles;
use Autum\Chatbot\Tools\GoogleDrive\Actions\UploadDriveFile;
use NeuronAI\Tools\Toolkits\AbstractToolkit;

class GoogleDriveToolkit extends AbstractToolkit
{
    public function __construct(
        protected string $accessToken,
        protected ?string $rootFolderId = null,
        protected bool $allowWriteActions = false,
    ) {}

    public function guidelines(): ?string
    {
        $base = "Use Google Drive tools to search documents with 'search_files', inspect metadata/links with 'get_file_metadata', and read text/Docs/Sheets content with 'read_drive_file_content'.";

        if ($this->allowWriteActions) {
            return $base." Write storage actions ('create_drive_folder', 'upload_drive_file') are enabled.";
        }

        return $base.' Write actions are disabled (read-only mode).';
    }

    public function provide(): array
    {
        $tools = [
            SearchFiles::make(accessToken: $this->accessToken, rootFolderId: $this->rootFolderId),
            GetFileMetadata::make(accessToken: $this->accessToken),
            ReadFileContent::make(accessToken: $this->accessToken),
        ];

        if ($this->allowWriteActions) {
            $tools[] = CreateDriveFolder::make(
                accessToken: $this->accessToken,
                rootFolderId: $this->rootFolderId,
                allowWriteActions: true,
            );
            $tools[] = UploadDriveFile::make(
                accessToken: $this->accessToken,
                rootFolderId: $this->rootFolderId,
                allowWriteActions: true,
            );
        }

        return $tools;
    }
}
