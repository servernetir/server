<?php
// Run once via the existing application's CLI, never as a public controller.
// Administration through ClientRepository leaves public DCR's ChatGPT-only
// callback policy unchanged and creates no grant/token/permission for anybody.
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$ownerId = (string) App\Models\Setting::get('mcp_admin_owner_user_id', '0');
$owner = App\Models\User::findOrFail($ownerId);
if (! App\Services\Mcp\AdminAccess::allowed($owner)) {
    throw new RuntimeException('Configured owner is not enabled for MCP login');
}
$name = 'ServerNet Araz dashboard — VM127';
$callback = 'https://araz.servernet.cloud/auth/callback';
$matches = Laravel\Passport\Client::query()->where('name', $name)->where('revoked', false)->get();
if ($matches->count() > 1) {
    throw new RuntimeException('Reconcile duplicate dashboard OAuth clients');
}
$client = $matches->first();
if ($client && ($client->redirect_uris !== [$callback] || $client->confidential()
    || $client->provider !== 'users')) {
    throw new RuntimeException('Existing dashboard OAuth client differs');
}
if (! $client) {
    $client = app(Laravel\Passport\ClientRepository::class)->createAuthorizationCodeGrantClient(
        name: $name, redirectUris: [$callback], confidential: false,
    );
    $client->forceFill(['provider' => 'users'])->save();
}
echo json_encode(['client_id' => (string) $client->id, 'owner_id' => $ownerId,
    'callback' => $callback, 'confidential' => false, 'grants_created' => false], JSON_THROW_ON_ERROR).PHP_EOL;
