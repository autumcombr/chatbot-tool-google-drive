# Autum Chatbot Tool — Google Drive

Pacote oficial de integração com o **Google Drive** via **OAuth 2.0** para o **Autum Chatbot**, permitindo que agentes de IA busquem arquivos e consultem metadados de documentos com segurança.

| Metadado | Valor |
| --- | --- |
| **Pacote Composer** | `autum/chatbot-tool-google-drive` |
| **App Name** | `google_drive` |
| **Versão** | `2.0.0` |
| **Namespace** | `Autum\Chatbot\Tools\GoogleDrive\` |
| **Capacidades** | OAuth 2.0 Provider · NeuronAI Toolkit · Teste de Credenciais · UI Guiada Declarativa |
| **Auto-Discovery** | `GoogleDriveServiceProvider` |
| **Licença** | MIT |

---

## Visão Geral

O `autum/chatbot-tool-google-drive` encapsula todo o fluxo OAuth 2.0 do Google (`OAuth2PluginInterface`) e as operações de leitura da **Google Drive API v3** em um pacote Composer independente, incluindo exibição da Redirect URI copiável, botão de conexão OAuth2, renovação automática via `refresh_token`, ícone SVG, guia em 3 passos e traduções em `pt_BR`, `en` e `es`.

---

## Capacidades

- **OAuth 2.0 (`OAuth2PluginInterface`):**
  - Escopo padrão mínimo: `https://www.googleapis.com/auth/drive.readonly`
  - Geração de URL de autorização com `access_type=offline&prompt=consent`
  - Troca de `code` por `access_token` + `refresh_token`
  - Renovação de `access_token` expirado via `refreshAccessToken()`
- **Actions NeuronAI (`GoogleDriveToolkit`):**
  - `search_files` — busca arquivos por nome (ignorando pastas e lixeira) com paginação e escape seguro de query.
  - `get_file_metadata` — retorna metadados detalhados de um arquivo (`name`, `mimeType`, `size`, `modifiedTime`, `owners`, `webViewLink`).
- **Teste real de credenciais:** valida o token em `GET /drive/v3/about?fields=user(displayName,emailAddress)` (com tentativa automática de refresh se retornar `401`) e exibe a conta Google conectada.

---

## Requisitos

- PHP `>= 8.2`
- Laravel `11.x` ou `12.x` (`illuminate/http`, `illuminate/support`)
- `autum/chatbot-tool-sdk` `^0.1.1`
- Projeto no Google Cloud com **Google Drive API** ativada e credenciais **OAuth 2.0 (Aplicativo da Web)**.

---

## Instalação

### 1. Instalar via Composer

```bash
composer require autum/chatbot-tool-google-drive
```

### 2. Sincronizar o catálogo de Tools no Autum Chatbot

```bash
php artisan tools:sync --app=google_drive
```

O `GoogleDriveServiceProvider` é descoberto automaticamente pelo Laravel e registra o `GoogleDrivePlugin` no `ToolRegistry`.

---

## Configuração (Schema)

| Campo | Tipo | Obrigatório | Criptografado | Seção na UI | Descrição |
| --- | --- | --- | --- | --- | --- |
| `client_id` | `string` (`text`) | Sim | Não | Principal | Client ID do aplicativo OAuth 2.0 no Google Cloud. |
| `client_secret` | `string` (`password`) | Sim | Sim | Principal | Client Secret do aplicativo OAuth 2.0. |
| `access_token` | `string` (`password`) | Não | Sim | Avançado | Preenchido automaticamente após autorização OAuth2. |
| `refresh_token` | `string` (`password`) | Não | Sim | Avançado | Preenchido automaticamente para renovação offline. |

---

## Uso & Actions

### Fluxo OAuth2 e validação via plugin

```php
/** @var \Autum\Chatbot\Tools\GoogleDrive\GoogleDrivePlugin $plugin */
$plugin = app(\Autum\Chatbot\ToolSdk\ToolRegistry::class)->find('google_drive');

$authUrl = $plugin->buildAuthorizationUrl(
    clientId: '123456.apps.googleusercontent.com',
    redirectUri: 'https://chatbot.autum.com.br/tools/google_drive/oauth2-callback',
    state: 'csrf-state-token',
);

$check = $plugin->testCredentials([
    'access_token' => 'ya29....',
]);
```

### Usar as Actions NeuronAI

```php
use Autum\Chatbot\Tools\GoogleDrive\Actions\GetFileMetadata;
use Autum\Chatbot\Tools\GoogleDrive\Actions\SearchFiles;

$search = SearchFiles::make(accessToken: 'ya29....');
$files = $search('Tabela de Preços');

$metadata = GetFileMetadata::make(accessToken: 'ya29....');
$file = $metadata($files['files'][0]['id']);
```

---

## Estrutura do Pacote

```text
autum/chatbot-tool-google-drive/
├── composer.json
├── README.md
├── resources/
│   ├── icon.svg
│   └── lang/
│       ├── en.json
│       ├── es.json
│       └── pt_BR.json
└── src/
    ├── GoogleDrivePlugin.php
    ├── GoogleDriveServiceProvider.php
    ├── GoogleDriveToolkit.php
    └── Actions/
        ├── GetFileMetadata.php
        └── SearchFiles.php
```

---

## Segurança e Desenvolvimento

- **Credenciais seguras:** `client_secret`, `access_token` e `refresh_token` são armazenados criptografados pelo host e transmitidos exclusivamente via header `Authorization: Bearer`.
- **Proteção CSRF:** o fluxo OAuth2 utiliza parâmetro `state` validado na sessão do host.
- **Formatação:** siga PSR-12 / Laravel Pint (`./vendor/bin/pint`).
- **Commits:** utilize [Conventional Commits](https://www.conventionalcommits.org/).
- **Licença:** distribuído sob a licença MIT.
