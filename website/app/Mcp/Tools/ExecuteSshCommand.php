<?php

namespace App\Mcp\Tools;

use App\Services\Mcp\AdminAccess;
use App\Services\Mcp\CommandApprovals;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;

final class ExecuteSshCommand extends AdminTool
{
    protected string $name = 'execute_ssh_command';
    protected string $scope = AdminAccess::EXECUTE;
    protected string $description = 'Run an approved SSH or provider action once under the same token, owner, target and expiry. A completed result may be replayed. Never retry unknown or interrupted actions automatically.';
    public function schema(JsonSchema $schema): array
    {
        return ['action_id' => $schema->string()->format('uuid')->required()];
    }
    public function handle(Request $request, CommandApprovals $approvals): Response
    {
        $data = $request->validate(['action_id' => ['required', 'uuid']]);
        return $this->perform(fn () => $approvals->execute(request()->user('mcp_admin'), $data['action_id']));
    }
}
