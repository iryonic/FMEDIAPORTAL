<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'SocialHub') }} &mdash; @yield('title', 'Enterprise Social Media Management')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <script>
        (function () {
            try {
                if (localStorage.getItem('socialhub_sidebar_collapsed') === 'true') {
                    document.documentElement.classList.add('sidebar-collapsed');
                }
            } catch (e) {}
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
@php
    $user = auth()->user();
    $siteName = $siteName ?? ($appName ?? (\App\Services\SiteContentManager::all()['app_name'] ?? config('app.name', 'Fmmedia')));
    $unreadCount = $user->unreadNotifications()->count();
    $pendingCount = $user->can('approve', App\Models\Content::class)
        ? \App\Models\Content::whereIn('status', ['submitted', 'under_review'])->count()
        : 0;
    $failedCount = $user->can('content.publish')
        ? \App\Models\PublishingJob::where('status', 'failed')->count()
        : 0;
@endphp
<body class="min-h-full bg-[#F7F7F8] text-[#111114] antialiased flex overflow-x-hidden"
      x-data="{
          mobileMenuOpen: false,
          sidebarCollapsed: document.documentElement.classList.contains('sidebar-collapsed'),
          init() {
              const syncSidebar = () => {
                  let collapsed = false;
                  try {
                      collapsed = localStorage.getItem('socialhub_sidebar_collapsed') === 'true';
                  } catch (e) {}
                  this.sidebarCollapsed = collapsed;
                  document.documentElement.classList.toggle('sidebar-collapsed', collapsed);
              };
              window.addEventListener('pageshow', syncSidebar);
              window.addEventListener('storage', (e) => {
                  if (e.key === 'socialhub_sidebar_collapsed') {
                      syncSidebar();
                  }
              });
              requestAnimationFrame(() => {
                  requestAnimationFrame(() => {
                      document.documentElement.classList.add('sidebar-ready');
                  });
              });
          },
          toggleSidebar() {
              if (window.innerWidth < 1024) {
                  this.mobileMenuOpen = !this.mobileMenuOpen;
                  return;
              }
              document.documentElement.classList.add('sidebar-ready');
              this.sidebarCollapsed = !this.sidebarCollapsed;
              document.documentElement.classList.toggle('sidebar-collapsed', this.sidebarCollapsed);
              try {
                  localStorage.setItem('socialhub_sidebar_collapsed', String(this.sidebarCollapsed));
              } catch (e) {}
          }
      }">

    <!-- DESKTOP & TABLET SIDEBAR (Carbon Black #111114) -->
    <aside class="app-sidebar hidden md:flex flex-col bg-[#111114] text-white shrink-0 sticky top-0 h-screen z-30 select-none border-r border-[#1F1F24]"
           aria-label="Primary sidebar">

        <!-- Brand Area (64px) -->
        <div class="app-sidebar-brand h-16 flex items-center justify-between px-4 border-b border-white/10 shrink-0">
            <a href="{{ route('dashboard') }}"
               title="SocialHub Dashboard"
               aria-label="SocialHub Dashboard"
               class="flex items-center gap-3 min-w-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD426] rounded-[8px]">
                <div class="w-9 h-9 rounded-[10px] bg-[#FFD426] text-[#111114] flex items-center justify-center shrink-0">
                    <i data-lucide="share-2" class="w-[18px] h-[18px]"></i>
                </div>
                <div class="app-sidebar-expanded-only min-w-0">
                    <span class="font-semibold text-[15px] tracking-tight text-white block leading-tight">FMMEDIA</span>
                    <span class="text-[11px] text-[#A1A1AA] block leading-tight">SocialHub</span>
                </div>
            </a>

            <button type="button"
                    @click="toggleSidebar()"
                    class="app-sidebar-collapse-btn items-center justify-center w-8 h-8 rounded-[8px] text-white/65 hover:text-[#FFD426] hover:bg-[#1F1F24] transition-colors shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD426]"
                    aria-label="Collapse sidebar"
                    title="Collapse sidebar">
                <i data-lucide="panel-left-close" class="w-4 h-4"></i>
            </button>
        </div>

        <!-- Navigation Groups -->
        <nav class="flex-1 px-2.5 py-4 space-y-5 overflow-y-auto">
            <!-- Overview -->
            <div>
                <p class="app-sidebar-expanded-only px-3 text-[11px] font-medium text-white/45 mb-1.5">Overview</p>
                <div class="space-y-1">
                    @php $isDash = request()->routeIs('dashboard'); @endphp
                    <a href="{{ route('dashboard') }}"
                       title="Dashboard"
                       aria-label="Dashboard"
                       aria-current="{{ $isDash ? 'page' : 'false' }}"
                       class="app-sidebar-link relative flex items-center gap-3 min-h-[40px] px-3 rounded-[8px] text-[14px] font-medium transition-colors duration-[150ms] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD426] {{ $isDash ? 'bg-[#1F1F24] text-white font-semibold' : 'text-white/75 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        @if($isDash)<span class="absolute left-0 top-2 bottom-2 w-[3px] rounded-r-full bg-[#FFD426]" aria-hidden="true"></span>@endif
                        <i data-lucide="layout-grid" class="w-[18px] h-[18px] shrink-0 {{ $isDash ? 'text-[#FFD426]' : '' }}"></i>
                        <span class="app-sidebar-expanded-only truncate">Dashboard</span>
                    </a>
                </div>
            </div>

            <!-- Publishing -->
            <div>
                <p class="app-sidebar-expanded-only px-3 text-[11px] font-medium text-white/45 mb-1.5">Publishing</p>
                <div class="space-y-1">
                    @php $isStudio = request()->routeIs('content.create'); @endphp
                    <a href="{{ route('content.create') }}"
                       title="Content Studio"
                       aria-label="Content Studio"
                       aria-current="{{ $isStudio ? 'page' : 'false' }}"
                       class="app-sidebar-link relative flex items-center gap-3 min-h-[40px] px-3 rounded-[8px] text-[14px] font-medium transition-colors duration-[150ms] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD426] {{ $isStudio ? 'bg-[#1F1F24] text-white font-semibold' : 'text-white/75 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        @if($isStudio)<span class="absolute left-0 top-2 bottom-2 w-[3px] rounded-r-full bg-[#FFD426]" aria-hidden="true"></span>@endif
                        <i data-lucide="pen-square" class="w-[18px] h-[18px] shrink-0 {{ $isStudio ? 'text-[#FFD426]' : '' }}"></i>
                        <span class="app-sidebar-expanded-only truncate">Content Studio</span>
                    </a>

                    @php $isAllPosts = request()->routeIs('content.index') || request()->routeIs('content.edit'); @endphp
                    <a href="{{ route('content.index') }}"
                       title="All Posts"
                       aria-label="All Posts"
                       aria-current="{{ $isAllPosts ? 'page' : 'false' }}"
                       class="app-sidebar-link relative flex items-center gap-3 min-h-[40px] px-3 rounded-[8px] text-[14px] font-medium transition-colors duration-[150ms] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD426] {{ $isAllPosts ? 'bg-[#1F1F24] text-white font-semibold' : 'text-white/75 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        @if($isAllPosts)<span class="absolute left-0 top-2 bottom-2 w-[3px] rounded-r-full bg-[#FFD426]" aria-hidden="true"></span>@endif
                        <i data-lucide="file-text" class="w-[18px] h-[18px] shrink-0 {{ $isAllPosts ? 'text-[#FFD426]' : '' }}"></i>
                        <span class="app-sidebar-expanded-only truncate">All Posts</span>
                    </a>

                    @php $isCal = request()->routeIs('calendar.*'); @endphp
                    <a href="{{ route('calendar.index') }}"
                       title="Calendar"
                       aria-label="Calendar"
                       aria-current="{{ $isCal ? 'page' : 'false' }}"
                       class="app-sidebar-link relative flex items-center gap-3 min-h-[40px] px-3 rounded-[8px] text-[14px] font-medium transition-colors duration-[150ms] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD426] {{ $isCal ? 'bg-[#1F1F24] text-white font-semibold' : 'text-white/75 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        @if($isCal)<span class="absolute left-0 top-2 bottom-2 w-[3px] rounded-r-full bg-[#FFD426]" aria-hidden="true"></span>@endif
                        <i data-lucide="calendar" class="w-[18px] h-[18px] shrink-0 {{ $isCal ? 'text-[#FFD426]' : '' }}"></i>
                        <span class="app-sidebar-expanded-only truncate">Calendar</span>
                    </a>

                    @can('approve', App\Models\Content::class)
                    @php $isApprovals = request()->routeIs('approvals.*'); @endphp
                    <a href="{{ route('approvals.index') }}"
                       title="Approvals"
                       aria-label="Approvals"
                       aria-current="{{ $isApprovals ? 'page' : 'false' }}"
                       class="app-sidebar-link relative flex items-center justify-between gap-2 min-h-[40px] px-3 rounded-[8px] text-[14px] font-medium transition-colors duration-[150ms] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD426] {{ $isApprovals ? 'bg-[#1F1F24] text-white font-semibold' : 'text-white/75 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        @if($isApprovals)<span class="absolute left-0 top-2 bottom-2 w-[3px] rounded-r-full bg-[#FFD426]" aria-hidden="true"></span>@endif
                        <div class="app-sidebar-link-inner flex items-center gap-3 min-w-0">
                            <i data-lucide="check-circle-2" class="w-[18px] h-[18px] shrink-0 {{ $isApprovals ? 'text-[#FFD426]' : '' }}"></i>
                            <span class="app-sidebar-expanded-only truncate">Approvals</span>
                        </div>
                        @if($pendingCount > 0)
                            <span class="app-sidebar-expanded-only px-1.5 py-0.5 text-[11px] font-semibold rounded-[6px] tabular-nums bg-[#FFD426] text-[#111114] inline-flex">{{ $pendingCount }}</span>
                        @endif
                    </a>
                    @endcan

                    @php $isQueue = request()->routeIs('publishing.queue'); @endphp
                    <a href="{{ route('publishing.queue') }}"
                       title="Publishing Queue"
                       aria-label="Publishing Queue"
                       aria-current="{{ $isQueue ? 'page' : 'false' }}"
                       class="app-sidebar-link relative flex items-center gap-3 min-h-[40px] px-3 rounded-[8px] text-[14px] font-medium transition-colors duration-[150ms] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD426] {{ $isQueue ? 'bg-[#1F1F24] text-white font-semibold' : 'text-white/75 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        @if($isQueue)<span class="absolute left-0 top-2 bottom-2 w-[3px] rounded-r-full bg-[#FFD426]" aria-hidden="true"></span>@endif
                        <i data-lucide="layers" class="w-[18px] h-[18px] shrink-0 {{ $isQueue ? 'text-[#FFD426]' : '' }}"></i>
                        <span class="app-sidebar-expanded-only truncate">Publishing Queue</span>
                    </a>

                    @php $isDrafts = request()->routeIs('content.drafts'); @endphp
                    <a href="{{ route('content.drafts') }}"
                       title="Drafts"
                       aria-label="Drafts"
                       aria-current="{{ $isDrafts ? 'page' : 'false' }}"
                       class="app-sidebar-link relative flex items-center gap-3 min-h-[40px] px-3 rounded-[8px] text-[14px] font-medium transition-colors duration-[150ms] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD426] {{ $isDrafts ? 'bg-[#1F1F24] text-white font-semibold' : 'text-white/75 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        @if($isDrafts)<span class="absolute left-0 top-2 bottom-2 w-[3px] rounded-r-full bg-[#FFD426]" aria-hidden="true"></span>@endif
                        <i data-lucide="file-edit" class="w-[18px] h-[18px] shrink-0 {{ $isDrafts ? 'text-[#FFD426]' : '' }}"></i>
                        <span class="app-sidebar-expanded-only truncate">Drafts</span>
                    </a>

                    @php $isPub = request()->routeIs('publishing.published'); @endphp
                    <a href="{{ route('publishing.published') }}"
                       title="Published"
                       aria-label="Published"
                       aria-current="{{ $isPub ? 'page' : 'false' }}"
                       class="app-sidebar-link relative flex items-center gap-3 min-h-[40px] px-3 rounded-[8px] text-[14px] font-medium transition-colors duration-[150ms] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD426] {{ $isPub ? 'bg-[#1F1F24] text-white font-semibold' : 'text-white/75 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        @if($isPub)<span class="absolute left-0 top-2 bottom-2 w-[3px] rounded-r-full bg-[#FFD426]" aria-hidden="true"></span>@endif
                        <i data-lucide="send" class="w-[18px] h-[18px] shrink-0 {{ $isPub ? 'text-[#FFD426]' : '' }}"></i>
                        <span class="app-sidebar-expanded-only truncate">Published</span>
                    </a>

                    @can('content.publish')
                    @php $isFailed = request()->routeIs('publishing.failed'); @endphp
                    <a href="{{ route('publishing.failed') }}"
                       title="Failed Posts"
                       aria-label="Failed Posts"
                       aria-current="{{ $isFailed ? 'page' : 'false' }}"
                       class="app-sidebar-link relative flex items-center justify-between gap-2 min-h-[40px] px-3 rounded-[8px] text-[14px] font-medium transition-colors duration-[150ms] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD426] {{ $isFailed ? 'bg-[#1F1F24] text-white font-semibold' : 'text-white/75 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        @if($isFailed)<span class="absolute left-0 top-2 bottom-2 w-[3px] rounded-r-full bg-[#FFD426]" aria-hidden="true"></span>@endif
                        <div class="app-sidebar-link-inner flex items-center gap-3 min-w-0">
                            <i data-lucide="alert-octagon" class="w-[18px] h-[18px] shrink-0 {{ $isFailed ? 'text-[#FFD426]' : '' }}"></i>
                            <span class="app-sidebar-expanded-only truncate">Failed Posts</span>
                        </div>
                        @if($failedCount > 0)
                            <span class="app-sidebar-expanded-only px-1.5 py-0.5 text-[11px] font-semibold rounded-[6px] tabular-nums bg-[#DC2626] text-white inline-flex">{{ $failedCount }}</span>
                        @endif
                    </a>
                    @endcan
                </div>
            </div>

            <!-- Assets -->
            <div>
                <p class="app-sidebar-expanded-only px-3 text-[11px] font-medium text-white/45 mb-1.5">Assets</p>
                <div class="space-y-1">
                    @php $isMedia = request()->routeIs('media.*'); @endphp
                    <a href="{{ route('media.index') }}"
                       title="Media Library"
                       aria-label="Media Library"
                       aria-current="{{ $isMedia ? 'page' : 'false' }}"
                       class="app-sidebar-link relative flex items-center gap-3 min-h-[40px] px-3 rounded-[8px] text-[14px] font-medium transition-colors duration-[150ms] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD426] {{ $isMedia ? 'bg-[#1F1F24] text-white font-semibold' : 'text-white/75 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        @if($isMedia)<span class="absolute left-0 top-2 bottom-2 w-[3px] rounded-r-full bg-[#FFD426]" aria-hidden="true"></span>@endif
                        <i data-lucide="image" class="w-[18px] h-[18px] shrink-0 {{ $isMedia ? 'text-[#FFD426]' : '' }}"></i>
                        <span class="app-sidebar-expanded-only truncate">Media Library</span>
                    </a>

                    @can('content.approve')
                    @php $isTemplates = request()->routeIs('settings.content'); @endphp
                    <a href="{{ route('settings.content') }}"
                       title="Templates"
                       aria-label="Templates"
                       aria-current="{{ $isTemplates ? 'page' : 'false' }}"
                       class="app-sidebar-link relative flex items-center gap-3 min-h-[40px] px-3 rounded-[8px] text-[14px] font-medium transition-colors duration-[150ms] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD426] {{ $isTemplates ? 'bg-[#1F1F24] text-white font-semibold' : 'text-white/75 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        @if($isTemplates)<span class="absolute left-0 top-2 bottom-2 w-[3px] rounded-r-full bg-[#FFD426]" aria-hidden="true"></span>@endif
                        <i data-lucide="hash" class="w-[18px] h-[18px] shrink-0 {{ $isTemplates ? 'text-[#FFD426]' : '' }}"></i>
                        <span class="app-sidebar-expanded-only truncate">Templates</span>
                    </a>
                    @endcan
                </div>
            </div>

            <!-- Public Showcase CMS -->
            <div>
                <p class="app-sidebar-expanded-only px-3 text-[11px] font-medium text-white/45 mb-1.5">Company Website</p>
                <div class="space-y-1">
                    @if($user->hasAnyRole(['Super Admin', 'Admin']))
                    @php $isManageSite = request()->routeIs('manage.site.*'); @endphp
                    <a href="{{ route('manage.site.edit') }}"
                       title="Website Content"
                       aria-label="Website Content"
                       aria-current="{{ $isManageSite ? 'page' : 'false' }}"
                       class="app-sidebar-link relative flex items-center gap-3 min-h-[40px] px-3 rounded-[8px] text-[14px] font-medium transition-colors duration-[150ms] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD426] {{ $isManageSite ? 'bg-[#1F1F24] text-white font-semibold' : 'text-white/75 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        @if($isManageSite)<span class="absolute left-0 top-2 bottom-2 w-[3px] rounded-r-full bg-[#FFD426]" aria-hidden="true"></span>@endif
                        <i data-lucide="layout-template" class="w-[18px] h-[18px] shrink-0 {{ $isManageSite ? 'text-[#FFD426]' : '' }}"></i>
                        <span class="app-sidebar-expanded-only truncate">Site Content</span>
                    </a>

                    @php $isManageLegal = request()->routeIs('manage.legal.*'); @endphp
                    <a href="{{ route('manage.legal.edit') }}"
                       title="Legal & Policies CMS"
                       aria-label="Legal & Policies CMS"
                       aria-current="{{ $isManageLegal ? 'page' : 'false' }}"
                       class="app-sidebar-link relative flex items-center gap-3 min-h-[40px] px-3 rounded-[8px] text-[14px] font-medium transition-colors duration-[150ms] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD426] {{ $isManageLegal ? 'bg-[#1F1F24] text-white font-semibold' : 'text-white/75 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        @if($isManageLegal)<span class="absolute left-0 top-2 bottom-2 w-[3px] rounded-r-full bg-[#FFD426]" aria-hidden="true"></span>@endif
                        <i data-lucide="scale" class="w-[18px] h-[18px] shrink-0 {{ $isManageLegal ? 'text-[#FFD426]' : '' }}"></i>
                        <span class="app-sidebar-expanded-only truncate">Legal &amp; Policies</span>
                    </a>
                    @endif

                    @php $isManagePortfolio = request()->routeIs('manage.portfolio.*'); @endphp
                    <a href="{{ route('manage.portfolio.index') }}"
                       title="Portfolio Work"
                       aria-label="Portfolio Work"
                       aria-current="{{ $isManagePortfolio ? 'page' : 'false' }}"
                       class="app-sidebar-link relative flex items-center gap-3 min-h-[40px] px-3 rounded-[8px] text-[14px] font-medium transition-colors duration-[150ms] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD426] {{ $isManagePortfolio ? 'bg-[#1F1F24] text-white font-semibold' : 'text-white/75 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        @if($isManagePortfolio)<span class="absolute left-0 top-2 bottom-2 w-[3px] rounded-r-full bg-[#FFD426]" aria-hidden="true"></span>@endif
                        <i data-lucide="briefcase" class="w-[18px] h-[18px] shrink-0 {{ $isManagePortfolio ? 'text-[#FFD426]' : '' }}"></i>
                        <span class="app-sidebar-expanded-only truncate">Portfolio</span>
                    </a>

                    @php $isManageVideos = request()->routeIs('manage.videos.*'); @endphp
                    <a href="{{ route('manage.videos.index') }}"
                       title="Videos Showcase"
                       aria-label="Videos Showcase"
                       aria-current="{{ $isManageVideos ? 'page' : 'false' }}"
                       class="app-sidebar-link relative flex items-center gap-3 min-h-[40px] px-3 rounded-[8px] text-[14px] font-medium transition-colors duration-[150ms] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD426] {{ $isManageVideos ? 'bg-[#1F1F24] text-white font-semibold' : 'text-white/75 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        @if($isManageVideos)<span class="absolute left-0 top-2 bottom-2 w-[3px] rounded-r-full bg-[#FFD426]" aria-hidden="true"></span>@endif
                        <i data-lucide="film" class="w-[18px] h-[18px] shrink-0 {{ $isManageVideos ? 'text-[#FFD426]' : '' }}"></i>
                        <span class="app-sidebar-expanded-only truncate">Videos</span>
                    </a>

                    @php $isManageBlogs = request()->routeIs('manage.blogs.*'); @endphp
                    <a href="{{ route('manage.blogs.index') }}"
                       title="Blogs & Journal"
                       aria-label="Blogs & Journal"
                       aria-current="{{ $isManageBlogs ? 'page' : 'false' }}"
                       class="app-sidebar-link relative flex items-center gap-3 min-h-[40px] px-3 rounded-[8px] text-[14px] font-medium transition-colors duration-[150ms] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD426] {{ $isManageBlogs ? 'bg-[#1F1F24] text-white font-semibold' : 'text-white/75 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        @if($isManageBlogs)<span class="absolute left-0 top-2 bottom-2 w-[3px] rounded-r-full bg-[#FFD426]" aria-hidden="true"></span>@endif
                        <i data-lucide="book-open" class="w-[18px] h-[18px] shrink-0 {{ $isManageBlogs ? 'text-[#FFD426]' : '' }}"></i>
                        <span class="app-sidebar-expanded-only truncate">Blogs</span>
                    </a>

                    <a href="{{ route('public.home') }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       title="View Public Site"
                       aria-label="View Public Site"
                       class="app-sidebar-link relative flex items-center gap-3 min-h-[40px] px-3 rounded-[8px] text-[14px] font-medium text-white/60 hover:bg-[#1F1F24]/75 hover:text-[#FFD426] transition-colors duration-[150ms] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD426]">
                        <i data-lucide="external-link" class="w-[18px] h-[18px] shrink-0"></i>
                        <span class="app-sidebar-expanded-only truncate">View live site</span>
                    </a>
                </div>
            </div>

            <!-- Channels & Insights -->
            @if($user->can('social_accounts.view') || $user->can('analytics.view'))
            <div>
                <p class="app-sidebar-expanded-only px-3 text-[11px] font-medium text-white/45 mb-1.5">Channels & Insights</p>
                <div class="space-y-1">
                    @can('social_accounts.view')
                    @php $isAccounts = request()->routeIs('social.accounts'); @endphp
                    <a href="{{ route('social.accounts') }}"
                       title="Connected Accounts"
                       aria-label="Connected Accounts"
                       aria-current="{{ $isAccounts ? 'page' : 'false' }}"
                       class="app-sidebar-link relative flex items-center gap-3 min-h-[40px] px-3 rounded-[8px] text-[14px] font-medium transition-colors duration-[150ms] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD426] {{ $isAccounts ? 'bg-[#1F1F24] text-white font-semibold' : 'text-white/75 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        @if($isAccounts)<span class="absolute left-0 top-2 bottom-2 w-[3px] rounded-r-full bg-[#FFD426]" aria-hidden="true"></span>@endif
                        <i data-lucide="link-2" class="w-[18px] h-[18px] shrink-0 {{ $isAccounts ? 'text-[#FFD426]' : '' }}"></i>
                        <span class="app-sidebar-expanded-only truncate">Accounts</span>
                    </a>
                    @can('settings.manage')
                    @php $isIntegrations = request()->routeIs('social.integrations'); @endphp
                    <a href="{{ route('social.integrations') }}"
                       title="Integrations"
                       aria-label="Integrations"
                       aria-current="{{ $isIntegrations ? 'page' : 'false' }}"
                       class="app-sidebar-link relative flex items-center gap-3 min-h-[40px] px-3 rounded-[8px] text-[14px] font-medium transition-colors duration-[150ms] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD426] {{ $isIntegrations ? 'bg-[#1F1F24] text-white font-semibold' : 'text-white/75 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        @if($isIntegrations)<span class="absolute left-0 top-2 bottom-2 w-[3px] rounded-r-full bg-[#FFD426]" aria-hidden="true"></span>@endif
                        <i data-lucide="sliders" class="w-[18px] h-[18px] shrink-0 {{ $isIntegrations ? 'text-[#FFD426]' : '' }}"></i>
                        <span class="app-sidebar-expanded-only truncate">Integrations</span>
                    </a>
                    @endcan
                    @endcan

                    @can('analytics.view')
                    @php $isAnalytics = request()->routeIs('analytics.*'); @endphp
                    <a href="{{ route('analytics.index') }}"
                       title="Analytics"
                       aria-label="Analytics"
                       aria-current="{{ $isAnalytics ? 'page' : 'false' }}"
                       class="app-sidebar-link relative flex items-center gap-3 min-h-[40px] px-3 rounded-[8px] text-[14px] font-medium transition-colors duration-[150ms] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD426] {{ $isAnalytics ? 'bg-[#1F1F24] text-white font-semibold' : 'text-white/75 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        @if($isAnalytics)<span class="absolute left-0 top-2 bottom-2 w-[3px] rounded-r-full bg-[#FFD426]" aria-hidden="true"></span>@endif
                        <i data-lucide="bar-chart-2" class="w-[18px] h-[18px] shrink-0 {{ $isAnalytics ? 'text-[#FFD426]' : '' }}"></i>
                        <span class="app-sidebar-expanded-only truncate">Analytics</span>
                    </a>
                    @endcan
                </div>
            </div>
            @endif

            <!-- Workspace & Preferences -->
            <div>
                <p class="app-sidebar-expanded-only px-3 text-[11px] font-medium text-white/45 mb-1.5">{{ $user->hasAnyRole(['Super Admin', 'Admin']) ? 'Administration' : 'Workspace' }}</p>
                <div class="space-y-1">
                    @can('users.view')
                    @php $isTeam = request()->routeIs('team.index'); @endphp
                    <a href="{{ route('team.index') }}"
                       title="Team Members"
                       aria-label="Team Members"
                       aria-current="{{ $isTeam ? 'page' : 'false' }}"
                       class="app-sidebar-link relative flex items-center gap-3 min-h-[40px] px-3 rounded-[8px] text-[14px] font-medium transition-colors duration-[150ms] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD426] {{ $isTeam ? 'bg-[#1F1F24] text-white font-semibold' : 'text-white/75 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        @if($isTeam)<span class="absolute left-0 top-2 bottom-2 w-[3px] rounded-r-full bg-[#FFD426]" aria-hidden="true"></span>@endif
                        <i data-lucide="users" class="w-[18px] h-[18px] shrink-0 {{ $isTeam ? 'text-[#FFD426]' : '' }}"></i>
                        <span class="app-sidebar-expanded-only truncate">Team Members</span>
                    </a>

                    @php $isCreators = request()->routeIs('team.creators'); @endphp
                    <a href="{{ route('team.creators') }}"
                       title="Creators"
                       aria-label="Creators"
                       aria-current="{{ $isCreators ? 'page' : 'false' }}"
                       class="app-sidebar-link relative flex items-center gap-3 min-h-[40px] px-3 rounded-[8px] text-[14px] font-medium transition-colors duration-[150ms] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD426] {{ $isCreators ? 'bg-[#1F1F24] text-white font-semibold' : 'text-white/75 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        @if($isCreators)<span class="absolute left-0 top-2 bottom-2 w-[3px] rounded-r-full bg-[#FFD426]" aria-hidden="true"></span>@endif
                        <i data-lucide="pen-tool" class="w-[18px] h-[18px] shrink-0 {{ $isCreators ? 'text-[#FFD426]' : '' }}"></i>
                        <span class="app-sidebar-expanded-only truncate">Creators</span>
                    </a>

                    @php $isActivity = request()->routeIs('activity.*'); @endphp
                    <a href="{{ route('activity.index') }}"
                       title="Audit Logs"
                       aria-label="Audit Logs"
                       aria-current="{{ $isActivity ? 'page' : 'false' }}"
                       class="app-sidebar-link relative flex items-center gap-3 min-h-[40px] px-3 rounded-[8px] text-[14px] font-medium transition-colors duration-[150ms] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD426] {{ $isActivity ? 'bg-[#1F1F24] text-white font-semibold' : 'text-white/75 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        @if($isActivity)<span class="absolute left-0 top-2 bottom-2 w-[3px] rounded-r-full bg-[#FFD426]" aria-hidden="true"></span>@endif
                        <i data-lucide="shield-check" class="w-[18px] h-[18px] shrink-0 {{ $isActivity ? 'text-[#FFD426]' : '' }}"></i>
                        <span class="app-sidebar-expanded-only truncate">Audit Logs</span>
                    </a>
                    @endcan

                    @php $isSettings = request()->routeIs('settings.*') && !request()->routeIs('settings.content'); @endphp
                    <a href="{{ route('settings.profile') }}"
                       title="Settings"
                       aria-label="Settings"
                       aria-current="{{ $isSettings ? 'page' : 'false' }}"
                       class="app-sidebar-link relative flex items-center gap-3 min-h-[40px] px-3 rounded-[8px] text-[14px] font-medium transition-colors duration-[150ms] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD426] {{ $isSettings ? 'bg-[#1F1F24] text-white font-semibold' : 'text-white/75 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        @if($isSettings)<span class="absolute left-0 top-2 bottom-2 w-[3px] rounded-r-full bg-[#FFD426]" aria-hidden="true"></span>@endif
                        <i data-lucide="settings" class="w-[18px] h-[18px] shrink-0 {{ $isSettings ? 'text-[#FFD426]' : '' }}"></i>
                        <span class="app-sidebar-expanded-only truncate">Settings</span>
                    </a>
                </div>
            </div>
        </nav>

        <!-- Sidebar Footer / Profile -->
        <div class="p-2.5 border-t border-white/10 bg-[#09090B]">
            <div class="app-sidebar-footer-card flex items-center justify-between gap-2 p-2 rounded-[10px] bg-white/5">
                <div class="flex items-center gap-2.5 min-w-0">
                    <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="w-8 h-8 rounded-full shrink-0 border border-white/15 object-cover">
                    <div class="app-sidebar-expanded-only min-w-0">
                        <span class="text-[13px] font-medium text-white block truncate">{{ $user->name }}</span>
                        <span class="text-[11px] text-[#A1A1AA] block truncate">{{ $user->getRoleNames()->first() ?? 'Member' }}</span>
                    </div>
                </div>
                <form action="{{ route('logout') }}" method="POST" class="app-sidebar-expanded-only">
                    @csrf
                    <button type="submit"
                            class="w-8 h-8 rounded-[8px] inline-flex items-center justify-center text-white/65 hover:text-[#FFD426] hover:bg-white/10 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD426]"
                            aria-label="Sign out"
                            title="Sign out">
                        <i data-lucide="log-out" class="w-4 h-4"></i>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <!-- MOBILE & TABLET HAMBURGER SLIDE-OUT DRAWER (Black #111114) -->
    <div x-show="mobileMenuOpen"
         x-cloak
         @keydown.escape.window="mobileMenuOpen = false"
         role="dialog"
         aria-modal="true"
         aria-label="Navigation menu"
         class="lg:hidden fixed inset-0 z-50 flex">
        <div class="fixed inset-0 bg-[#09090B]/60 transition-opacity duration-[220ms]"
             x-show="mobileMenuOpen"
             x-transition:enter="ease-out duration-[220ms]"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="ease-in duration-[180ms]"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click="mobileMenuOpen = false"></div>

        <div class="relative w-[280px] max-w-[85vw] bg-[#111114] text-white h-full flex flex-col z-10 overflow-y-auto shadow-2xl border-r border-[#1F1F24]"
             x-show="mobileMenuOpen"
             x-transition:enter="ease-out duration-[240ms]"
             x-transition:enter-start="-translate-x-full"
             x-transition:enter-end="translate-x-0"
             x-transition:leave="ease-in duration-[180ms]"
             x-transition:leave-start="translate-x-0"
             x-transition:leave-end="-translate-x-full">
            <div class="h-14 flex items-center justify-between px-4 border-b border-white/10 shrink-0">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-[9px] bg-[#FFD426] text-[#111114] flex items-center justify-center">
                        <i data-lucide="share-2" class="w-4 h-4"></i>
                    </div>
                    <span class="font-semibold text-[15px] text-white">SocialHub</span>
                </div>
                <button type="button"
                        @click="mobileMenuOpen = false"
                        class="w-10 h-10 rounded-[8px] inline-flex items-center justify-center text-white/75 hover:text-[#FFD426] hover:bg-[#1F1F24]"
                        aria-label="Close navigation menu">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <nav class="flex-1 p-3 space-y-5 overflow-y-auto text-[14px]">
                <div class="space-y-1">
                    <p class="px-3 text-[11px] font-medium text-white/45 mb-1">Workspace</p>
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 min-h-[44px] px-3 rounded-[8px] {{ request()->routeIs('dashboard') ? 'bg-[#1F1F24] text-[#FFD426] font-semibold' : 'text-white/80 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        <i data-lucide="layout-grid" class="w-[18px] h-[18px]"></i><span>Dashboard</span>
                    </a>
                    <a href="{{ route('content.create') }}" class="flex items-center gap-3 min-h-[44px] px-3 rounded-[8px] {{ request()->routeIs('content.create') ? 'bg-[#1F1F24] text-[#FFD426] font-semibold' : 'text-white/80 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        <i data-lucide="pen-square" class="w-[18px] h-[18px]"></i><span>Content Studio</span>
                    </a>
                    <a href="{{ route('content.index') }}" class="flex items-center gap-3 min-h-[44px] px-3 rounded-[8px] {{ request()->routeIs('content.index') || request()->routeIs('content.edit') ? 'bg-[#1F1F24] text-[#FFD426] font-semibold' : 'text-white/80 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        <i data-lucide="file-text" class="w-[18px] h-[18px]"></i><span>All Posts</span>
                    </a>
                    <a href="{{ route('content.drafts') }}" class="flex items-center gap-3 min-h-[44px] px-3 rounded-[8px] {{ request()->routeIs('content.drafts') ? 'bg-[#1F1F24] text-[#FFD426] font-semibold' : 'text-white/80 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        <i data-lucide="file-edit" class="w-[18px] h-[18px]"></i><span>Drafts</span>
                    </a>
                    <a href="{{ route('calendar.index') }}" class="flex items-center gap-3 min-h-[44px] px-3 rounded-[8px] {{ request()->routeIs('calendar.*') ? 'bg-[#1F1F24] text-[#FFD426] font-semibold' : 'text-white/80 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        <i data-lucide="calendar" class="w-[18px] h-[18px]"></i><span>Calendar</span>
                    </a>
                    @can('approve', App\Models\Content::class)
                    <a href="{{ route('approvals.index') }}" class="flex items-center justify-between min-h-[44px] px-3 rounded-[8px] {{ request()->routeIs('approvals.*') ? 'bg-[#1F1F24] text-[#FFD426] font-semibold' : 'text-white/80 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        <span class="flex items-center gap-3"><i data-lucide="check-circle-2" class="w-[18px] h-[18px]"></i><span>Approvals</span></span>
                        @if($pendingCount > 0)<span class="px-2 py-0.5 text-[11px] font-semibold rounded-[6px] bg-[#FFD426] text-[#111114]">{{ $pendingCount }}</span>@endif
                    </a>
                    @endcan
                    <a href="{{ route('publishing.queue') }}" class="flex items-center gap-3 min-h-[44px] px-3 rounded-[8px] {{ request()->routeIs('publishing.queue') ? 'bg-[#1F1F24] text-[#FFD426] font-semibold' : 'text-white/80 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        <i data-lucide="layers" class="w-[18px] h-[18px]"></i><span>Publishing Queue</span>
                    </a>
                    <a href="{{ route('publishing.published') }}" class="flex items-center gap-3 min-h-[44px] px-3 rounded-[8px] {{ request()->routeIs('publishing.published') ? 'bg-[#1F1F24] text-[#FFD426] font-semibold' : 'text-white/80 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        <i data-lucide="send" class="w-[18px] h-[18px]"></i><span>Published Posts</span>
                    </a>
                    @can('content.publish')
                    <a href="{{ route('publishing.failed') }}" class="flex items-center justify-between min-h-[44px] px-3 rounded-[8px] {{ request()->routeIs('publishing.failed') ? 'bg-[#1F1F24] text-[#FFD426] font-semibold' : 'text-white/80 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        <span class="flex items-center gap-3"><i data-lucide="alert-octagon" class="w-[18px] h-[18px]"></i><span>Failed Posts</span></span>
                        @if($failedCount > 0)<span class="px-2 py-0.5 text-[11px] font-semibold rounded-[6px] bg-[#DC2626] text-white">{{ $failedCount }}</span>@endif
                    </a>
                    @endcan
                    <a href="{{ route('media.index') }}" class="flex items-center gap-3 min-h-[44px] px-3 rounded-[8px] {{ request()->routeIs('media.*') ? 'bg-[#1F1F24] text-[#FFD426] font-semibold' : 'text-white/80 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        <i data-lucide="image" class="w-[18px] h-[18px]"></i><span>Media Library</span>
                    </a>
                </div>

                <div class="space-y-1 pt-2 border-t border-white/10">
                    <p class="px-3 text-[11px] font-medium text-white/45 mb-1">Company Website</p>
                    @if($user->hasAnyRole(['Super Admin', 'Admin']))
                    <a href="{{ route('manage.site.edit') }}" class="flex items-center gap-3 min-h-[44px] px-3 rounded-[8px] {{ request()->routeIs('manage.site.*') ? 'bg-[#1F1F24] text-[#FFD426] font-semibold' : 'text-white/80 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        <i data-lucide="layout-template" class="w-[18px] h-[18px]"></i><span>Site Content</span>
                    </a>
                    <a href="{{ route('manage.legal.edit') }}" class="flex items-center gap-3 min-h-[44px] px-3 rounded-[8px] {{ request()->routeIs('manage.legal.*') ? 'bg-[#1F1F24] text-[#FFD426] font-semibold' : 'text-white/80 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        <i data-lucide="scale" class="w-[18px] h-[18px]"></i><span>Legal &amp; Policies</span>
                    </a>
                    @endif
                    <a href="{{ route('manage.portfolio.index') }}" class="flex items-center gap-3 min-h-[44px] px-3 rounded-[8px] {{ request()->routeIs('manage.portfolio.*') ? 'bg-[#1F1F24] text-[#FFD426] font-semibold' : 'text-white/80 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        <i data-lucide="briefcase" class="w-[18px] h-[18px]"></i><span>Portfolio</span>
                    </a>
                    <a href="{{ route('manage.videos.index') }}" class="flex items-center gap-3 min-h-[44px] px-3 rounded-[8px] {{ request()->routeIs('manage.videos.*') ? 'bg-[#1F1F24] text-[#FFD426] font-semibold' : 'text-white/80 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        <i data-lucide="film" class="w-[18px] h-[18px]"></i><span>Videos</span>
                    </a>
                    <a href="{{ route('manage.blogs.index') }}" class="flex items-center gap-3 min-h-[44px] px-3 rounded-[8px] {{ request()->routeIs('manage.blogs.*') ? 'bg-[#1F1F24] text-[#FFD426] font-semibold' : 'text-white/80 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        <i data-lucide="book-open" class="w-[18px] h-[18px]"></i><span>Blogs</span>
                    </a>
                    <a href="{{ route('public.home') }}" target="_blank" rel="noopener noreferrer" class="flex items-center gap-3 min-h-[44px] px-3 rounded-[8px] text-white/70 hover:bg-[#1F1F24]/75 hover:text-[#FFD426]">
                        <i data-lucide="external-link" class="w-[18px] h-[18px]"></i><span>View live site</span>
                    </a>
                </div>

                <div class="space-y-1 pt-2 border-t border-white/10">
                    <p class="px-3 text-[11px] font-medium text-white/45 mb-1">{{ $user->hasAnyRole(['Super Admin', 'Admin']) ? 'Organization' : 'Workspace' }}</p>
                    @can('social_accounts.view')
                    <a href="{{ route('social.accounts') }}" class="flex items-center gap-3 min-h-[44px] px-3 rounded-[8px] {{ request()->routeIs('social.accounts') ? 'bg-[#1F1F24] text-[#FFD426] font-semibold' : 'text-white/80 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        <i data-lucide="link-2" class="w-[18px] h-[18px]"></i><span>Connected Accounts</span>
                    </a>
                    @endcan
                    @can('settings.manage')
                    <a href="{{ route('social.integrations') }}" class="flex items-center gap-3 min-h-[44px] px-3 rounded-[8px] {{ request()->routeIs('social.integrations') ? 'bg-[#1F1F24] text-[#FFD426] font-semibold' : 'text-white/80 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        <i data-lucide="sliders" class="w-[18px] h-[18px]"></i><span>API Integrations</span>
                    </a>
                    @endcan
                    @can('analytics.view')
                    <a href="{{ route('analytics.index') }}" class="flex items-center gap-3 min-h-[44px] px-3 rounded-[8px] {{ request()->routeIs('analytics.*') ? 'bg-[#1F1F24] text-[#FFD426] font-semibold' : 'text-white/80 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        <i data-lucide="bar-chart-2" class="w-[18px] h-[18px]"></i><span>Analytics</span>
                    </a>
                    @endcan
                    @can('users.view')
                    <a href="{{ route('team.index') }}" class="flex items-center gap-3 min-h-[44px] px-3 rounded-[8px] {{ request()->routeIs('team.index') ? 'bg-[#1F1F24] text-[#FFD426] font-semibold' : 'text-white/80 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        <i data-lucide="users" class="w-[18px] h-[18px]"></i><span>Team Members</span>
                    </a>
                    <a href="{{ route('team.creators') }}" class="flex items-center gap-3 min-h-[44px] px-3 rounded-[8px] {{ request()->routeIs('team.creators') ? 'bg-[#1F1F24] text-[#FFD426] font-semibold' : 'text-white/80 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        <i data-lucide="pen-tool" class="w-[18px] h-[18px]"></i><span>Creators</span>
                    </a>
                    <a href="{{ route('activity.index') }}" class="flex items-center gap-3 min-h-[44px] px-3 rounded-[8px] {{ request()->routeIs('activity.*') ? 'bg-[#1F1F24] text-[#FFD426] font-semibold' : 'text-white/80 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        <i data-lucide="shield-check" class="w-[18px] h-[18px]"></i><span>Audit Logs</span>
                    </a>
                    @endcan
                    <a href="{{ route('settings.profile') }}" class="flex items-center gap-3 min-h-[44px] px-3 rounded-[8px] {{ request()->routeIs('settings.*') ? 'bg-[#1F1F24] text-[#FFD426] font-semibold' : 'text-white/80 hover:bg-[#1F1F24]/75 hover:text-white' }}">
                        <i data-lucide="settings" class="w-[18px] h-[18px]"></i><span>Settings</span>
                    </a>
                </div>
            </nav>

            <div class="p-3 border-t border-white/10 bg-[#09090B] safe-bottom">
                <div class="flex items-center gap-3 px-2 py-2 mb-2">
                    <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="w-9 h-9 rounded-full object-cover border border-white/15">
                    <div class="min-w-0">
                        <span class="text-[13px] font-medium text-white block truncate">{{ $user->name }}</span>
                        <span class="text-[11px] text-[#A1A1AA] block truncate">{{ $user->getRoleNames()->first() ?? 'Member' }}</span>
                    </div>
                </div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full min-h-[44px] flex items-center justify-center gap-2 text-[14px] font-medium text-[#FEF2F2] bg-[#DC2626]/20 hover:bg-[#DC2626]/30 rounded-[10px] transition-colors">
                        <i data-lucide="log-out" class="w-4 h-4"></i>
                        <span>Sign out</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- MAIN WORKSPACE -->
    <div class="flex-1 flex flex-col min-w-0 min-h-screen">
        <!-- Top Application Bar (White Surface) -->
        <header class="sticky top-0 z-20 h-14 md:h-16 bg-white border-b border-[#E4E4E7] px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-3 shrink-0">
            <div class="flex items-center gap-2.5 min-w-0">
                <button type="button"
                        @click="toggleSidebar()"
                        class="app-topbar-toggle items-center justify-center w-11 h-11 md:w-9 md:h-9 rounded-[10px] bg-[#111114] text-white md:bg-transparent md:text-[#52525B] md:hover:text-[#111114] md:hover:bg-[#F4F4F5] transition-colors shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#111114]"
                        aria-label="Toggle navigation menu"
                        :aria-expanded="(!sidebarCollapsed).toString()"
                        :title="sidebarCollapsed ? 'Expand sidebar' : 'Toggle navigation'">
                    <i data-lucide="menu" class="w-5 h-5 md:hidden text-[#FFD426]"></i>
                    <i data-lucide="panel-left-open" class="w-[18px] h-[18px] hidden md:block"></i>
                </button>

                <div class="min-w-0 flex items-center gap-2">
                    <h1 class="text-[16px] md:text-[18px] font-semibold text-[#111114] tracking-tight truncate">
                        @yield('page_title', 'Dashboard')
                    </h1>
                    @yield('page_subtitle')
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                <a href="{{ route('notifications.index') }}"
                   class="relative inline-flex items-center justify-center w-11 h-11 md:w-10 md:h-10 rounded-[10px] border border-[#E4E4E7] bg-white hover:bg-[#F4F4F5] text-[#52525B] hover:text-[#111114] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#111114]"
                   aria-label="Notifications{{ $unreadCount > 0 ? ' (' . $unreadCount . ' unread)' : '' }}"
                   title="Notifications">
                    <i data-lucide="bell" class="w-[18px] h-[18px]"></i>
                    @if($unreadCount > 0)
                        <span class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-[#FFD426] border border-[#EAB308] text-[#111114] text-[11px] font-bold flex items-center justify-center tabular-nums">{{ $unreadCount }}</span>
                    @endif
                </a>

                @can('content.create')
                <a href="{{ route('content.create') }}"
                   class="hidden sm:inline-flex btn-base btn-primary">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Create post</span>
                </a>
                @endcan

                <!-- Profile Dropdown -->
                <div class="hidden md:block relative" x-data="{ open: false }" @keydown.escape.window="open = false">
                    <button type="button"
                            @click="open = !open"
                            :aria-expanded="open"
                            aria-haspopup="menu"
                            class="inline-flex items-center gap-2 h-10 pl-1.5 pr-2.5 rounded-[10px] border border-[#E4E4E7] bg-white hover:bg-[#F4F4F5] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#111114]">
                        <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="w-7 h-7 rounded-full object-cover">
                        <span class="text-[13px] font-medium text-[#111114] hidden xl:inline max-w-[120px] truncate">{{ $user->name }}</span>
                        <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-[#71717A]"></i>
                    </button>

                    <div x-show="open"
                         x-cloak
                         @click.outside="open = false"
                         x-transition:enter="ease-out duration-[160ms]"
                         x-transition:enter-start="opacity-0 -translate-y-1 scale-[0.98]"
                         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                         x-transition:leave="ease-in duration-[120ms]"
                         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                         x-transition:leave-end="opacity-0 -translate-y-1 scale-[0.98]"
                         role="menu"
                         class="absolute right-0 mt-2 w-56 bg-white border border-[#E4E4E7] rounded-[12px] p-1.5 z-40"
                         style="box-shadow: var(--shadow-dropdown);">
                        <div class="px-3 py-2 border-b border-[#E4E4E7] mb-1">
                            <p class="text-[13px] font-semibold text-[#111114] truncate">{{ $user->name }}</p>
                            <p class="text-[12px] text-[#52525B] truncate">{{ $user->email }}</p>
                        </div>
                        <a href="{{ route('notifications.index') }}" role="menuitem" class="flex items-center gap-2.5 min-h-[40px] px-3 rounded-[8px] text-[13px] text-[#111114] hover:bg-[#F4F4F5]">
                            <i data-lucide="bell" class="w-4 h-4 text-[#52525B]"></i>
                            <span>Notifications</span>
                        </a>
                        <a href="{{ route('settings.profile') }}" role="menuitem" class="flex items-center gap-2.5 min-h-[40px] px-3 rounded-[8px] text-[13px] text-[#111114] hover:bg-[#F4F4F5]">
                            <i data-lucide="user-cog" class="w-4 h-4 text-[#52525B]"></i>
                            <span>Account & settings</span>
                        </a>
                        @can('settings.manage')
                        <a href="{{ route('settings.general') }}" role="menuitem" class="flex items-center gap-2.5 min-h-[40px] px-3 rounded-[8px] text-[13px] text-[#111114] hover:bg-[#F4F4F5]">
                            <i data-lucide="shield" class="w-4 h-4 text-[#52525B]"></i>
                            <span>Workspace governance</span>
                        </a>
                        @endcan
                        <div class="my-1 border-t border-[#E4E4E7]"></div>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" role="menuitem" class="w-full flex items-center gap-2.5 min-h-[40px] px-3 rounded-[8px] text-[13px] font-medium text-[#DC2626] hover:bg-[#FEF2F2] text-left">
                                <i data-lucide="log-out" class="w-4 h-4"></i>
                                <span>Sign out</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <!-- PAGE CONTENT -->
        <main class="flex-1 w-full px-4 sm:px-6 lg:px-8 py-4 sm:py-6 lg:py-8 pb-mobile-nav md:pb-10 min-w-0 page-enter">
            @if(session('success'))
                <div class="mb-5 p-3.5 sm:p-4 rounded-[12px] bg-[#ECFDF5] border border-[#BBF7D0] text-[#15803D] flex items-center justify-between gap-3 text-[13px] font-medium"
                     role="status"
                     x-data="{ show: true }" x-show="show"
                     x-transition:leave="transition ease-in duration-[150ms]"
                     x-transition:leave-end="opacity-0">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <i data-lucide="check-circle" class="w-[18px] h-[18px] shrink-0"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                    <button type="button" @click="show = false" aria-label="Dismiss notification" class="w-8 h-8 rounded-[8px] inline-flex items-center justify-center hover:bg-[#15803D]/10 shrink-0">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
            @endif

            @if(session('error'))
                <div class="mb-5 p-3.5 sm:p-4 rounded-[12px] bg-[#FEF2F2] border border-[#FECACA] text-[#DC2626] flex items-center justify-between gap-3 text-[13px] font-medium"
                     role="alert"
                     x-data="{ show: true }" x-show="show"
                     x-transition:leave="transition ease-in duration-[150ms]"
                     x-transition:leave-end="opacity-0">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <i data-lucide="alert-circle" class="w-[18px] h-[18px] shrink-0"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                    <button type="button" @click="show = false" aria-label="Dismiss error" class="w-8 h-8 rounded-[8px] inline-flex items-center justify-center hover:bg-[#DC2626]/10 shrink-0">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
            @endif

            @if($errors->any())
                <div class="mb-5 p-3.5 sm:p-4 rounded-[12px] bg-[#FEF2F2] border border-[#FECACA] text-[#DC2626] text-[13px]" role="alert">
                    <p class="font-semibold mb-1 flex items-center gap-2">
                        <i data-lucide="alert-triangle" class="w-4 h-4 shrink-0"></i>
                        <span>Please review the following:</span>
                    </p>
                    <ul class="list-disc list-inside space-y-0.5 text-[12px]">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <!-- MOBILE FIXED BOTTOM NAVIGATION -->
    <nav class="md:hidden fixed bottom-0 inset-x-0 bg-white border-t border-[#E4E4E7] px-2 pt-1.5 safe-bottom z-30"
         aria-label="Mobile navigation">
        <div class="grid grid-cols-5 gap-1">
            @php $mHome = request()->routeIs('dashboard'); @endphp
            <a href="{{ route('dashboard') }}"
               class="flex flex-col items-center justify-center min-h-[48px] rounded-[10px] py-1 px-1 transition-colors {{ $mHome ? 'bg-[#FFD426] text-[#111114] font-semibold' : 'text-[#71717A] hover:text-[#111114]' }}">
                <i data-lucide="layout-grid" class="w-[18px] h-[18px]"></i>
                <span class="text-[11px] leading-tight mt-0.5 truncate max-w-full">Home</span>
            </a>

            @php $mContent = request()->routeIs('content.*'); @endphp
            <a href="{{ route('content.index') }}"
               class="flex flex-col items-center justify-center min-h-[48px] rounded-[10px] py-1 px-1 transition-colors {{ $mContent ? 'bg-[#FFD426] text-[#111114] font-semibold' : 'text-[#71717A] hover:text-[#111114]' }}">
                <i data-lucide="file-text" class="w-[18px] h-[18px]"></i>
                <span class="text-[11px] leading-tight mt-0.5 truncate max-w-full">Content</span>
            </a>

            @php $mCal = request()->routeIs('calendar.*'); @endphp
            <a href="{{ route('calendar.index') }}"
               class="flex flex-col items-center justify-center min-h-[48px] rounded-[10px] py-1 px-1 transition-colors {{ $mCal ? 'bg-[#FFD426] text-[#111114] font-semibold' : 'text-[#71717A] hover:text-[#111114]' }}">
                <i data-lucide="calendar" class="w-[18px] h-[18px]"></i>
                <span class="text-[11px] leading-tight mt-0.5 truncate max-w-full">Calendar</span>
            </a>

            @can('approve', App\Models\Content::class)
                @php $mQueue = request()->routeIs('approvals.*'); @endphp
                <a href="{{ route('approvals.index') }}"
                   class="relative flex flex-col items-center justify-center min-h-[48px] rounded-[10px] py-1 px-1 transition-colors {{ $mQueue ? 'bg-[#FFD426] text-[#111114] font-semibold' : 'text-[#71717A] hover:text-[#111114]' }}">
                    <i data-lucide="check-circle-2" class="w-[18px] h-[18px]"></i>
                    <span class="text-[11px] leading-tight mt-0.5 truncate max-w-full">Approvals</span>
                    @if($pendingCount > 0)
                        <span class="absolute top-1 right-2.5 w-2 h-2 rounded-full bg-[#111114]" aria-hidden="true"></span>
                    @endif
                </a>
            @else
                @php $mQueue = request()->routeIs('publishing.*'); @endphp
                <a href="{{ route('publishing.queue') }}"
                   class="flex flex-col items-center justify-center min-h-[48px] rounded-[10px] py-1 px-1 transition-colors {{ $mQueue ? 'bg-[#FFD426] text-[#111114] font-semibold' : 'text-[#71717A] hover:text-[#111114]' }}">
                    <i data-lucide="layers" class="w-[18px] h-[18px]"></i>
                    <span class="text-[11px] leading-tight mt-0.5 truncate max-w-full">Queue</span>
                </a>
            @endcan

            <button type="button"
                    @click="mobileMenuOpen = true"
                    class="flex flex-col items-center justify-center min-h-[48px] rounded-[10px] py-1 px-1 text-[#71717A] hover:text-[#111114] transition-colors">
                <i data-lucide="menu" class="w-[18px] h-[18px]"></i>
                <span class="text-[11px] leading-tight mt-0.5">More</span>
            </button>
        </div>
    </nav>

    <!-- GLOBAL ACCESSIBLE DIALOG / MOBILE SHEET (AppDialog) -->
    <div x-data="{
            open: false,
            title: '',
            message: '',
            type: 'info',
            confirmText: 'OK',
            cancelText: null,
            isConfirm: false,
            previousFocus: null,
            onConfirm: null,
            onCancel: null,
            close(confirmed) {
                this.open = false;
                const fn = confirmed ? this.onConfirm : this.onCancel;
                if (fn) fn();
                if (this.previousFocus && typeof this.previousFocus.focus === 'function') {
                    this.$nextTick(() => this.previousFocus.focus());
                }
            }
         }"
         @app-dialog-open.window="
            open = true;
            title = $event.detail.title;
            message = $event.detail.message;
            type = $event.detail.type || 'info';
            confirmText = $event.detail.confirmText || 'OK';
            cancelText = $event.detail.cancelText;
            isConfirm = $event.detail.isConfirm;
            previousFocus = $event.detail.previousFocus;
            onConfirm = $event.detail.onConfirm;
            onCancel = $event.detail.onCancel;
            $nextTick(() => {
                window.initLucide();
                if ($refs.primaryBtn) $refs.primaryBtn.focus();
            });
         "
         @keydown.escape.window="if (open) { close(false); }"
         @keydown.tab="if (open && window.FocusTrap) { window.FocusTrap.trap($refs.appDialogPanel, $event); }"
         x-show="open"
         x-cloak
         role="dialog"
         aria-modal="true"
         class="fixed inset-0 w-screen h-[100dvh] z-50 flex items-center justify-center p-3 sm:p-6 overflow-y-auto">

        <div class="fixed inset-0 bg-[#09090B]/55 transition-opacity duration-[180ms]"
             x-show="open"
             x-transition:enter="ease-out duration-[180ms]"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="ease-in duration-[140ms]"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click="close(false)"></div>

        <div x-ref="appDialogPanel"
             class="relative w-full sm:max-w-[440px] my-auto bg-white rounded-[18px] border border-[#E4E4E7] p-5 sm:p-6 z-10 space-y-4 max-h-[90dvh] overflow-y-auto safe-bottom"
             style="box-shadow: var(--shadow-dialog);"
             x-show="open"
             x-transition:enter="ease-out duration-[200ms]"
             x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-2 sm:scale-[0.98]"
             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="ease-in duration-[140ms]"
             x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-2 sm:scale-[0.98]">
            <div class="flex items-start gap-3.5">
                <div class="w-10 h-10 rounded-[10px] shrink-0 flex items-center justify-center"
                     :class="{
                        'bg-[#FEF2F2] text-[#DC2626]': type === 'danger' || type === 'error',
                        'bg-[#ECFDF5] text-[#15803D]': type === 'success',
                        'bg-[#FEF9C3] text-[#A16207]': type === 'warning',
                        'bg-[#FFF3B8] text-[#111114]': type === 'info'
                     }">
                    <template x-if="type === 'danger' || type === 'error'">
                        <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                    </template>
                    <template x-if="type === 'success'">
                        <i data-lucide="check-circle" class="w-5 h-5"></i>
                    </template>
                    <template x-if="type === 'warning'">
                        <i data-lucide="alert-circle" class="w-5 h-5"></i>
                    </template>
                    <template x-if="type === 'info'">
                        <i data-lucide="info" class="w-5 h-5"></i>
                    </template>
                </div>
                <div class="flex-1 min-w-0">
                    <h3 class="text-[16px] font-semibold text-[#111114]" x-text="title"></h3>
                    <p class="text-[14px] text-[#52525B] mt-1 leading-relaxed" x-text="message"></p>
                </div>
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5 pt-2">
                <template x-if="isConfirm && cancelText">
                    <button type="button"
                            @click="close(false)"
                            class="btn-base btn-secondary btn-mobile-touch w-full sm:w-auto"
                            x-text="cancelText">
                    </button>
                </template>
                <button x-ref="primaryBtn"
                        type="button"
                        @click="close(true)"
                        class="btn-base btn-mobile-touch w-full sm:w-auto"
                        :class="type === 'danger' ? 'btn-danger' : 'btn-primary'"
                        x-text="confirmText">
                </button>
            </div>
        </div>
    </div>

    <!-- GLOBAL TOAST CONTAINER -->
    <div x-data="{ toasts: [] }"
         @app-toast.window="
            const toast = $event.detail;
            toasts.push(toast);
            const timeout = toast.type === 'error' ? 7000 : 4200;
            setTimeout(() => { toasts = toasts.filter(t => t.id !== toast.id) }, timeout);
            $nextTick(() => { window.initLucide(); });
         "
         aria-live="polite"
         aria-atomic="true"
         class="fixed bottom-20 inset-x-4 md:bottom-auto md:left-auto md:top-5 md:right-5 z-50 space-y-2.5 pointer-events-none md:w-[360px]">
        <template x-for="t in toasts" :key="t.id">
            <div class="pointer-events-auto p-3.5 rounded-[12px] border flex items-start justify-between gap-3 text-[13px] bg-white"
                 style="box-shadow: var(--shadow-dropdown);"
                 x-transition:enter="transition ease-out duration-[200ms]"
                 x-transition:enter-start="opacity-0 translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-[150ms]"
                 x-transition:leave-start="opacity-100 translate-y-0"
                 x-transition:leave-end="opacity-0 -translate-y-1"
                 :class="{
                    'border-[#E4E4E7] text-[#111114]': t.type === 'info',
                    'border-[#BBF7D0] text-[#111114]': t.type === 'success',
                    'border-[#FECACA] text-[#111114]': t.type === 'error',
                    'border-[#FDE047] text-[#111114]': t.type === 'warning'
                 }">
                <div class="flex items-start gap-2.5 min-w-0">
                    <span class="w-5 h-5 rounded-full flex items-center justify-center shrink-0 mt-0.5"
                          :class="{
                             'bg-[#FFF3B8] text-[#111114]': t.type === 'info',
                             'bg-[#ECFDF5] text-[#15803D]': t.type === 'success',
                             'bg-[#FEF2F2] text-[#DC2626]': t.type === 'error',
                             'bg-[#FEF9C3] text-[#A16207]': t.type === 'warning'
                          }">
                        <template x-if="t.type === 'success'"><i data-lucide="check" class="w-3.5 h-3.5"></i></template>
                        <template x-if="t.type === 'error'"><i data-lucide="alert-circle" class="w-3.5 h-3.5"></i></template>
                        <template x-if="t.type === 'warning'"><i data-lucide="alert-triangle" class="w-3.5 h-3.5"></i></template>
                        <template x-if="t.type === 'info'"><i data-lucide="info" class="w-3.5 h-3.5"></i></template>
                    </span>
                    <div class="min-w-0">
                        <span x-show="t.title" x-text="t.title" class="font-semibold block text-[#111114]"></span>
                        <span x-text="t.message" class="text-[#52525B] block leading-snug"></span>
                    </div>
                </div>
                <button type="button"
                        @click="toasts = toasts.filter(item => item.id !== t.id)"
                        aria-label="Dismiss notification"
                        class="text-[#71717A] hover:text-[#111114] p-1 rounded-[6px] hover:bg-[#F4F4F5] shrink-0">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
        </template>
    </div>

    @stack('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.initLucide) window.initLucide();
        });
    </script>
</body>
</html>
