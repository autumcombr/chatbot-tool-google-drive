<?php

namespace Autum\Chatbot\Tools\GoogleDrive;

use Autum\Chatbot\ToolSdk\ToolRegistry;
use Illuminate\Support\ServiceProvider;

class GoogleDriveServiceProvider extends ServiceProvider
{
    public function boot(ToolRegistry $registry): void
    {
        $registry->register(new GoogleDrivePlugin);
    }
}
