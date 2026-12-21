<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Barber;
use App\Models\Booking;
use App\Models\ContactInquiry;
use App\Models\Post;
use App\Models\Service;
use App\Services\ScheduleResolver;
use App\Support\ApiPresenter;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ScheduleResolver $resolver)
    {
        $user = $request->user();
        $isAdmin = $user->isAdmin();

        $kpis = [
            'posts_published' => Post::query()->published()->count(),
            'posts_draft' => Post::query()->where('status', 'draft')->whereNull('deleted_at')->count(),
            'active_services' => Service::query()->published()->bookable()->count(),
            'new_inquiries' => ContactInquiry::query()->where('status', 'new')->count(),
            'active_barbers' => Barber::query()->where('is_active', true)->whereHas('branch', fn ($q) => $q->where('is_active', true))->count(),
        ];

        $recent = [
            'posts' => Post::query()->withTrashed(false)->orderByDesc('updated_at')->limit(5)->get()
                ->map(fn (Post $p) => [
                    'id' => $p->id,
                    'slug' => $p->slug,
                    'title_ar' => $p->title_ar,
                    'title_en' => $p->title_en,
                    'status' => $p->status->value,
                    'published_at' => ApiPresenter::iso($p->published_at),
                    'updated_at' => ApiPresenter::iso($p->updated_at),
                ])->values()->all(),
            'inquiries' => ContactInquiry::query()->with('branch')->orderByDesc('created_at')->limit(5)->get()
                ->map(fn (ContactInquiry $i) => [
                    'id' => $i->id,
                    'name' => $i->name,
                    'subject' => $i->subject,
                    'status' => $i->status->value,
                    'branch' => $i->branch ? ApiPresenter::branchBrief($i->branch) : null,
                    'created_at' => ApiPresenter::iso($i->created_at),
                ])->values()->all(),
        ];

        if ($isAdmin) {
            $now = now()->utc();
            $kpis['today_bookings'] = Booking::query()->whereDate('booking_date', $resolver->today()->format('Y-m-d'))->count();
            $kpis['pending_bookings'] = Booking::query()->where('status', 'pending')->count();
            $kpis['upcoming_confirmed_bookings'] = Booking::query()->where('status', 'confirmed')->where('ends_at', '>=', $now)->count();

            $recent['bookings'] = Booking::query()->with(['branch', 'service', 'barber'])->orderByDesc('created_at')->limit(5)->get()
                ->map(fn (Booking $b) => [
                    'id' => $b->id,
                    'reference' => $b->reference,
                    'customer_name' => $b->customer_name,
                    'service_name_ar' => $b->service_name_ar,
                    'starts_at_local' => ApiPresenter::localIso($b->starts_at),
                    'status' => $b->status->value,
                ])->values()->all();

            $recent['upcoming_bookings'] = Booking::query()->with(['branch', 'service', 'barber'])
                ->where('status', 'confirmed')
                ->where('ends_at', '>=', $now)
                ->orderBy('starts_at')
                ->limit(5)
                ->get()
                ->map(fn (Booking $b) => [
                    'id' => $b->id,
                    'reference' => $b->reference,
                    'customer_name' => $b->customer_name,
                    'barber_name_ar' => $b->barber_name_ar,
                    'starts_at_local' => ApiPresenter::localIso($b->starts_at),
                    'status' => $b->status->value,
                ])->values()->all();
        }

        return ApiResponse::success([
            'kpis' => $kpis,
            'recent' => $recent,
        ]);
    }
}
