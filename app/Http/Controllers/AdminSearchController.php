<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\Content;
use App\Models\MediaAsset;
use App\Models\SocialAccount;
use App\Models\User;
use App\Support\AccessControl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminSearchController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $q = trim((string) $request->query('q', ''));
        $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $q).'%';

        if (mb_strlen($q) < 1) {
            return response()->json(['groups' => []]);
        }

        $groups = [];

        if ($user->can('viewAny', Content::class)) {
            $posts = Content::query()
                ->where(function ($query) use ($like) {
                    $query->where('title', 'like', $like)
                        ->orWhere('default_caption', 'like', $like);
                })
                ->when(! $user->hasAnyRole(['Super Admin', 'Admin']), fn ($query) => $query->where('user_id', $user->id))
                ->latest('updated_at')
                ->limit(4)
                ->get(['id', 'title', 'status', 'content_type']);

            if ($posts->isNotEmpty()) {
                $groups[] = [
                    'label' => 'Content & Drafts',
                    'items' => $posts->map(fn ($p) => [
                        'title' => $p->title ?: 'Untitled post',
                        'meta' => ucfirst(str_replace('_', ' ', (string) $p->status)),
                        'href' => route('content.edit', $p),
                        'icon' => $p->status === 'draft' ? 'file-edit' : 'file-text',
                    ])->all(),
                ];
            }
        }

        if ($user->can('viewAny', MediaAsset::class)) {
            $media = MediaAsset::query()
                ->where('original_name', 'like', $like)
                ->latest()
                ->limit(4)
                ->get(['id', 'original_name', 'mime_type', 'file_size', 'purged_at']);

            if ($media->isNotEmpty()) {
                $groups[] = [
                    'label' => 'Media',
                    'items' => $media->map(fn ($m) => [
                        'title' => $m->original_name,
                        'meta' => $m->formatted_size ?? 'Asset',
                        'href' => route('media.index', ['search' => $m->original_name]),
                        'icon' => str_starts_with((string) $m->mime_type, 'video/') ? 'film' : 'image',
                    ])->all(),
                ];
            }
        }

        $isAdminOrSuper = $user->hasAnyRole(['Super Admin', 'Admin']);
        $effPerms = AccessControl::effectivePermissions($user);

        if ($isAdminOrSuper && ! empty($effPerms['social_accounts.view'])) {
            $accounts = SocialAccount::query()
                ->where(function ($query) use ($like) {
                    $query->where('account_name', 'like', $like)
                        ->orWhere('account_username', 'like', $like)
                        ->orWhere('platform_slug', 'like', $like);
                })
                ->limit(4)
                ->get(['id', 'account_name', 'platform_slug', 'connection_status']);

            if ($accounts->isNotEmpty()) {
                $groups[] = [
                    'label' => 'Social Accounts',
                    'items' => $accounts->map(fn ($a) => [
                        'title' => $a->account_name,
                        'meta' => ucfirst((string) $a->platform_slug).' · '.ucfirst((string) $a->connection_status),
                        'href' => route('social.accounts'),
                        'icon' => 'link-2',
                    ])->all(),
                ];
            }
        }

        if (! empty($effPerms['cms.blogs'])) {
            $blogs = BlogPost::query()
                ->where(function ($query) use ($like) {
                    $query->where('title', 'like', $like)
                        ->orWhere('subtitle', 'like', $like);
                })
                ->when(! $isAdminOrSuper, fn ($query) => $query->where('user_id', $user->id))
                ->latest('updated_at')
                ->limit(4)
                ->get(['id', 'title', 'status']);

            if ($blogs->isNotEmpty()) {
                $groups[] = [
                    'label' => 'Blogs',
                    'items' => $blogs->map(fn ($b) => [
                        'title' => $b->title,
                        'meta' => ucfirst((string) $b->status),
                        'href' => route('manage.blogs.edit', $b),
                        'icon' => 'book-open',
                    ])->all(),
                ];
            }
        }

        if ($isAdminOrSuper && ! empty($effPerms['users.view'])) {
            $users = User::query()
                ->where(function ($query) use ($like) {
                    $query->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like);
                })
                ->limit(4)
                ->get(['id', 'name', 'email']);

            if ($users->isNotEmpty()) {
                $groups[] = [
                    'label' => 'Team',
                    'items' => $users->map(fn ($u) => [
                        'title' => $u->name,
                        'meta' => $u->email,
                        'href' => route('team.index', ['search' => $u->email]),
                        'icon' => 'user',
                    ])->all(),
                ];
            }
        }

        return response()->json(['groups' => $groups]);
    }
}
