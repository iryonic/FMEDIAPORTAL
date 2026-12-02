<?php

namespace App\Http\Controllers;

use App\Models\PublishingJob;
use App\Models\SocialAccount;
use App\Models\SocialAnalytic;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnalyticsController extends Controller
{
    public function index(Request $request): View
    {
        $days = (int)$request->input('range', 14);
        $platform = $request->input('platform');

        $startDate = now()->subDays($days)->toDateString();
        $endDate = now()->toDateString();

        $query = SocialAnalytic::whereBetween('date', [$startDate, $endDate]);
        if ($platform) {
            $query->where('platform_slug', $platform);
        }

        $analytics = $query->get();

        // Totals
        $totalImpressions = $analytics->sum('impressions');
        $totalReach = $analytics->sum('reach');
        $totalEngagement = $analytics->sum('engagement');
        $totalLikes = $analytics->sum('likes');
        $totalComments = $analytics->sum('comments');
        $totalShares = $analytics->sum('shares');
        $totalViews = $analytics->sum('views');
        $totalClicks = $analytics->sum('clicks');

        $engagementRate = $totalReach > 0 ? round(($totalEngagement / $totalReach) * 100, 2) : 0;

        // Daily Trend for ApexCharts
        $dailyData = SocialAnalytic::whereBetween('date', [$startDate, $endDate])
            ->when($platform, fn($q) => $q->where('platform_slug', $platform))
            ->select('date',
                DB::raw('SUM(impressions) as total_impressions'),
                DB::raw('SUM(reach) as total_reach'),
                DB::raw('SUM(engagement) as total_engagement')
            )
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $chartLabels = $dailyData->pluck('date')->map(fn($d) => Carbon::parse($d)->format('M d'));
        $chartImpressions = $dailyData->pluck('total_impressions');
        $chartReach = $dailyData->pluck('total_reach');
        $chartEngagement = $dailyData->pluck('total_engagement');

        // Platform breakdown
        $platformBreakdown = SocialAnalytic::whereBetween('date', [$startDate, $endDate])
            ->select('platform_slug',
                DB::raw('SUM(impressions) as impressions'),
                DB::raw('SUM(engagement) as engagement'),
                DB::raw('SUM(likes) as likes'),
                DB::raw('SUM(shares) as shares')
            )
            ->groupBy('platform_slug')
            ->get();

        // Top Performing Published Posts
        $topPosts = PublishingJob::with(['content.media', 'socialAccount', 'metrics'])
            ->where('status', 'published')
            ->has('metrics')
            ->latest('published_at')
            ->take(5)
            ->get();

        $connectedAccounts = SocialAccount::all();

        return view('analytics.index', compact(
            'days',
            'platform',
            'totalImpressions',
            'totalReach',
            'totalEngagement',
            'totalLikes',
            'totalComments',
            'totalShares',
            'totalViews',
            'totalClicks',
            'engagementRate',
            'chartLabels',
            'chartImpressions',
            'chartReach',
            'chartEngagement',
            'platformBreakdown',
            'topPosts',
            'connectedAccounts'
        ));
    }

    public function reports(Request $request): StreamedResponse
    {
        $days = (int)$request->input('range', 30);
        $startDate = now()->subDays($days)->toDateString();
        $filename = "socialhub_analytics_report_" . now()->format('Y_m_d') . ".csv";

        $records = SocialAnalytic::with('account')
            ->where('date', '>=', $startDate)
            ->orderBy('date', 'desc')
            ->get();

        return response()->streamDownload(function () use ($records) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Date',
                'Platform',
                'Account Name',
                'Impressions',
                'Reach',
                'Engagement',
                'Likes',
                'Comments',
                'Shares',
                'Video Views',
                'Clicks',
                'Followers Count',
            ]);

            foreach ($records as $row) {
                fputcsv($handle, [
                    $row->date,
                    ucfirst($row->platform_slug),
                    $row->account->account_name ?? 'N/A',
                    $row->impressions,
                    $row->reach,
                    $row->engagement,
                    $row->likes,
                    $row->comments,
                    $row->shares,
                    $row->views,
                    $row->clicks,
                    $row->followers_count,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}

