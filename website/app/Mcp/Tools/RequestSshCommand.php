<?php

namespace App\Mcp\Tools;

use App\Services\Mcp\AdminAccess;
use App\Services\Mcp\CommandApprovals;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;

final class RequestSshCommand extends AdminTool
{
    protected string $name = 'request_ssh_command';
    protected string $scope = AdminAccess::EXECUTE;
    protected string $description = 'Register an exact SSH command or a JSON command for cloudflare or n8n per infrastructure_inventory. SSH limit 4096 bytes, API limit 20000 bytes. No secrets. Only execute approved IDs. Present approval_url for awaiting_owner_approval. Expires after ten minutes.';
    public function schema(JsonSchema $schema): array
    {
        return ['target' => $schema->string()->max(80)->required(), 'command' => $schema->string()->max(20000)->required()];
    }
    public function handle(Request $request, CommandApprovals $approvals): Response
    {
        $data = $request->validate(['target' => ['required', 'string', 'max:80'], 'command' => ['required', 'string', 'max:20000']]);
        return $this->perform(fn () => $approvals->request(request()->user('mcp_admin'), $data['target'], $data['command']));
    }
}
