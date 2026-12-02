@extends('layouts.app')

@section('title', 'Cloudflare R2 Storage')
@section('page_title', 'Settings')

@section('content')
<div class="space-y-6" x-data="r2StorageSettings()">
    @include('settings._tabs')

    <x-ui.page-header
        title="Cloudflare R2 object storage"
        description="Offload images, videos, and 9:16 reels from local hosting disk to a zero-egress Cloudflare R2 bucket." />

    <!-- Storage Overview KPI Strip -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 sm:gap-5">
        <x-ui.stat-card
            label="Active upload disk"
            :value="$isActive ? 'Cloudflare R2' : 'Local Disk'"
            :context="$isActive ? ('Bucket: ' . ($r2Config['bucket'] ?: 'Configured')) : 'Storing in storage/app/public'"
            icon="hard-drive"
            :tone="$isActive ? 'success' : 'primary'" />

        <x-ui.stat-card
            label="R2 bucket assets"
            :value="number_format($r2AssetsCount)"
            :context="number_format($r2AssetsBytes / 1048576, 2) . ' MB hosted on R2'"
            icon="cloud"
            tone="dark" />

        <x-ui.stat-card
            label="Local disk assets"
            :value="number_format($localAssetsCount)"
            :context="number_format($localAssetsBytes / 1048576, 2) . ' MB on server disk'"
            icon="folder"
            tone="neutral" />

        <x-ui.stat-card
            label="Public CDN URL"
            :value="!empty($r2Config['public_url']) ? 'Configured' : 'Not set'"
            :context="!empty($r2Config['public_url']) ? $r2Config['public_url'] : 'Required for public playback'"
            icon="globe"
            :tone="!empty($r2Config['public_url']) ? 'success' : 'warning'" />
    </div>

    <!-- Real-Time R2 Bucket Quota & Auto-Cleanup Meter -->
    <div class="hub-card p-5 sm:p-6 space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h3 class="text-[16px] font-semibold text-[#111114]">Real-time R2 bucket quota & storage shield</h3>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold tabular-nums"
                          :class="usage.tone === 'critical' ? 'bg-[#FEF2F2] text-[#991B1B] border border-[#FECACA]' : (usage.tone === 'warning' ? 'bg-[#FFFBEB] text-[#92400E] border border-[#FDE68A]' : 'bg-[#F0FDF4] text-[#14532D] border border-[#BBF7D0]')"
                          x-text="(usage.percent_used ?? 0) + '% of ' + (usage.quota_formatted || '10.00 GB') + ' used'"></span>
                    <template x-if="usage.live_bucket && usage.live_bucket.success">
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-[#F4F4F5] text-[#111114] border border-[#E4E4E7] tabular-nums"
                              x-text="'Live bucket sync: ' + usage.live_bucket.objects + ' object(s) &bull; ' + usage.live_bucket.formatted + ' (' + usage.live_bucket.latency_ms + ' ms)'"></span>
                    </template>
                </div>
                <p class="text-[12px] text-[#52525B] mt-1">
                    Tracks active objects in your R2 bucket against the configured storage cap so you stay comfortably under Cloudflare R2's 10 GB free plan.
                </p>
                <template x-if="usage.live_bucket && !usage.live_bucket.success && usage.live_bucket.error">
                    <p class="text-[12px] text-[#DC2626] mt-1" x-text="'Live bucket probe fallback to portal ledger: ' + usage.live_bucket.error"></p>
                </template>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <button type="button"
                        @click="refreshUsage()"
                        :disabled="refreshingUsage || !@json($isConfigured)"
                        class="btn-base btn-secondary btn-sm btn-mobile-touch disabled:opacity-50 disabled:cursor-not-allowed">
                    <i data-lucide="refresh-cw" class="w-4 h-4" :class="refreshingUsage ? 'animate-spin' : ''"></i>
                    <span x-text="refreshingUsage ? 'Syncing R2...' : 'Refresh live bucket usage'"></span>
                </button>

                <form action="{{ route('settings.storage.purge-published') }}" method="POST" data-single-submit>
                    @csrf
                    <button type="submit"
                            :disabled="Number(usage.purgeable_count || 0) === 0"
                            class="btn-base btn-dark btn-sm btn-mobile-touch disabled:opacity-50 disabled:cursor-not-allowed">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                        <span x-text="Number(usage.purgeable_count || 0) > 0 ? ('Purge ' + usage.purgeable_count + ' published (' + usage.purgeable_formatted + ')') : 'Nothing to purge'"></span>
                    </button>
                </form>
            </div>
        </div>

        <!-- Progress Gauge -->
        <div class="space-y-2">
            <div class="w-full h-3 rounded-full bg-[#ECECEE] overflow-hidden border border-[#E4E4E7]">
                <div class="h-full rounded-full transition-all duration-500"
                     :class="usage.tone === 'critical' ? 'bg-[#DC2626]' : (usage.tone === 'warning' ? 'bg-[#D97706]' : 'bg-[#111114]')"
                     :style="'width: ' + Math.min(100, Math.max(Number(usage.effective_bytes || 0) > 0 ? 2 : 0, Number(usage.percent_used || 0))) + '%'"></div>
            </div>
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 pt-1">
                <div class="p-3 rounded-[10px] bg-[#FAFAFA] border border-[#E4E4E7]">
                    <span class="text-[11px] text-[#71717A] block">Active R2 usage</span>
                    <span class="text-[14px] font-semibold text-[#111114] tabular-nums" x-text="(usage.effective_formatted || '0 B') + ' / ' + (usage.quota_formatted || '10.00 GB')"></span>
                </div>
                <div class="p-3 rounded-[10px] bg-[#FAFAFA] border border-[#E4E4E7]">
                    <span class="text-[11px] text-[#71717A] block">Remaining free space</span>
                    <span class="text-[14px] font-semibold text-[#15803D] tabular-nums" x-text="usage.remaining_formatted || '10.00 GB'"></span>
                </div>
                <div class="p-3 rounded-[10px] bg-[#FAFAFA] border border-[#E4E4E7]">
                    <span class="text-[11px] text-[#71717A] block">Ready to purge safely</span>
                    <span class="text-[14px] font-semibold text-[#111114] tabular-nums" x-text="(usage.purgeable_count || 0) + ' file(s) &bull; ' + (usage.purgeable_formatted || '0 B')"></span>
                </div>
                <div class="p-3 rounded-[10px] bg-[#FAFAFA] border border-[#E4E4E7]">
                    <span class="text-[11px] text-[#71717A] block">Reclaimed so far</span>
                    <span class="text-[14px] font-semibold text-[#111114] tabular-nums" x-text="(usage.reclaimed_formatted || '0 B') + ' (' + (usage.purged_count || 0) + ' file(s))'"></span>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
        <!-- Main R2 Credentials & Activation Form -->
        <div class="xl:col-span-7 hub-card p-5 sm:p-6 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-[#E4E4E7]">
                <div>
                    <h3 class="text-[16px] font-semibold text-[#111114]">R2 bucket connection & API keys</h3>
                    <p class="text-[12px] text-[#52525B] mt-0.5">Credentials are encrypted with Laravel AES-256 app encryption before storing in MySQL.</p>
                </div>
                @if($isActive)
                    <x-ui.status-badge status="connected" label="R2 Active" />
                @elseif($isConfigured)
                    <x-ui.status-badge status="warning" label="Ready (Standby)" />
                @else
                    <x-ui.status-badge status="warning" label="Not configured" />
                @endif
            </div>

            <form action="{{ route('settings.storage.update') }}" method="POST" class="space-y-5" data-single-submit>
                @csrf

                <!-- Active Driver Toggle -->
                <label class="flex items-start justify-between gap-4 p-4 rounded-[12px] border cursor-pointer transition-colors"
                       :class="enabled ? 'bg-[#F0FDF4] border-[#86EFAC]' : 'bg-[#F4F4F5] border-[#E4E4E7]'">
                    <div>
                        <span class="font-semibold text-[14px] text-[#111114] block">Store all new media uploads on Cloudflare R2</span>
                        <span class="text-[12px] text-[#52525B] block mt-0.5">
                            Existing local uploads stay intact and continue serving from <code class="px-1 py-0.5 rounded bg-white border border-[#E4E4E7]">/storage</code> until you migrate them.
                        </span>
                    </div>
                    <input type="hidden" name="enabled" value="0">
                    <input type="checkbox"
                           name="enabled"
                           value="1"
                           x-model="enabled"
                           class="w-5 h-5 mt-0.5 accent-[#111114] shrink-0">
                </label>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="r2_account_id" class="form-label">Cloudflare Account ID</label>
                        <input id="r2_account_id"
                               type="text"
                               name="account_id"
                               x-model="accountId"
                               value="{{ old('account_id', $r2Config['account_id']) }}"
                               class="form-input font-mono text-[13px]"
                               placeholder="e.g. 9f3c2a1b4d8e7f6a...">
                        <p class="text-[11px] text-[#71717A] mt-1">32-char ID shown in Cloudflare Dashboard &rarr; R2 sidebar.</p>
                        @error('account_id')
                            <p class="text-[12px] text-[#DC2626] mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="r2_bucket" class="form-label">R2 Bucket Name</label>
                        <input id="r2_bucket"
                               type="text"
                               name="bucket"
                               x-model="bucket"
                               value="{{ old('bucket', $r2Config['bucket']) }}"
                               class="form-input font-mono text-[13px]"
                               placeholder="e.g. fmmedia-assets">
                        @error('bucket')
                            <p class="text-[12px] text-[#DC2626] mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="r2_endpoint" class="form-label">S3 API Endpoint URL</label>
                    <input id="r2_endpoint"
                           type="url"
                           name="endpoint"
                           x-model="endpoint"
                           :placeholder="accountId ? ('https://' + accountId.trim() + '.r2.cloudflarestorage.com') : 'https://<ACCOUNT_ID>.r2.cloudflarestorage.com'"
                           value="{{ old('endpoint', $r2Config['endpoint']) }}"
                           class="form-input font-mono text-[13px]">
                    <p class="text-[11px] text-[#71717A] mt-1">Leave blank to auto-build from your Account ID (<code class="text-[11px]">https://&lt;account-id&gt;.r2.cloudflarestorage.com</code>).</p>
                    @error('endpoint')
                        <p class="text-[12px] text-[#DC2626] mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="r2_public_url" class="form-label">Public Bucket / CDN Base URL</label>
                        <input id="r2_public_url"
                               type="url"
                               name="public_url"
                               x-model="publicUrl"
                               value="{{ old('public_url', $r2Config['public_url']) }}"
                               class="form-input font-mono text-[13px]"
                               placeholder="https://media.fmmedia.in or https://pub-xxxx.r2.dev">
                        <p class="text-[11px] text-[#71717A] mt-1">Used for public pages, blogs, and Instagram/Facebook video URLs.</p>
                        @error('public_url')
                            <p class="text-[12px] text-[#DC2626] mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="r2_path_prefix" class="form-label">Object Key Prefix (optional)</label>
                        <input id="r2_path_prefix"
                               type="text"
                               name="path_prefix"
                               x-model="pathPrefix"
                               value="{{ old('path_prefix', $r2Config['path_prefix']) }}"
                               class="form-input font-mono text-[13px]"
                               placeholder="e.g. prod (leave blank for media/...)">
                        @error('path_prefix')
                            <p class="text-[12px] text-[#DC2626] mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="r2_access_key_id" class="form-label">R2 Access Key ID</label>
                    <input id="r2_access_key_id"
                           type="text"
                           name="access_key_id"
                           x-model="accessKeyId"
                           value="{{ old('access_key_id', $r2Config['access_key_id']) }}"
                           class="form-input font-mono text-[13px]"
                           placeholder="Paste Access Key ID from R2 API Token">
                    @error('access_key_id')
                        <p class="text-[12px] text-[#DC2626] mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <x-ui.password-input
                        id="r2_secret_access_key"
                        name="secret_access_key"
                        label="R2 Secret Access Key"
                        autocomplete="new-password"
                        x-model="secretAccessKey"
                        :hint="$hasSecret ? 'Encrypted Secret Access Key is stored. Leave blank to keep existing key.' : 'Paste Secret Access Key shown once when creating the R2 API token.'"
                        :placeholder="$hasSecret ? '•••••••••••••••• (stored)' : 'Enter R2 Secret Access Key'" />

                    @if($hasSecret)
                        <label class="inline-flex items-center gap-2 mt-2 text-[12px] text-[#52525B] cursor-pointer">
                            <input type="checkbox" name="clear_secret_access_key" value="1" class="rounded-[4px] border-[#D4D4D8] accent-[#111114]">
                            <span>Remove stored secret key</span>
                        </label>
                    @endif
                </div>

                <!-- Free-Tier Quota Shield & Post-Publish Auto-Cleanup -->
                <div class="p-4 rounded-[12px] bg-[#FAFAFA] border border-[#E4E4E7] space-y-4">
                    <div>
                        <h4 class="text-[14px] font-semibold text-[#111114]">Free-tier quota shield & auto-cleanup</h4>
                        <p class="text-[12px] text-[#52525B] mt-0.5">Prevent exceeding R2's 10 GB free limit by auto-deleting published social files while keeping Blogs, Portfolio, Videos, and pending jobs safe.</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="r2_quota_gb" class="form-label">R2 Storage Cap (GB)</label>
                            <input id="r2_quota_gb"
                                   type="number"
                                   step="0.1"
                                   min="0.1"
                                   max="5000"
                                   name="quota_gb"
                                   x-model="quotaGb"
                                   value="{{ old('quota_gb', $r2Config['quota_gb'] ?? 10) }}"
                                   class="form-input font-mono text-[13px]">
                            <p class="text-[11px] text-[#71717A] mt-1">Default: 10 GB (Cloudflare R2 Free Tier ceiling).</p>
                            @error('quota_gb')
                                <p class="text-[12px] text-[#DC2626] mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="r2_auto_purge_delay_hours" class="form-label">Wait Hours Before Auto-Purge</label>
                            <input id="r2_auto_purge_delay_hours"
                                   type="number"
                                   min="0"
                                   max="720"
                                   name="auto_purge_delay_hours"
                                   x-model="autoPurgeDelayHours"
                                   value="{{ old('auto_purge_delay_hours', $r2Config['auto_purge_delay_hours'] ?? 0) }}"
                                   class="form-input font-mono text-[13px]">
                            <p class="text-[11px] text-[#71717A] mt-1">0 = delete immediately right after final social channel publishes.</p>
                            @error('auto_purge_delay_hours')
                                <p class="text-[12px] text-[#DC2626] mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="space-y-2.5">
                        <label class="flex items-start gap-2.5 p-3 rounded-[10px] bg-white border border-[#E4E4E7] cursor-pointer">
                            <input type="hidden" name="block_on_quota_exceeded" value="0">
                            <input type="checkbox"
                                   name="block_on_quota_exceeded"
                                   value="1"
                                   x-model="blockOnQuotaExceeded"
                                   class="mt-0.5 w-4 h-4 accent-[#111114] shrink-0">
                            <span class="text-[12px] text-[#52525B]">
                                <strong class="text-[#111114] block">Block new uploads once R2 storage cap is reached</strong>
                                Stops uploads with a clear alert instead of overflowing past 10 GB into paid Cloudflare storage overages.
                            </span>
                        </label>

                        <label class="flex items-start gap-2.5 p-3 rounded-[10px] bg-white border border-[#E4E4E7] cursor-pointer">
                            <input type="hidden" name="auto_purge_published_media" value="0">
                            <input type="checkbox"
                                   name="auto_purge_published_media"
                                   value="1"
                                   x-model="autoPurgePublishedMedia"
                                   class="mt-0.5 w-4 h-4 accent-[#111114] shrink-0">
                            <span class="text-[12px] text-[#52525B]">
                                <strong class="text-[#111114] block">Auto-delete social post media from R2 after publishing</strong>
                                Removes R2 binary files once all target social channels succeed (files used by Website CMS, Blogs, Portfolio, Videos, drafts, queued, or failed posts are protected).
                            </span>
                        </label>
                    </div>
                </div>

                <!-- Live Connection Probe Feedback -->
                <div x-show="testResult !== null"
                     x-cloak
                     class="p-3.5 rounded-[10px] border text-[13px]"
                     :class="testResult && testResult.success ? 'bg-[#F0FDF4] border-[#BBF7D0] text-[#14532D]' : 'bg-[#FEF2F2] border-[#FECACA] text-[#991B1B]'">
                    <p class="font-medium" x-text="testResult ? testResult.message : ''"></p>
                </div>

                <div class="pt-3 border-t border-[#E4E4E7] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <button type="button"
                            @click="runConnectionTest()"
                            :disabled="testing"
                            class="btn-base btn-secondary btn-mobile-touch">
                        <i data-lucide="plug-zap" class="w-4 h-4"></i>
                        <span x-text="testing ? 'Testing R2 bucket...' : 'Test R2 connection'"></span>
                    </button>

                    <button type="submit" class="btn-base btn-primary btn-mobile-touch">
                        <i data-lucide="save" class="w-4 h-4"></i>
                        <span>Save R2 settings</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Right 5 Cols: Local-to-R2 Migration + Cloudflare Setup Guide -->
        <div class="xl:col-span-5 space-y-5">

            <!-- Migration Tool Card -->
            <div class="hub-card p-5 sm:p-6 space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-[16px] font-semibold text-[#111114]">Migrate local files to R2</h3>
                        <p class="text-[12px] text-[#52525B] mt-0.5">Transfer existing images, videos, and thumbnails from local server disk to your Cloudflare R2 bucket.</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-[8px] bg-[#F4F4F5] text-[12px] font-semibold text-[#111114] tabular-nums shrink-0">
                        {{ $localAssetsCount }} pending
                    </span>
                </div>

                <form action="{{ route('settings.storage.migrate') }}" method="POST" class="space-y-4" data-single-submit>
                    @csrf
                    <label class="flex items-start gap-2.5 p-3 rounded-[10px] bg-[#F4F4F5] border border-[#E4E4E7] text-[12px] text-[#52525B] cursor-pointer">
                        <input type="checkbox" name="delete_local_after_transfer" value="1" class="mt-0.5 w-4 h-4 accent-[#111114]">
                        <span>
                            <strong class="text-[#111114] block">Free Hostinger / local disk space after transfer</strong>
                            Delete the local file only after R2 verifies the object was uploaded successfully.
                        </span>
                    </label>

                    <button type="submit"
                            @if(!$isConfigured || $localAssetsCount === 0) disabled @endif
                            class="btn-base btn-dark btn-mobile-touch w-full disabled:opacity-50 disabled:cursor-not-allowed">
                        <i data-lucide="upload-cloud" class="w-4 h-4"></i>
                        <span>
                            @if(!$isConfigured)
                                Configure & save R2 credentials first
                            @elseif($localAssetsCount === 0)
                                All tracked assets already on R2
                            @else
                                Migrate {{ $localAssetsCount }} local asset(s) to R2
                            @endif
                        </span>
                    </button>
                </form>
            </div>

            <!-- Setup Instructions Card -->
            <div class="hub-card p-5 sm:p-6 space-y-3.5 text-[13px] text-[#52525B]">
                <h3 class="text-[15px] font-semibold text-[#111114] flex items-center gap-2">
                    <i data-lucide="book-open" class="w-4 h-4"></i>
                    <span>How to get your Cloudflare R2 credentials</span>
                </h3>
                <ol class="list-decimal pl-5 space-y-2 leading-relaxed">
                    <li>Log in to <strong class="text-[#111114]">dash.cloudflare.com</strong> &rarr; open <strong class="text-[#111114]">R2 Object Storage</strong>.</li>
                    <li>Click <strong class="text-[#111114]">Create bucket</strong> (e.g. <code class="text-[11px] bg-[#F4F4F5] px-1 py-0.5 rounded">fmmedia-assets</code>).</li>
                    <li>Inside the bucket &rarr; <strong class="text-[#111114]">Settings &rarr; Public Access</strong>, attach a custom domain (recommended, e.g. <code class="text-[11px] bg-[#F4F4F5] px-1 py-0.5 rounded">https://media.fmmedia.in</code>) or enable the <code class="text-[11px] bg-[#F4F4F5] px-1 py-0.5 rounded">r2.dev</code> subdomain, and paste it into <strong class="text-[#111114]">Public Bucket / CDN Base URL</strong>.</li>
                    <li>Return to <strong class="text-[#111114]">R2 Overview &rarr; Manage R2 API Tokens &rarr; Create API token</strong> with <strong class="text-[#111114]">Object Read & Write</strong> permission scoped to your bucket, then copy the <strong class="text-[#111114]">Access Key ID</strong> and <strong class="text-[#111114]">Secret Access Key</strong>.</li>
                    <li>Add a <strong class="text-[#111114]">CORS Policy</strong> on the bucket allowing <code class="text-[11px] bg-[#F4F4F5] px-1 py-0.5 rounded">GET, HEAD</code> from your website origin so HTML5 video scrubbing and thumbnails load cleanly.</li>
                </ol>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function r2StorageSettings() {
        return {
            enabled: @json((bool) old('enabled', $r2Config['enabled'])),
            accountId: @json(old('account_id', $r2Config['account_id'])),
            bucket: @json(old('bucket', $r2Config['bucket'])),
            endpoint: @json(old('endpoint', $r2Config['endpoint'])),
            publicUrl: @json(old('public_url', $r2Config['public_url'])),
            pathPrefix: @json(old('path_prefix', $r2Config['path_prefix'])),
            accessKeyId: @json(old('access_key_id', $r2Config['access_key_id'])),
            secretAccessKey: '',
            quotaGb: @json((float) old('quota_gb', $r2Config['quota_gb'] ?? 10)),
            blockOnQuotaExceeded: @json((bool) old('block_on_quota_exceeded', $r2Config['block_on_quota_exceeded'] ?? true)),
            autoPurgePublishedMedia: @json((bool) old('auto_purge_published_media', $r2Config['auto_purge_published_media'] ?? false)),
            autoPurgeDelayHours: @json((int) old('auto_purge_delay_hours', $r2Config['auto_purge_delay_hours'] ?? 0)),
            usage: @json($r2Usage),
            refreshingUsage: false,
            testing: false,
            testResult: null,

            async refreshUsage() {
                if (this.refreshingUsage) return;
                this.refreshingUsage = true;

                try {
                    const response = await fetch(@json(route('settings.storage.usage')), {
                        headers: { 'Accept': 'application/json' },
                    });
                    const payload = await response.json();
                    if (payload.success && payload.usage) {
                        this.usage = payload.usage;
                        if (window.AppToast) {
                            window.AppToast.success('Live Cloudflare R2 usage synced cleanly.');
                        }
                    }
                } catch (err) {
                    if (window.AppToast) {
                        window.AppToast.error(err.message || 'Could not query live bucket stats.');
                    }
                } finally {
                    this.refreshingUsage = false;
                }
            },

            async runConnectionTest() {
                if (this.testing) return;
                this.testing = true;
                this.testResult = null;

                try {
                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    const response = await fetch(@json(route('settings.storage.test')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': token,
                        },
                        body: JSON.stringify({
                            account_id: this.accountId,
                            bucket: this.bucket,
                            endpoint: this.endpoint,
                            public_url: this.publicUrl,
                            path_prefix: this.pathPrefix,
                            access_key_id: this.accessKeyId,
                            secret_access_key: this.secretAccessKey,
                        }),
                    });

                    const payload = await response.json();
                    this.testResult = payload;

                    if (payload.success && window.AppToast) {
                        window.AppToast.success(payload.message);
                    }
                } catch (err) {
                    this.testResult = {
                        success: false,
                        message: err.message || 'Unable to execute R2 connectivity test.',
                    };
                } finally {
                    this.testing = false;
                }
            }
        };
    }
</script>
@endpush
