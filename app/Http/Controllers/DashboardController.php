<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Content;
use App\Models\PublishingJob;
use App\Models\SocialAccount;
use App\Models\SocialAnalytic;
use App\Models\SocialPlatform;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = auth()->user();

        if ($user->hasRole('Super Admin')) {
            return $this->superAdminDashboard();
        } elseif ($user->hasRole('Admin')) {
            return $this->adminDashboard();
        } else {
            return $this->creatorDashboard($user);
        }
    }

    protected function superAdminDashboard(): View
    {
        $totalEmployees = User::count();
        $totalAdmins = User::role('Admin')->count();
        $totalCreators = User::role('Creator')->count();
        $connectedAccountsCount = SocialAccount::where('connection_status', 'connected')->count();
        $activePlatformsCount = SocialPlatform::where('is_active', true)->count();

        $totalPublishedPosts = Content::where('status', 'published')->count();
        $scheduledPostsCount = Content::where('status', 'scheduled')->count();
        $pendingApprovalsCount = Content::whereIn('status', ['submitted', 'under_review'])->count();
        $failedJobsCount = PublishingJob::where('status', 'failed')->count();

        $recentActivities = ActivityLog::with('user')->latest()->take(6)->get();
        $upcomingScheduled = Content::with(['author', 'campaign', 'media'])
            ->where('status', 'scheduled')
            ->orderBy('scheduled_at')
            ->take(5)
            ->get();

        $connectedAccounts = SocialAccount::with('platform')->get();

        // 7-day publishing activity chart data
        $chartDates = collect(range(6, 0))->map(fn($d) => now()->subDays($d)->format('M d'));
        $chartPublished = collect(range(6, 0))->map(function ($d) {
            $date = now()->subDays($d)->toDateString();
            return PublishingJob::where('status', 'published')
                ->whereDate('published_at', $date)
                ->count();
        });
        $chartFailed = collect(range(6, 0))->map(function ($d) {
            $date = now()->subDays($d)->toDateString();
            return PublishingJob::where('status', 'failed')
                ->whereDate('updated_at', $date)
                ->count();
        });

        // Platform distribution count
        $platformDist = SocialAccount::select('platform_slug', DB::raw('count(*) as count'))
            ->groupBy('platform_slug')
            ->pluck('count', 'platform_slug')
            ->toArray();

        return view('dashboard.super-admin', compact(
            'totalEmployees',
            'totalAdmins',
            'totalCreators',
            'connectedAccountsCount',
            'activePlatformsCount',
            'totalPublishedPosts',
            'scheduledPostsCount',
            'pendingApprovalsCount',
            'failedJobsCount',
            'recentActivities',
            'upcomingScheduled',
            'connectedAccounts',
            'chartDates',
            'chartPublished',
            'chartFailed',
            'platformDist'
        ));
    }

    protected function adminDashboard(): View
    {
        $totalSubmissions = Content::whereIn('status', ['submitted', 'under_review'])->count();
        $pendingApprovals = Content::with(['author', 'media', 'category'])
            ->whereIn('status', ['submitted', 'under_review'])
            ->latest()
            ->take(6)
            ->get();

        $approvedCount = Content::where('status', 'approved')->count();
        $scheduledCount = Content::where('status', 'scheduled')->count();
        $publishedCount = Content::where('status', 'published')->count();
        $failedCount = PublishingJob::where('status', 'failed')->count();

        $upcomingPosts = Content::with(['author', 'media', 'campaign'])
            ->where('status', 'scheduled')
            ->orderBy('scheduled_at')
            ->take(5)
            ->get();

        $creatorsActivity = User::role('Creator')
            ->withCount([
                'contents as total_posts',
                'contents as pending_posts' => fn($q) => $q->whereIn('status', ['submitted', 'under_review']),
                'contents as approved_posts' => fn($q) => $q->whereIn('status', ['approved', 'published', 'scheduled']),
            ])
            ->take(5)
            ->get();

        $connectedAccounts = SocialAccount::where('connection_status', 'connected')->get();

        // Weekly Activity Chart
        $chartDates = collect(range(6, 0))->map(fn($d) => now()->subDays($d)->format('M d'));
        $chartPublished = collect(range(6, 0))->map(function ($d) {
            $date = now()->subDays($d)->toDateString();
            return PublishingJob::where('status', 'published')
                ->whereDate('published_at', $date)
                ->count();
        });

        return view('dashboard.admin', compact(
            'totalSubmissions',
            'pendingApprovals',
            'approvedCount',
            'scheduledCount',
            'publishedCount',
            'failedCount',
            'upcomingPosts',
            'creatorsActivity',
            'connectedAccounts',
            'chartDates',
            'chartPublished'
        ));
    }

    protected function creatorDashboard(User $user): View
    {
        $myDraftsCount = Content::where('user_id', $user->id)->where('status', 'draft')->count();
        $submittedCount = Content::where('user_id', $user->id)->whereIn('status', ['submitted', 'under_review'])->count();
        $approvedCount = Content::where('user_id', $user->id)->where('status', 'approved')->count();
        $rejectedCount = Content::where('user_id', $user->id)->where('status', 'rejected')->count();
        $revisionCount = Content::where('user_id', $user->id)->where('status', 'revision_requested')->count();
        $publishedCount = Content::where('user_id', $user->id)->where('status', 'published')->count();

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

        return view('dashboard.creator', compact(
            'myDraftsCount',
            'submittedCount',
            'approvedCount',
            'rejectedCount',
            'revisionCount',
            'publishedCount',
            'recentSubmissions',
            'recentFeedback'
        ));
    }
}

