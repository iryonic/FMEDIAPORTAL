@extends('layouts.app')

@section('title', 'Cloudflare R2 Storage')
@section('page_title', 'Settings')

@section('content')
<div class="flex flex-col xl:flex-row gap-6 items-start" x-data="r2StorageSettings()">
    @include('settings._tabs')

    <div class="flex-1 min-w-0 w-full space-y-6">
        <x-ui.page-header title="Cloudflare R2 storage"
                          description="Configure zero-egress object storage, monitor bucket quota, and automate post-publish media cleanup." />

        <!-- Storage Overview Strip -->
        <x-ui.kpi-strip :items="[
            ['label' => 'Active disk', 'value' => $isActive ? 'Cloudflare R2' : 'Local Disk', 'meta' => $isActive ? ($r2Config['bucket'] ?: 'Active') : 'Local storage', 'metaClass' => $isActive ? 'text-[#00865A] dark:text-[#34D399] font-medium' : 'text-[#5D6078] dark:text-[#A1A1B5]'],
            ['label' => 'R2 objects', 'value' => number_format($r2AssetsCount), 'meta' => number_format($r2AssetsBytes / 1048576, 1) . ' MB'],
            ['label' => 'Local assets', 'value' => number_format($localAssetsCount), 'meta' => number_format($localAssetsBytes / 1048576, 1) . ' MB'],
            ['label' => 'Public CDN', 'value' => !empty($r2Config['public_url']) ? 'Ready' : 'Unset', 'meta' => !empty($r2Config['public_url']) ? 'URL active' : 'Configure URL', 'metaClass' => !empty($r2Config['public_url']) ? 'text-[#00865A] dark:text-[#34D399]' : 'text-[#B45309] dark:text-[#FBBF24]'],
        ]" />

        <!-- Real-Time R2 Bucket Quota & Auto-Cleanup Meter -->
        <div class="hub-card p-5 space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-[15px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FF]">Real-time R2 bucket quota</h2>
                        <span class="px-2.5 py-0.5 rounded-[6px] text-[11px] font-medium tabular-nums border"
                              :class="usage.tone === 'critical' ? 'bg-[#FEF3F2] dark:bg-[#2C0B0E] text-[#D92D20] dark:text-[#F87171] border-[#FECACA] dark:border-[#4F1519]' : (usage.tone === 'warning' ? 'bg-[#FFFBEB] dark:bg-[#291E05] text-[#B45309] dark:text-[#FBBF24] border-[#FDE68A] dark:border-[#4A360B]' : 'bg-[#ECFDF5] dark:bg-[#06281D] text-[#00865A] dark:text-[#34D399] border-[#A7F3D0] dark:border-[#0E4A35]')"
                              x-text="(usage.percent_used ?? 0) + '% of ' + (usage.quota_formatted || '10.00 GB') + ' used'"></span>
                        <template x-if="usage.live_bucket && usage.live_bucket.success">
                            <span class="px-2.5 py-0.5 rounded-[6px] text-[11px] font-mono font-medium bg-[#F7F8FC] dark:bg-[#11131B] text-[#1D1E2C] dark:text-[#F4F5FF] border border-[#E5E7F0] dark:border-[#26262C] tabular-nums"
                                  x-text="usage.live_bucket.objects + ' objects · ' + usage.live_bucket.formatted"></span>
                        </template>
                    </div>
                    <template x-if="usage.live_bucket && !usage.live_bucket.success && usage.live_bucket.error">
                        <p class="text-[12px] font-medium text-[#D92D20] dark:text-[#F87171] mt-1" x-text="usage.live_bucket.error"></p>
                    </template>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <button type="button"
                            @click="refreshUsage()"
                            :disabled="refreshingUsage || !@json($isConfigured)"
                            class="btn-base btn-secondary btn-sm disabled:opacity-50 disabled:cursor-not-allowed">
                        <x-ui.icon name="refresh-cw" class="w-3.5 h-3.5" ::class="refreshingUsage ? 'animate-spin' : ''" />
                        <span x-text="refreshingUsage ? 'Syncing...' : 'Sync usage'"></span>
                    </button>

                    <form action="{{ route('settings.storage.purge-published') }}" method="POST"
                          data-confirm="Purge all eligible published social media binaries from R2? Website CMS, Blog, Portfolio, Video, and pending/failed files stay protected."
                          data-confirm-title="Purge published R2 assets">
                        @csrf
                        <button type="submit"
                                :disabled="Number(usage.purgeable_count || 0) === 0"
                                class="btn-base btn-danger-outline btn-sm disabled:opacity-50 disabled:cursor-not-allowed">
                            <x-ui.icon name="trash-2" class="w-3.5 h-3.5" />
                            <span x-text="Number(usage.purgeable_count || 0) > 0 ? ('Purge ' + usage.purgeable_count + ' (' + usage.purgeable_formatted + ')') : 'No purgeable files'"></span>
                        </button>
                    </form>
                </div>
            </div>

            <div class="space-y-3">
                <div class="w-full h-2.5 rounded-full bg-primary-soft dark:bg-[#18181F] overflow-hidden">
                    <div class="h-full rounded-full transition-[width] duration-300"
                         :class="usage.tone === 'critical' ? 'bg-[#D92D20]' : (usage.tone === 'warning' ? 'bg-[#F59E0B]' : 'bg-primary')"
                         :style="'width: ' + Math.min(100, Math.max(Number(usage.effective_bytes || 0) > 0 ? 2 : 0, Number(usage.percent_used || 0))) + '%'"></div>
                </div>
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 pt-1">
                    <div>
                        <span class="text-[11.5px] text-[#5D6078] dark:text-[#A1A1B5] block">Active usage</span>
                        <span class="text-[15.5px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FF] tabular-nums" x-text="(usage.effective_formatted || '0 B') + ' / ' + (usage.quota_formatted || '10.00 GB')"></span>
                    </div>
                    <div>
                        <span class="text-[11.5px] text-[#5D6078] dark:text-[#A1A1B5] block">Remaining</span>
                        <span class="text-[15.5px] font-semibold text-[#00865A] dark:text-[#34D399] tabular-nums" x-text="usage.remaining_formatted || '10.00 GB'"></span>
                    </div>
                    <div>
                        <span class="text-[11.5px] text-[#5D6078] dark:text-[#A1A1B5] block">Purgeable</span>
                        <span class="text-[15.5px] font-semibold text-[#B45309] dark:text-[#FBBF24] tabular-nums" x-text="(usage.purgeable_count || 0) + ' · ' + (usage.purgeable_formatted || '0 B')"></span>
                    </div>
                    <div>
                        <span class="text-[11.5px] text-[#5D6078] dark:text-[#A1A1B5] block">Reclaimed</span>
                        <span class="text-[15.5px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FF] tabular-nums" x-text="(usage.reclaimed_formatted || '0 B') + ' (' + (usage.purged_count || 0) + ')'"></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
            <!-- Left 7 Cols: R2 Credentials & Rules -->
            <div class="xl:col-span-7 hub-card p-5 sm:p-6 space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-[#E5E7F0] dark:border-[#26262C]">
                    <div>
                        <h2 class="text-[15.5px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FF]">R2 bucket connection &amp; API keys</h2>
                        <p class="text-[12px] text-[#5D6078] dark:text-[#A1A1B5] mt-0.5">Credentials are encrypted with AES-256 app encryption at rest.</p>
                    </div>
                    <x-ui.status-badge :status="$isActive ? 'connected' : 'warning'" :label="$isActive ? 'R2 Active' : ($isConfigured ? 'Standby' : 'Not configured')" />
                </div>

                <form action="{{ route('settings.storage.update') }}" method="POST" class="space-y-5" data-async-save>
                    @csrf

                    <!-- Active Driver Switch -->
                    <label class="flex items-start justify-between gap-4 p-4 rounded-[8px] border cursor-pointer transition-colors"
                           :class="enabled ? 'bg-primary-soft border-primary-border' : 'bg-[#F7F8FC] dark:bg-[#11131B] border-[#E5E7F0] dark:border-[#26262C]'">
                        <div>
                            <span class="font-semibold text-[13.5px] text-[#1D1E2C] dark:text-[#F4F5FF] block">Store all new media uploads on Cloudflare R2</span>
                            <span class="text-[12px] text-[#5D6078] dark:text-[#A1A1B5] block mt-0.5">
                                Existing local uploads stay reachable under <code class="px-1 py-0.5 rounded bg-white dark:bg-[#0B0B0D] border border-[#E5E7F0] dark:border-[#26262C]">/storage</code> until migrated.
                            </span>
                        </div>
                        <input type="hidden" name="enabled" value="0">
                        <span class="relative inline-flex items-center shrink-0 mt-0.5">
                            <input type="checkbox" name="enabled" value="1" x-model="enabled" class="peer sr-only">
                            <span class="w-10 h-6 rounded-full bg-[#D1D5DB] dark:bg-[#26262C] peer-checked:bg-primary transition-colors after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-5 after:h-5 after:rounded-full after:bg-white after:transition-transform peer-checked:after:translate-x-4"></span>
                        </span>
                    </label>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="r2_account_id" class="form-label">Cloudflare Account ID</label>
                            <input id="r2_account_id" type="text" name="account_id" x-model="accountId"
                                   value="{{ old('account_id', $r2Config['account_id']) }}"
                                   class="form-input font-mono text-[13px]" placeholder="32-character ID">
                            <x-ui.field-error field="account_id" />
                        </div>

                        <div>
                            <label for="r2_bucket" class="form-label">R2 Bucket Name</label>
                            <input id="r2_bucket" type="text" name="bucket" x-model="bucket"
                                   value="{{ old('bucket', $r2Config['bucket']) }}"
                                   class="form-input font-mono text-[13px]" placeholder="e.g. fmmedia-assets">
                            <x-ui.field-error field="bucket" />
                        </div>
                    </div>

                    <div>
                        <label for="r2_endpoint" class="form-label">S3 API Endpoint URL</label>
                        <input id="r2_endpoint" type="url" name="endpoint" x-model="endpoint"
                               :placeholder="accountId ? ('https://' + accountId.trim() + '.r2.cloudflarestorage.com') : 'https://<ACCOUNT_ID>.r2.cloudflarestorage.com'"
                               value="{{ old('endpoint', $r2Config['endpoint']) }}"
                               class="form-input font-mono text-[13px]">
                        <x-ui.field-error field="endpoint" />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="r2_public_url" class="form-label">Public Bucket / CDN Base URL</label>
                            <input id="r2_public_url" type="url" name="public_url" x-model="publicUrl"
                                   value="{{ old('public_url', $r2Config['public_url']) }}"
                                   class="form-input font-mono text-[13px]" placeholder="https://media.fmmedia.in">
                            <x-ui.field-error field="public_url" />
                        </div>

                        <div>
                            <label for="r2_path_prefix" class="form-label">Object Key Prefix (optional)</label>
                            <input id="r2_path_prefix" type="text" name="path_prefix" x-model="pathPrefix"
                                   value="{{ old('path_prefix', $r2Config['path_prefix']) }}"
                                   class="form-input font-mono text-[13px]" placeholder="e.g. prod">
                            <x-ui.field-error field="path_prefix" />
                        </div>
                    </div>

                    <div>
                        <label for="r2_access_key_id" class="form-label">R2 Access Key ID</label>
                        <input id="r2_access_key_id" type="text" name="access_key_id" x-model="accessKeyId"
                               value="{{ old('access_key_id', $r2Config['access_key_id']) }}"
                               class="form-input font-mono text-[13px]" placeholder="Paste Access Key ID">
                        <x-ui.field-error field="access_key_id" />
                    </div>

                    <div>
                        <x-ui.password-input
                            id="r2_secret_access_key"
                            name="secret_access_key"
                            label="R2 Secret Access Key"
                            autocomplete="new-password"
                            x-model="secretAccessKey"
                            :hint="$hasSecret ? 'Encrypted secret stored. Leave blank to keep.' : 'Paste Secret Access Key shown once in Cloudflare R2.'"
                            :placeholder="$hasSecret ? '•••••••••••••••• (stored)' : 'Enter Secret Access Key'" />

                        @if($hasSecret)
                            <x-ui.checkbox name="clear_secret_access_key" value="1" size="sm" wrapper-class="mt-2.5">
                                <span class="text-[12px] font-medium text-[#D92D20] dark:text-[#F87171]">Remove stored secret key</span>
                            </x-ui.checkbox>
                        @endif
                    </div>

                    <!-- Quota Shield & Cleanup Rules -->
                    <div class="pt-4 border-t border-[#E5E7F0] dark:border-[#26262C] space-y-4">
                        <div>
                            <h3 class="text-[14px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FF]">Quota shield &amp; post-publish cleanup</h3>
                            <p class="text-[12px] text-[#5D6078] dark:text-[#A1A1B5] mt-0.5">Protect R2 free-tier limits while preserving Blogs, Portfolio, Videos, and active jobs.</p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="space-y-2">
                                <label for="r2_quota_gb" class="form-label">Storage Cap (GB)</label>
                                <input id="r2_quota_gb" type="number" step="0.1" min="0.1" max="5000" name="quota_gb" x-model="quotaGb"
                                       value="{{ old('quota_gb', $r2Config['quota_gb'] ?? 10) }}" class="form-input font-mono text-[13px]">
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach([10 => '10 GB Free', 50 => '50 GB', 100 => '100 GB', 500 => '500 GB'] as $qVal => $qLabel)
                                        <button type="button" @click="quotaGb = {{ $qVal }}" class="px-2 py-0.5 rounded-[5px] text-[11px] font-medium border transition-colors cursor-pointer" :class="Number(quotaGb) === {{ $qVal }} ? 'bg-primary-soft text-primary-ink dark:text-primary-dark-text border-primary-border' : 'bg-[#F7F8FC] dark:bg-[#11131B] text-[#5D6078] dark:text-[#A1A1B5] border-[#E5E7F0] dark:border-[#26262C]'">{{ $qLabel }}</button>
                                    @endforeach
                                </div>
                                <x-ui.field-error field="quota_gb" />
                            </div>

                            <div>
                                <label for="r2_auto_purge_delay_hours" class="form-label">Wait Hours Before Purge</label>
                                <input id="r2_auto_purge_delay_hours" type="number" min="0" max="720" name="auto_purge_delay_hours" x-model="autoPurgeDelayHours"
                                       value="{{ old('auto_purge_delay_hours', $r2Config['auto_purge_delay_hours'] ?? 0) }}" class="form-input font-mono text-[13px]">
                                <x-ui.field-error field="auto_purge_delay_hours" />
                            </div>
                        </div>

                        <div class="space-y-2.5">
                            <label class="flex items-start justify-between gap-3 p-3.5 rounded-[8px] bg-[#F9F9FE] dark:bg-[#121216] border border-[#E5E7F0] dark:border-[#26262C] cursor-pointer">
                                <span class="text-[12px] text-[#5D6078] dark:text-[#A1A1B5]">
                                    <span class="text-[#1D1E2C] dark:text-[#F4F5FF] font-semibold block">Block new uploads when storage cap is reached</span>
                                    Stops uploads cleanly before exceeding your configured GB cap.
                                </span>
                                <input type="hidden" name="block_on_quota_exceeded" value="0">
                                <span class="relative inline-flex items-center shrink-0 mt-0.5">
                                    <input type="checkbox" name="block_on_quota_exceeded" value="1" x-model="blockOnQuotaExceeded" class="peer sr-only">
                                    <span class="w-9 h-5 rounded-full bg-[#D1D5DB] dark:bg-[#26262C] peer-checked:bg-primary transition-colors after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-4 after:h-4 after:rounded-full after:bg-white after:transition-transform peer-checked:after:translate-x-4"></span>
                                </span>
                            </label>

                            <label class="flex items-start justify-between gap-3 p-3.5 rounded-[8px] bg-[#F9F9FE] dark:bg-[#121216] border border-[#E5E7F0] dark:border-[#26262C] cursor-pointer">
                                <span class="text-[12px] text-[#5D6078] dark:text-[#A1A1B5]">
                                    <span class="text-[#1D1E2C] dark:text-[#F4F5FF] font-semibold block">Auto-delete social binaries after final publish</span>
                                    Website CMS, Blogs, Portfolio, Videos, drafts, and failed jobs remain protected.
                                </span>
                                <input type="hidden" name="auto_purge_published_media" value="0">
                                <span class="relative inline-flex items-center shrink-0 mt-0.5">
                                    <input type="checkbox" name="auto_purge_published_media" value="1" x-model="autoPurgePublishedMedia" class="peer sr-only">
                                    <span class="w-9 h-5 rounded-full bg-[#D1D5DB] dark:bg-[#26262C] peer-checked:bg-primary transition-colors after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-4 after:h-4 after:rounded-full after:bg-white after:transition-transform peer-checked:after:translate-x-4"></span>
                                </span>
                            </label>
                        </div>
                    </div>

                    <!-- Connection Probe Output -->
                    <div x-show="testResult !== null" x-cloak
                         class="p-3.5 rounded-[8px] border text-[13px] font-medium"
                         :class="testResult && testResult.success ? 'bg-[#ECFDF5] dark:bg-[#06281D] border-[#A7F3D0] dark:border-[#0E4A35] text-[#00865A] dark:text-[#34D399]' : 'bg-[#FEF3F2] dark:bg-[#2C0B0E] border-[#FECACA] dark:border-[#4F1519] text-[#D92D20] dark:text-[#F87171]'">
                        <p x-text="testResult ? testResult.message : ''"></p>
                    </div>

                    <div class="pt-3 border-t border-[#E5E7F0] dark:border-[#26262C] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <button type="button" @click="runConnectionTest()" :disabled="testing" class="btn-base btn-secondary">
                            <x-ui.icon name="plug-zap" class="w-4 h-4" />
                            <span x-text="testing ? 'Testing bucket...' : 'Test R2 connection'"></span>
                        </button>

                        <x-ui.progress-button label="Save R2 configuration" icon="save" variant="primary" />
                    </div>
                </form>
            </div>

            <!-- Right 5 Cols: Migration & Setup Guide -->
            <div class="xl:col-span-5 space-y-5">
                <div class="hub-card p-5 sm:p-6 space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="text-[15.5px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FF]">Migrate local files to R2</h2>
                            <p class="text-[12px] text-[#5D6078] dark:text-[#A1A1B5] mt-0.5">Transfer existing images and videos to Cloudflare object storage.</p>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-[6px] bg-primary-soft text-primary-ink dark:text-primary-dark-text border border-primary-border text-[12px] font-medium tabular-nums shrink-0">
                            {{ $localAssetsCount }} pending
                        </span>
                    </div>

                    <form action="{{ route('settings.storage.migrate') }}" method="POST" class="space-y-4" data-single-submit>
                        @csrf
                        <label class="flex items-start justify-between gap-3 p-3.5 rounded-[8px] bg-[#F9F9FE] dark:bg-[#121216] border border-[#E5E7F0] dark:border-[#26262C] text-[12px] text-[#5D6078] dark:text-[#A1A1B5] cursor-pointer">
                            <span>
                                <span class="text-[#1D1E2C] dark:text-[#F4F5FF] font-semibold block">Clean up local copies after transfer</span>
                                Deletes the local file only after R2 confirms successful write verification.
                            </span>
                            <span class="relative inline-flex items-center shrink-0 mt-0.5">
                                <input type="checkbox" name="delete_local_after_transfer" value="1" class="peer sr-only">
                                <span class="w-9 h-5 rounded-full bg-[#D1D5DB] dark:bg-[#26262C] peer-checked:bg-primary transition-colors after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-4 after:h-4 after:rounded-full after:bg-white after:transition-transform peer-checked:after:translate-x-4"></span>
                            </span>
                        </label>

                        <button type="submit"
                                @if(!$isConfigured || $localAssetsCount === 0) disabled @endif
                                class="btn-base btn-soft w-full disabled:opacity-50 disabled:cursor-not-allowed">
                            <x-ui.icon name="upload-cloud" class="w-4 h-4" />
                            <span>
                                @if(!$isConfigured)
                                    Configure &amp; save R2 credentials first
                                @elseif($localAssetsCount === 0)
                                    All assets already stored on R2
                                @else
                                    Migrate {{ $localAssetsCount }} asset(s) to R2
                                @endif
                            </span>
                        </button>
                    </form>
                </div>

                <div class="hub-card p-5 sm:p-6 space-y-3.5 text-[13px] text-[#5D6078] dark:text-[#A1A1B5]">
                    <h2 class="text-[14.5px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FF] flex items-center gap-2">
                        <x-ui.icon name="book-open" class="w-4 h-4 text-primary-ink dark:text-primary-dark-text" />
                        <span>Cloudflare R2 quick setup</span>
                    </h2>
                    <ol class="list-decimal pl-5 space-y-2 leading-relaxed">
                        <li>Open <span class="font-semibold text-[#1D1E2C] dark:text-[#F4F5FF]">dash.cloudflare.com &gt; R2 Object Storage</span> and create a bucket.</li>
                        <li>Attach a custom CDN domain or enable <code class="px-1.5 py-0.5 rounded bg-[#F7F8FC] dark:bg-[#11131B] border border-[#E5E7F0] dark:border-[#26262C] font-mono text-[11px]">r2.dev</code> under Bucket Settings and paste it into <span class="font-semibold text-[#1D1E2C] dark:text-[#F4F5FF]">Public Bucket URL</span>.</li>
                        <li>Create an API token with <span class="font-semibold text-[#1D1E2C] dark:text-[#F4F5FF]">Object Read &amp; Write</span> scoped to your bucket and paste its Access Key ID &amp; Secret.</li>
                        <li>Allow <code class="px-1.5 py-0.5 rounded bg-[#F7F8FC] dark:bg-[#11131B] border border-[#E5E7F0] dark:border-[#26262C] font-mono text-[11px]">GET, HEAD</code> in your bucket CORS policy so video scrubbing works cleanly.</li>
                    </ol>
                    <div class="pt-2 border-t border-[#E5E7F0] dark:border-[#26262C] space-y-2" x-data="copyTextBtn({ message: 'CORS policy JSON copied.' })">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[12px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FF]">Bucket CORS JSON snippet</span>
                            <button type="button"
                                    @click="copy($refs.corsSnippet.textContent.trim())"
                                    class="btn-base btn-secondary btn-sm">
                                <x-ui.icon name="check" class="w-3.5 h-3.5 text-[#00865A]" x-show="copied" x-cloak />
                                <x-ui.icon name="copy" class="w-3.5 h-3.5" x-show="!copied" />
                                <span x-text="copied ? 'Copied' : 'Copy JSON'"></span>
                            </button>
                        </div>
                        <pre x-ref="corsSnippet" class="p-3 rounded-[8px] bg-[#F7F8FC] dark:bg-[#11131B] border border-[#E5E7F0] dark:border-[#26262C] font-mono text-[11px] text-[#1D1E2C] dark:text-[#E4E6F2] overflow-x-auto">[
  {
    "AllowedOrigins": ["{{ url('/') }}"],
    "AllowedMethods": ["GET", "HEAD"],
    "AllowedHeaders": ["*"],
    "MaxAgeSeconds": 86400
  }
]</pre>
                    </div>
                </div>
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
                        window.AppToast?.show('Live Cloudflare R2 usage synced.', 'success');
                    }
                } catch (err) {
                    window.AppToast?.show(err.message || 'Could not query live bucket stats.', 'error');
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

                    if (payload.success) {
                        window.AppToast?.show(payload.message, 'success');
                    }
                } catch (err) {
                    this.testResult = {
                        success: false,
                        message: err.message || 'Unable to execute R2 connectivity test.',
                    };
                } finally {
                    this.testing = false;
                }
            },
        };
    }
</script>
@endpush
