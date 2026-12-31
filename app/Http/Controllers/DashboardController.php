<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Content;
use App\Models\PublishingJob;
use App\Models\SocialAccount;
use App\Models\SocialPlatform;
use App\Models\User;
use App\Support\ShellCache;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = auth()->user();

        if ($user->hasRole('Super Admin')) {
            return $this->superAdminDashboard();
        }

        if ($user->hasRole('Admin')) {
            return $this->adminDashboard();
        }

        return $this->creatorDashboard($user);
    }

    protected function superAdminDashboard(): View
    {
        $metrics = ShellCache::rememberDashboard('super_admin_metrics', function (): array {
            $totalEmployees = (int) User::count();
            $roleCounts = DB::table('model_has_roles')
                ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
                ->where('model_has_roles.model_type', User::class)
                ->selectRaw('roles.name, COUNT(*) as agg')
                ->groupBy('roles.name')
                ->pluck('agg', 'name');

            $totalAdmins = (int) ($roleCounts['Admin'] ?? 0);
            $totalCreators = (int) ($roleCounts['Creator'] ?? 0);
            $activePlatformsCount = (int) SocialPlatform::where('is_active', true)->count();

            $contentCounts = Content::selectRaw('status, COUNT(*) as agg')
                ->groupBy('status')
                ->pluck('agg', 'status');

            $totalPublishedPosts = (int) ($contentCounts['published'] ?? 0);
            $scheduledPostsCount = (int) ($contentCounts['scheduled'] ?? 0);
            $pendingApprovalsCount = (int) (($contentCounts['submitted'] ?? 0) + ($contentCounts['under_review'] ?? 0));
            $failedJobsCount = (int) PublishingJob::where('status', 'failed')->count();

            [$chartDates, $chartPublished, $chartFailed] = $this->sevenDayJobSeries(7, includeFailed: true);

            return compact(
                'totalEmployees',
                'totalAdmins',
                'totalCreators',
                'activePlatformsCount',
                'totalPublishedPosts',
                'scheduledPostsCount',
                'pendingApprovalsCount',
                'failedJobsCount',
                'chartDates',
                'chartPublished',
                'chartFailed'
            );
        });

        $metrics['chartDates'] = $this->normalizeSeriesCollection($metrics['chartDates'] ?? []);
        $metrics['chartPublished'] = $this->normalizeSeriesCollection($metrics['chartPublished'] ?? []);
        $metrics['chartFailed'] = $this->normalizeSeriesCollection($metrics['chartFailed'] ?? []);

        $recentActivities = ActivityLog::with('user')->latest()->take(6)->get();
        $upcomingScheduled = Content::with(['author', 'campaign', 'media'])
            ->where('status', 'scheduled')
            ->orderBy('scheduled_at')
            ->take(5)
            ->get();

        $connectedAccounts = SocialAccount::with('platform')->get();
        $connectedAccountsCount = $connectedAccounts->where('connection_status', 'connected')->count();
        $platformDist = $connectedAccounts->groupBy('platform_slug')->map->count()->toArray();

        $allPlatformSlugs = SocialPlatform::pluck('slug');
        $oauthTotalCount = $allPlatformSlugs->count();
        $oauthReadyCount = 0;
        foreach ($allPlatformSlugs as $slug) {
            $cred = \App\Models\SystemSetting::get('oauth_'.$slug, []);
            if (is_array($cred) && ! empty($cred['client_id']) && ! empty($cred['client_secret'])) {
                $oauthReadyCount++;
            }
        }
        $r2Active = (bool) app(\App\Services\Social\R2StorageManager::class)->isActive();

        return view('dashboard.super-admin', array_merge($metrics, compact(
            'connectedAccountsCount',
            'recentActivities',
            'upcomingScheduled',
            'connectedAccounts',
            'platformDist',
            'oauthReadyCount',
            'oauthTotalCount',
            'r2Active'
        )));
    }

    protected function adminDashboard(): View
    {
        $metrics = ShellCache::rememberDashboard('admin_metrics', function (): array {
            $contentCounts = Content::selectRaw('status, COUNT(*) as agg')
                ->groupBy('status')
                ->pluck('agg', 'status');

            $totalSubmissions = (int) (($contentCounts['submitted'] ?? 0) + ($contentCounts['under_review'] ?? 0));
            $approvedCount = (int) ($contentCounts['approved'] ?? 0);
            $scheduledCount = (int) ($contentCounts['scheduled'] ?? 0);
            $publishedCount = (int) ($contentCounts['published'] ?? 0);
            $failedCount = (int) PublishingJob::where('status', 'failed')->count();

            [$chartDates, $chartPublished] = $this->sevenDayJobSeries(7, includeFailed: false);

            return compact(
                'totalSubmissions',
                'approvedCount',
                'scheduledCount',
                'publishedCount',
                'failedCount',
                'chartDates',
                'chartPublished'
            );
        });

        $metrics['chartDates'] = $this->normalizeSeriesCollection($metrics['chartDates'] ?? []);
        $metrics['chartPublished'] = $this->normalizeSeriesCollection($metrics['chartPublished'] ?? []);

        $pendingApprovals = Content::with(['author', 'media', 'category'])
            ->whereIn('status', ['submitted', 'under_review'])
            ->latest()
            ->take(6)
            ->get();

        $upcomingPosts = Content::with(['author', 'media', 'campaign'])
            ->where('status', 'scheduled')
            ->orderBy('scheduled_at')
            ->take(5)
            ->get();

        $creatorsActivity = User::role('Creator')
            ->withCount([
                'contents as total_posts',
                'contents as pending_posts' => fn ($q) => $q->whereIn('status', ['submitted', 'under_review']),
                'contents as approved_posts' => fn ($q) => $q->whereIn('status', ['approved', 'published', 'scheduled']),
            ])
            ->take(5)
            ->get();

        $connectedAccounts = SocialAccount::where('connection_status', 'connected')->get();

        return view('dashboard.admin', array_merge($metrics, compact(
            'pendingApprovals',
            'upcomingPosts',
            'creatorsActivity',
            'connectedAccounts'
        )));
    }

    protected function creatorDashboard(User $user): View
    {
        $counts = ShellCache::rememberDashboard("creator_{$user->id}_counts", function () use ($user): array {
            $statusCounts = Content::where('user_id', $user->id)
                ->selectRaw('status, COUNT(*) as agg')
                ->groupBy('status')
                ->pluck('agg', 'status');

            return [
                'myDraftsCount' => (int) ($statusCounts['draft'] ?? 0),
                'submittedCount' => (int) (($statusCounts['submitted'] ?? 0) + ($statusCounts['under_review'] ?? 0)),
                'approvedCount' => (int) ($statusCounts['approved'] ?? 0),
                'rejectedCount' => (int) ($statusCounts['rejected'] ?? 0),
                'revisionCount' => (int) ($statusCounts['revision_requested'] ?? 0),
                'publishedCount' => (int) ($statusCounts['published'] ?? 0),
                'creatorTotal' => (int) $statusCounts->sum(),
            ];
        });

        $recentSubmissions = Content::where('user_id', $user->id)
            ->with(['media', 'approvals.reviewer'])
            ->latest()
            ->take(6)
            ->get();

        $recentFeedback = Content::where('user_id', $user->id)
            ->whereIn('status', ['revision_requested', 'rejected', 'approved'])
            ->with(['approvals.reviewer'])
            ->latest('updated_at')
            ->take(4)
            ->get();

        $latestDraft = Content::where('user_id', $user->id)
            ->where('status', 'draft')
            ->latest('updated_at')
            ->first();

        $upcomingMine = Content::where('user_id', $user->id)
            ->where('status', 'scheduled')
            ->orderBy('scheduled_at')
            ->take(3)
            ->get();

        $postsThisWeek = Content::where('user_id', $user->id)
            ->where('created_at', '>=', now()->subDays(7))
            ->count();

        return view('dashboard.creator', array_merge($counts, compact(
            'recentSubmissions',
            'recentFeedback',
            'latestDraft',
            'upcomingMine',
            'postsThisWeek'
        )));
    }

    /**
     * Build a multi-day publishing series using a single grouped SQL query (SQLite & MySQL safe).
     * Returns pure primitive arrays so cached metrics remain compatible when PHP class unserialization is disabled.
     *
     * @return array{0: array<int, string>, 1: array<int, int>, 2?: array<int, int>}
     */
    private function sevenDayJobSeries(int $days = 7, bool $includeFailed = false): array
    {
        $startDay = now()->subDays($days - 1)->startOfDay();
        $dateKeys = collect(range($days - 1, 0))->map(fn (int $offset) => now()->subDays($offset)->toDateString());
        $chartDates = collect(range($days - 1, 0))->map(fn (int $offset) => now()->subDays($offset)->format('M d'))->values()->all();

        $statuses = $includeFailed ? ['published', 'failed'] : ['published'];

        $rows = PublishingJob::query()
            ->whereIn('status', $statuses)
            ->where(function ($q) use ($startDay, $includeFailed): void {
                $q->where(fn ($pub) => $pub->where('status', 'published')->where('published_at', '>=', $startDay));
                if ($includeFailed) {
                    $q->orWhere(fn ($fail) => $fail->where('status', 'failed')->where('updated_at', '>=', $startDay));
                }
            })
            ->selectRaw("status, CASE WHEN status = 'published' THEN DATE(published_at) ELSE DATE(updated_at) END as day_key, COUNT(*) as agg")
            ->groupBy('status', 'day_key')
            ->get();

        $grouped = [];
        foreach ($rows as $row) {
            $grouped[$row->status][(string) $row->day_key] = (int) $row->agg;
        }

        $chartPublished = $dateKeys->map(fn (string $d): int => $grouped['published'][$d] ?? 0)->values()->all();

        if (! $includeFailed) {
            return [$chartDates, $chartPublished];
        }

        $chartFailed = $dateKeys->map(fn (string $d): int => $grouped['failed'][$d] ?? 0)->values()->all();

        return [$chartDates, $chartPublished, $chartFailed];
    }

    private function normalizeSeriesCollection(mixed $series): Collection
    {
        if ($series instanceof Collection) {
            return $series->values();
        }

        return collect(is_array($series) ? $series : [])->values();
    }
}
