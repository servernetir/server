<?php

namespace App\Http\Controllers\Mcp;

use App\Services\Mcp\ProviderLink;
use Illuminate\Http\Request;

final class ProviderLinkController
{
    // All three routes require the current web owner and an enabled private MCP.
    public function connect(Request $request, string $provider)
    {
        try {
            // Finish the local POST here. Only the explicit link on the next page leaves the console.
            $url = (new ProviderLink($provider))->begin($request);
            return response()->view('mcp-admin.provider', compact('url', 'provider'));
        } catch (\Throwable) {
            return redirect('/admin/mcp')->with('link_result', 'failed');
        }
    }

    public function callback(Request $request, string $provider)
    {
        try {
            (new ProviderLink($provider))->complete($request);
            return redirect('/admin/mcp')->with('link_result', 'linked');
        } catch (\Throwable) {
            return redirect('/admin/mcp')->with('link_result', 'failed');
        }
    }

    public function disconnect(Request $request, string $provider)
    {
        (new ProviderLink($provider))->forget($request);
        return redirect('/admin/mcp')->with('link_result', 'disconnected');
    }
}
