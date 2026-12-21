<?php

namespace App\Http\Controllers;

use App\Models\NavigationItem;
use App\Models\Post;
use App\Models\Service;
use App\Models\Barber;
use App\Models\Branch;
use App\Models\Page;
use App\Services\ScheduleResolver;
use App\Services\SettingsService;
use App\Support\ApiPresenter;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class SiteController extends Controller
{
    public function __construct(
        private SettingsService $settings,
        private ScheduleResolver $resolver,
    ) {}

    public function site()
    {
        $items = NavigationItem::query()
            ->where('is_active', true)
            ->whereIn('location', ['header', 'footer_quick', 'footer_legal'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $navigation = [];
        foreach (['header', 'footer_quick', 'footer_legal'] as $location) {
            $locationItems = $items->where('location', $location)->values();
            $top = $locationItems->whereNull('parent_id')->values();
            foreach ($top as $item) {
                $children = $location === 'header'
                    ? $locationItems->where('parent_id', $item->id)->values()
                    : collect();
                $item->setRelation('children', $children);
            }
            $navigation[$location] = $top->map(fn (NavigationItem $item) => ApiPresenter::navigationItem($item))->values()->all();
        }

        return ApiResponse::success([
            'settings' => $this->settings->publicSiteSettings(),
            'navigation' => $navigation,
        ]);
    }

    public function home()
    {
        $featuredPackages = Service::query()->published()
            ->where('type', 'package')
            ->with(['category', 'featuredMedia'])
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->limit(3)
            ->get()
            ->map(fn (Service $s) => ApiPresenter::serviceList($s))->values()->all();

        $topServices = Service::query()->published()
            ->where('type', 'service')
            ->with(['category', 'featuredMedia'])
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->limit(4)
            ->get()
            ->map(fn (Service $s) => ApiPresenter::serviceList($s))->values()->all();

        $featuredBarbers = Barber::query()
            ->where('barbers.is_active', true)
            ->where('barbers.is_featured', true)
            ->whereHas('branch', fn ($q) => $q->where('is_active', true))
            ->with(['photo', 'branch'])
            ->join('branches', 'branches.id', '=', 'barbers.branch_id')
            ->orderBy('branches.sort_order')
            ->orderBy('barbers.sort_order')
            ->orderBy('barbers.id')
            ->select('barbers.*')
            ->limit(4)
            ->get()
            ->map(fn (Barber $b) => ApiPresenter::barberPublic($b, false))->values()->all();

        $latestPosts = Post::query()->published()
            ->with(['category', 'featuredMedia'])
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(3)
            ->get()
            ->map(fn (Post $p) => ApiPresenter::postList($p))->values()->all();

        return ApiResponse::success([
            'hero' => $this->settings->publicHero(),
            'stats' => [
                'branches_count' => Branch::query()->where('is_active', true)->count(),
                'barbers_count' => Barber::query()->where('is_active', true)->whereHas('branch', fn ($q) => $q->where('is_active', true))->count(),
                'services_count' => Service::query()->published()->bookable()->count(),
            ],
            'featured_packages' => $featuredPackages,
            'top_services' => $topServices,
            'featured_barbers' => $featuredBarbers,
            'latest_posts' => $latestPosts,
        ]);
    }

    public function page(string $slug)
    {
        $page = Page::query()->published()->where('slug', $slug)->firstOrFail();

        return ApiResponse::success(ApiPresenter::pagePublic($page));
    }

    public function sitemap()
    {
        $pages = Page::query()->published()->orderBy('slug')->get(['slug', 'updated_at'])
            ->map(fn (Page $p) => ['slug' => $p->slug, 'updated_at' => ApiPresenter::iso($p->updated_at)])->values()->all();
        $posts = Post::query()->published()->orderByDesc('published_at')->get(['slug', 'updated_at'])
            ->map(fn (Post $p) => ['slug' => $p->slug, 'updated_at' => ApiPresenter::iso($p->updated_at)])->values()->all();
        $services = Service::query()->published()->orderBy('sort_order')->get(['slug', 'updated_at'])
            ->map(fn (Service $s) => ['slug' => $s->slug, 'updated_at' => ApiPresenter::iso($s->updated_at)])->values()->all();

        return ApiResponse::success([
            'pages' => $pages,
            'posts' => $posts,
            'services' => $services,
        ]);
    }
}
