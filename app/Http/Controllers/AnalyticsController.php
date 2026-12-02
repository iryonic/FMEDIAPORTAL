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
        if (!auth()->user()->hasAnyRole(['Super Admin', 'Admin']) && !auth()->user()->can('analytics.view')) {
            abort(403, 'Analytics is restricted to administrators.');
        }

        $days = max(1, min(365, (int) $request->input('range', 14)));
        $platform = $request->string('platform')->trim()->value() ?: null;

        $startDate = now()->subDays($days)->toDateString();
        $endDate = now()->toDateString();

        $query = SocialAnalytic::whereBetween('date', [$startDate, $endDate]);
        if ($platform) {
            $query->where('platform_slug', $platform);
        }

        $totals = (clone $query)->selectRaw('
            COALESCE(SUM(impressions), 0) as total_impressions,
            COALESCE(SUM(reach), 0) as total_reach,
            COALESCE(SUM(engagement), 0) as total_engagement,
            COALESCE(SUM(likes), 0) as total_likes,
            COALESCE(SUM(comments), 0) as total_comments,
            COALESCE(SUM(shares), 0) as total_shares,
            COALESCE(SUM(views), 0) as total_views,
            COALESCE(SUM(clicks), 0) as total_clicks
        ')->first();

        $totalImpressions = (int) ($totals->total_impressions ?? 0);
        $totalReach = (int) ($totals->total_reach ?? 0);
        $totalEngagement = (int) ($totals->total_engagement ?? 0);
        $totalLikes = (int) ($totals->total_likes ?? 0);
        $totalComments = (int) ($totals->total_comments ?? 0);
        $totalShares = (int) ($totals->total_shares ?? 0);
        $totalViews = (int) ($totals->total_views ?? 0);
        $totalClicks = (int) ($totals->total_clicks ?? 0);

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
            ->when($platform, fn ($q) => $q->where('platform_slug', $platform))
            ->select('platform_slug',
                DB::raw('SUM(impressions) as impressions'),
                DB::raw('SUM(engagement) as engagement'),
                DB::raw('SUM(likes) as likes'),
                DB::raw('SUM(shares) as shares')
            )
            ->groupBy('platform_slug')
            ->get();

        // Top Performing Published Posts within range
        $topPosts = PublishingJob::with(['content.media', 'socialAccount', 'metrics'])
            ->where('status', 'published')
            ->whereBetween('published_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->when($platform, fn ($q) => $q->where('platform_slug', $platform))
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

    private function sanitizeCsvCell(mixed $value): string
    {
        $str = (string) ($value ?? '');
        if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str) === 1) {
            return "'" . $str;
        }

        return $str;
    }

    public function reports(Request $request): StreamedResponse
    {
        if (!auth()->user()->hasAnyRole(['Super Admin', 'Admin']) && !auth()->user()->can('analytics.view')) {
            abort(403, 'Analytics reports are restricted to administrators.');
        }

        $days = max(1, min(365, (int) $request->input('range', 30)));
        $startDate = now()->subDays($days)->toDateString();
        $filename = "socialhub_analytics_report_" . now()->format('Y_m_d') . ".csv";

        $query = SocialAnalytic::with('account')
            ->where('date', '>=', $startDate)
            ->orderBy('date', 'desc');

        return response()->streamDownload(function () use ($query) {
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

            foreach ($query->cursor() as $row) {
                fputcsv($handle, [
                    $this->sanitizeCsvCell($row->date),
                    $this->sanitizeCsvCell(ucfirst($row->platform_slug)),
                    $this->sanitizeCsvCell($row->account->account_name ?? 'N/A'),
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
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}

