<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Campaign;
use App\Models\Content;
use App\Models\ContentApproval;
use App\Models\ContentStatusHistory;
use App\Models\SocialAccount;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\Social\PublishingManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ContentApprovalController extends Controller
{
    protected PublishingManager $publishingManager;

    public function __construct(PublishingManager $publishingManager)
    {
        $this->publishingManager = $publishingManager;
    }

    public function index(Request $request): View
    {
        Gate::authorize('approve', Content::class);

        $query = Content::with(['author', 'media', 'campaign', 'category', 'platformVariants'])
            ->whereIn('status', ['submitted', 'under_review'])
            ->latest();

        if ($creatorId = $request->input('creator_id')) {
            $query->where('user_id', $creatorId);
        }

        if ($campaignId = $request->input('campaign_id')) {
            $query->where('campaign_id', $campaignId);
        }

        $submissions = $query->paginate(12)->withQueryString();
        $campaigns = Campaign::where('status', 'active')->get();
        $creators = User::role('Creator')->orderBy('name')->get();
        $autoApproveEnabled = SystemSetting::isAutoApproveEnabled();

        return view('approval.index', compact('submissions', 'campaigns', 'creators', 'autoApproveEnabled'));
    }

    public function toggleAutoApprove(Request $request): RedirectResponse
    {
        if (!auth()->user()->hasRole('Super Admin')) {
            abort(403, 'Only Super Admin can toggle global Auto-Approve publishing.');
        }

        $enable = $request->has('auto_approve_creator_content')
            ? $request->boolean('auto_approve_creator_content')
            : !SystemSetting::isAutoApproveEnabled();

        SystemSetting::set('auto_approve_creator_content', $enable, 'content');
        SystemSetting::set('require_approval_for_creators', !$enable, 'content');

        $clearedCount = 0;
        if ($enable && $request->boolean('approve_pending')) {
            $clearedCount = $this->publishingManager->approvePendingBatch(auth()->user());
        }

        ActivityLog::create([
            'user_id' => auth()->id(),
            'event' => 'auto_approve_toggled',
            'description' => 'Super Admin set Auto-Approve publishing ' . ($enable ? 'ON' : 'OFF') . ($clearedCount > 0 ? " and bulk-approved {$clearedCount} pending post(s)." : '.'),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        if ($enable) {
            $msg = 'Auto-Approve for publishing is now ON — Creator posts and blogs publish or schedule automatically.';
            if ($clearedCount > 0) {
                $msg .= " Also approved & queued {$clearedCount} pending submission(s).";
            }

            return back()->with('success', $msg);
        }

        return back()->with('info', 'Auto-Approve turned OFF — Creator submissions now require Admin review before publishing.');
    }

    public function bulkApprove(Request $request): RedirectResponse
    {
        Gate::authorize('approve', Content::class);

        $validated = $request->validate([
            'content_ids' => ['nullable', 'array'],
            'content_ids.*' => ['integer', 'exists:contents,id'],
            'approve_all' => ['nullable', 'boolean'],
            'creator_id' => ['nullable', 'integer'],
            'campaign_id' => ['nullable', 'integer'],
        ]);

        $approveAll = $request->boolean('approve_all');
        $ids = $approveAll ? null : ($validated['content_ids'] ?? []);

        if (!$approveAll && empty($ids)) {
            return back()->with('error', 'Select at least one post or use Approve & Publish All.');
        }

        $count = $this->publishingManager->approvePendingBatch(
            auth()->user(),
            $ids,
            $validated['creator_id'] ?? null,
            $validated['campaign_id'] ?? null
        );

        if ($count === 0) {
            return back()->with('info', 'No pending submissions matched for approval.');
        }

        return redirect()->route('approvals.index')->with('success', "Approved and queued {$count} post(s) for publishing.");
    }

    public function show(Content $content): View
    {
        Gate::authorize('approve', $content);

        $content->load([
            'author',
            'media',
            'campaign',
            'category',
            'platformVariants',
            'approvals.reviewer',
            'statusHistories.user',
        ]);

        $connectedAccounts = SocialAccount::where('connection_status', 'connected')->get();

        return view('approval.show', compact('content', 'connectedAccounts'));
    }

    public function approve(Request $request, Content $content): RedirectResponse
    {
        Gate::authorize('approve', $content);

        if (in_array($content->status, ['published', 'cancelled'], true)) {
            return back()->with('error', "Post '{$content->title}' is already {$content->status} and cannot be re-approved.");
        }

        $validated = $request->validate([
            'comments' => ['nullable', 'string'],
            'schedule_type' => ['required', 'in:now,scheduled,approved_only'],
            'scheduled_at' => ['nullable', 'required_if:schedule_type,scheduled', 'date'],
        ]);

        $user = auth()->user();
        $scheduleType = $validated['schedule_type'];
        $utcScheduledAt = null;
        if ($scheduleType === 'scheduled' && !empty($validated['scheduled_at'])) {
            $workspaceTz = (string) SystemSetting::get('app_timezone', 'Asia/Kolkata');
            $utcScheduledAt = \Carbon\Carbon::parse($validated['scheduled_at'], $workspaceTz)
                ->setTimezone(config('app.timezone', 'UTC'))
                ->toDateTimeString();
        }

        $this->publishingManager->approveAndDispatch(
            $content,
            $user,
            $scheduleType,
            $utcScheduledAt,
            $validated['comments'] ?? null,
            'Approved by editor'
        );

        if ($scheduleType === 'now') {
            return redirect()->route('publishing.queue')->with('success', "Post '{$content->title}' approved and sent for immediate publishing.");
        } elseif ($scheduleType === 'scheduled') {
            $tz = (string) SystemSetting::get('app_timezone', 'Asia/Kolkata');
            return redirect()->route('calendar.index')->with('success', "Post '{$content->title}' approved and scheduled for " . $content->fresh()->scheduled_at->copy()->timezone($tz)->format('M d, Y h:i A'));
        }

        return redirect()->route('approvals.index')->with('success', "Post '{$content->title}' approved.");
    }

    public function reject(Request $request, Content $content): RedirectResponse
    {
        Gate::authorize('reject', $content);

        if (in_array($content->status, ['published', 'cancelled'], true)) {
            return back()->with('error', "Post '{$content->title}' is already {$content->status} and cannot be rejected.");
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5'],
            'comments' => ['nullable', 'string'],
        ]);

        $user = auth()->user();
        $oldStatus = $content->status;

        $content->status = 'rejected';
        $content->approved_by = null;
        $content->approved_at = null;
        $content->save();

        ContentApproval::create([
            'content_id' => $content->id,
            'reviewer_id' => $user->id,
            'action' => 'rejected',
            'reason' => $validated['reason'],
            'comments' => $validated['comments'] ?? null,
        ]);

        ContentStatusHistory::create([
            'content_id' => $content->id,
            'user_id' => $user->id,
            'from_status' => $oldStatus,
            'to_status' => 'rejected',
            'note' => "Rejected: {$validated['reason']}",
        ]);

        ActivityLog::create([
            'user_id' => $user->id,
            'event' => 'content_rejected',
            'description' => "Rejected submission '{$content->title}' with reason: {$validated['reason']}.",
            'subject_type' => Content::class,
            'subject_id' => $content->id,
        ]);

        return redirect()->route('approvals.index')->with('warning', "Post '{$content->title}' has been rejected.");
    }

    public function requestRevision(Request $request, Content $content): RedirectResponse
    {
        Gate::authorize('requestRevision', $content);

        if (in_array($content->status, ['published', 'cancelled'], true)) {
            return back()->with('error', "Post '{$content->title}' is already {$content->status} and cannot be returned for revision.");
        }

        $validated = $request->validate([
            'comments' => ['required', 'string', 'min:5'],
        ]);

        $user = auth()->user();
        $oldStatus = $content->status;

        $content->status = 'revision_requested';
        $content->approved_by = null;
        $content->approved_at = null;
        $content->save();

        ContentApproval::create([
            'content_id' => $content->id,
            'reviewer_id' => $user->id,
            'action' => 'revision_requested',
            'reason' => 'Changes requested by reviewer',
            'comments' => $validated['comments'],
        ]);

        ContentStatusHistory::create([
            'content_id' => $content->id,
            'user_id' => $user->id,
            'from_status' => $oldStatus,
            'to_status' => 'revision_requested',
            'note' => "Revision requested: {$validated['comments']}",
        ]);

        ActivityLog::create([
            'user_id' => $user->id,
            'event' => 'content_revision_requested',
            'description' => "Requested revisions on post '{$content->title}'.",
            'subject_type' => Content::class,
            'subject_id' => $content->id,
        ]);

        return redirect()->route('approvals.index')->with('info', "Revision request sent to the creator for '{$content->title}'.");
    }
}

