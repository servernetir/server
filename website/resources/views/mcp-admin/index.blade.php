@extends('admin.layout')
@section('title', __('mcp_admin.title'))
@section('content')
<div class="card" style="padding:26px;max-width:1000px;margin:auto">
<h1>{{ __('mcp_admin.title') }}</h1><p>{{ __('mcp_admin.intro') }}</p>
<p><strong>{{ $enabled ? __('mcp_admin.enabled') : __('mcp_admin.disabled') }}</strong></p>
<p>{{ __('mcp_admin.endpoint') }}</p><pre dir="ltr">{{ config('mcp_admin.resource') }}</pre>
<p>{{ __('mcp_admin.setup') }}</p>
@if(!$enabled && $owner)
<form method="post" action="/admin/mcp/enable">@csrf<label><input type="checkbox" name="accept" value="1" required> {{ __('mcp_admin.enable_accept') }}</label><p><button class="btn" type="submit">{{ __('mcp_admin.enable') }}</button></p></form>
@elseif($enabled)
<form method="post" action="/admin/mcp/disable">@csrf<button class="btn" type="submit">{{ __('mcp_admin.disable') }}</button></form>
@endif
<h2>{{ __('mcp_admin.connections') }}</h2>
@forelse($tokens->groupBy('client_id') as $client => $group)
<div class="card" style="padding:16px;margin:12px 0"><strong>{{ $group->first()->client?->name }}</strong><p>{{ __('mcp_admin.scope') }}: {{ implode(', ', $group->flatMap(fn($t) => $t->scopes)->unique()->all()) }}</p>
<form method="post" action="/admin/mcp/connections/{{ $client }}/revoke">@csrf<button class="btn">{{ __('mcp_admin.revoke') }}</button></form></div>
@empty<p>{{ __('mcp_admin.no_connections') }}</p>@endforelse
<h2>{{ __('mcp_admin.infrastructure') }}</h2><p>{{ __('mcp_admin.inventory_note') }}</p>
<ul>@foreach($inventory['panels'] as $panel)<li>{{ $panel['name'] }} · {{ $panel['type'] }} · {{ $panel['country'] }} · {{ $panel['status'] }}</li>@endforeach</ul>
@if($enabled && $owner && !empty($inventory['integrations']))
<section aria-labelledby="sn-links" style="margin-block:24px">
<h2 id="sn-links">{{ __('mcp_links.title') }}</h2>
<p>{{ __('mcp_links.note') }}</p>
@if(in_array(session('link_result'), ['linked','failed','disconnected'], true))
    <p role="status"><strong>{{ __('mcp_links.'.session('link_result')) }}</strong></p>
@endif
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,205px),1fr));gap:12px">
@foreach($inventory['integrations'] as $entry)
    @php($key = $entry['id'])
    @php($provider = in_array($key, ['cloudflare','n8n'], true))
    @php($state = !$entry['configured'] ? 'required' : (($entry['oauth'] ?? false) ? 'oauth' : ($key === 'cloudflare' ? 'token' : ($key === 'radar' ? 'read' : 'configured'))))
    <article class="card" style="padding:16px;display:flex;flex-direction:column;gap:8px;align-items:flex-start">
        <strong>{{ $provider ? ($key === 'cloudflare' ? 'Cloudflare MCP' : 'n8n MCP') : __('mcp_links.'.$key) }}</strong>
        <code dir="ltr">{{ $key }}</code>
        <span>{{ __('mcp_links.'.$state) }}</span>
        @if($provider)
            <form method="post" action="/admin/mcp/{{ $key }}/connect" style="margin-top:auto">@csrf
                <button class="btn" type="submit">{{ __('mcp_links.connect') }}</button>
            </form>
            @if($entry['oauth'])
                <form method="post" action="/admin/mcp/{{ $key }}/disconnect">@csrf
                    <button class="btn" type="submit">{{ __('mcp_links.disconnect') }}</button>
                </form>
            @endif
        @endif
    </article>
@endforeach
</div>
</section>
@endif
<h2>SSH</h2><p>{{ __('mcp_admin.ssh_note') }}</p>
@if($enabled && $owner)
<p>{{ __('mcp_links.policy') }}</p>
<p><strong>{{ $autoApproveCommands ? __('mcp_admin.commands_automatic') : __('mcp_admin.commands_manual') }}</strong></p>
<form method="post" action="/admin/mcp/command-policy">@csrf
<input type="hidden" name="automatic" value="{{ $autoApproveCommands ? '0' : '1' }}">
<button class="btn" type="submit">{{ $autoApproveCommands ? __('mcp_admin.use_manual') : __('mcp_admin.use_automatic') }}</button>
</form>
@endif
<ul>@forelse($inventory['ssh_targets'] as $target)<li>{{ $target['label'] }} — <code>{{ $target['id'] }}</code></li>@empty<li>{{ __('mcp_admin.ssh_empty') }}</li>@endforelse</ul>
</div>
@endsection
