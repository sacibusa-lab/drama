@extends('layouts.admin')
@section('title', 'Storage Settings - ' . $appName)
@section('content')
<div x-data="{ testing: '', async test(provider) { this.testing = provider; try { const fd = new FormData(); fd.append('provider', provider); fd.append('_token', document.querySelector('meta[name=csrf-token]').content); const r = await fetch('{{ url('/settings/storage/test') }}', { method: 'POST', headers: { 'Accept': 'application/json' }, body: fd }); const d = await r.json(); alert(d.message || 'Connection test complete.'); } catch(e) { alert('Connection test failed.'); } this.testing = ''; } }" class="max-w-5xl mx-auto space-y-6 pb-16">
    <div>
        <div class="text-[11px] text-slate-400 font-medium mb-1">Home / Settings / Storage Settings</div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Storage Settings</h1>
        <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Configure where your media files are stored.</p>
    </div>

    <form method="POST" action="{{ url('/settings/storage') }}" class="space-y-6">@csrf
        <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-4">
            <div class="flex items-center justify-between gap-3"><div><h2 class="text-sm font-bold">Global Storage Settings</h2><p class="text-xs text-slate-500 mt-1">Configure file size limits and the active storage provider.</p></div><button type="submit" class="rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-5">Save Changes</button></div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Max Video Upload Size (MB)</label><input type="number" name="max_video_upload_size" min="1" value="{{ setting('max_video_upload_size', '512') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"><p class="text-[11px] text-slate-400 mt-1">Specify the maximum allowed file size (in Megabytes) for video uploads.</p></div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Direct Upload Endpoint <span class="text-slate-400 normal-case">Cloudflare Bypass</span></label><input type="text" name="direct_upload_endpoint" value="{{ setting('direct_upload_endpoint', '') }}" placeholder="upload.yourdomain.com" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"><div class="text-[11px] text-slate-500 mt-1"><strong>How it works</strong><br>Enter a DNS-Only (Grey Cloud) subdomain like upload.yourdomain.com to bypass Cloudflare's 100MB proxy limit. Leave empty for default.</div></div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Active Storage Provider</label><select name="active_storage_provider" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm">@foreach(['local' => 'Local Server','do_spaces' => 'DigitalOcean','s3' => 'Amazon S3','gcs' => 'Google Cloud','b2' => 'Backblaze B2','bunny' => 'Bunny.net'] as $v => $l)<option value="{{ $v }}" @selected(setting('active_storage_provider', 'local') === $v)>{{ $l }}</option>@endforeach</select><p class="text-[11px] text-slate-500 mt-1">New uploads go to the selected storage. Videos uploaded before keep playing from where they were uploaded.</p><p class="text-[11px] text-slate-500">A cloud provider is only switched on after a successful connection test.</p></div>
                <div><input type="hidden" name="video_protection_enabled" value="0"><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Video Protection</label><label class="flex items-center gap-2 text-xs font-semibold"><input type="checkbox" name="video_protection_enabled" value="1" {{ setting('video_protection_enabled', '1') ? 'checked' : '' }} class="rounded">Enable Protection</label><p class="text-[11px] text-slate-500 mt-1">Only works for uploaded videos (local server). Dynamic rotation to prevent unauthorized hotlinking.</p><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5 mt-3">Link Rotation Period</label><select name="video_protection_rotation_minutes" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm">@foreach(['15' => 'Every 15 Minutes','60' => 'Every 1 Hour','360' => 'Every 6 Hours','720' => 'Every 12 Hours','1440' => 'Every 24 Hours'] as $v => $l)<option value="{{ $v }}" @selected(setting('video_protection_rotation_minutes', '60') === (string) $v)>{{ $l }}</option>@endforeach</select><p class="text-[11px] text-slate-400 mt-1">Expired links will auto-refresh for active users.</p></div>
            </div>
        </div>

        @php
            $sections = [
                ['title' => 'DigitalOcean Spaces Configuration', 'provider' => 'do_spaces', 'fields' => [['do_spaces_key','Spaces Key','text'],['do_spaces_secret','Spaces Secret','password'],['do_spaces_endpoint','Endpoint URL','text'],['do_spaces_region','Region','text'],['do_spaces_bucket','Bucket Name','text'],['do_spaces_cdn_url','CDN Edge URL (Optional)','text']]],
                ['title' => 'Amazon S3 Configuration', 'provider' => 's3', 'fields' => [['s3_key','Access Key ID','text'],['s3_secret','Secret Access Key','password'],['s3_region','Region','text'],['s3_bucket','Bucket Name','text'],['s3_url','CloudFront / Custom CDN URL (Optional)','text']]],
                ['title' => 'Google Cloud Storage (S3 HMAC)', 'provider' => 'gcs', 'fields' => [['gcs_key','Access Key ID','text'],['gcs_secret','Secret Access Key','password'],['gcs_endpoint','GCS Endpoint URL','text'],['gcs_bucket','Bucket Name','text']]],
                ['title' => 'Backblaze B2 (S3 API) Configuration', 'provider' => 'b2', 'fields' => [['b2_key','Key ID (ApplicationKeyID)','text'],['b2_secret','Application Key (Secret)','password'],['b2_endpoint','Endpoint URL','text'],['b2_region','Region','text'],['b2_bucket','Bucket Name','text'],['b2_cdn_url','Cloudflare / Custom CDN URL (Optional)','text']]],
            ];
        @endphp
        @foreach($sections as $section)
        <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-4">
            <div class="flex items-center justify-between gap-3"><h2 class="text-sm font-bold">{{ $section['title'] }}</h2><a href="#" class="text-[11px] font-semibold text-indigo-600">GET KEYS</a></div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($section['fields'] as [$name, $label, $type])
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">{{ $label }}</label><input type="{{ $type }}" name="{{ $name }}" value="{{ $type === 'password' ? '' : setting($name, $name === 'gcs_endpoint' ? 'https://storage.googleapis.com' : '') }}" placeholder="{{ $type === 'password' && setting($name) ? 'Configured' : '' }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                @endforeach
            </div>
            <div><button type="button" @click="test('{{ $section['provider'] }}')" class="rounded-md bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-300 text-sm font-medium h-9 px-4" x-text="testing === '{{ $section['provider'] }}' ? 'Testing...' : 'Test Connection'"></button></div>
        </div>
        @endforeach

        <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-4">
            <div class="flex items-center justify-between gap-3"><h2 class="text-sm font-bold">Bunny.net Storage &amp; CDN Configuration</h2><a href="#" class="text-[11px] font-semibold text-indigo-600">GET KEYS</a></div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Storage Zone Name</label><input type="text" name="bunny_storage_zone" value="{{ setting('bunny_storage_zone', '') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Storage Access Password (API Key)</label><input type="password" name="bunny_api_key" placeholder="{{ setting('bunny_api_key') ? 'Configured' : '' }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Storage Endpoint Region</label><select name="bunny_region" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm">@foreach(['' => 'Frankfurt, DE — storage.bunnycdn.com','uk' => 'London, UK — uk.storage.bunnycdn.com','ny' => 'New York, US — ny.storage.bunnycdn.com','la' => 'Los Angeles, US — la.storage.bunnycdn.com','sg' => 'Singapore, SG — sg.storage.bunnycdn.com','se' => 'Stockholm, SE — se.storage.bunnycdn.com','br' => 'São Paulo, BR — br.storage.bunnycdn.com','jh' => 'Johannesburg, ZA — jh.storage.bunnycdn.com','syd' => 'Sydney, AU — syd.storage.bunnycdn.com'] as $v => $l)<option value="{{ $v }}" @selected(setting('bunny_region', '') === $v)>{{ $l }}</option>@endforeach</select></div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Bunny.net Pull Zone CDN URL</label><input type="text" name="bunny_pull_zone_url" value="{{ setting('bunny_pull_zone_url', '') }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
            </div>
            <div><button type="button" @click="test('bunny')" class="rounded-md bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-300 text-sm font-medium h-9 px-4" x-text="testing === 'bunny' ? 'Testing...' : 'Test Connection'"></button></div>
        </div>
        <div class="flex justify-end"><button type="submit" class="rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-5">Save Changes</button></div>
    </form>
</div>
@endsection
