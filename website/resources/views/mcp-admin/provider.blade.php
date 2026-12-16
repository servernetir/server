@extends('admin.layout')
@section('title', __('mcp_links.connect'))
@section('content')
<section class="card" style="max-width:640px;margin:32px auto;padding:24px">
    <h1>{{ $provider === 'cloudflare' ? 'Cloudflare MCP' : 'n8n MCP' }}</h1>
    <p><bdi dir="ltr">{{ parse_url($url, PHP_URL_HOST) }}</bdi></p>
    <p>{{ __('mcp_links.note') }}</p>
    <div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap">
        <a class="btn" href="{{ $url }}" rel="noreferrer noopener" referrerpolicy="no-referrer">{{ __('mcp_links.connect') }}</a>
        <a href="/admin/mcp">{{ __('mcp_admin.title') }}</a>
    </div>
</section>
@endsection
