<?php

declare(strict_types=1);

use App\Models\AiGeneration;
use App\Models\Booking;
use App\Models\ContactInquiry;
use App\Models\Review;
use App\Models\Page;
use App\Models\Post;
use App\Models\Service;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$deleted = [];

foreach ([Page::class, Post::class, Service::class] as $model) {
    $rows = $model::withTrashed()->where('slug', 'like', 'e2e-%')->get();
    foreach ($rows as $row) {
        $row->forceDelete();
    }
    $deleted[$model] = $rows->count();
}

$bookings = Booking::query()->where('customer_name', 'like', 'E2E %')->get();
foreach ($bookings as $booking) {
    $booking->slots()->delete();
    $booking->delete();
}
$deleted[Booking::class] = $bookings->count();

$inquiries = ContactInquiry::query()->where('name', 'like', 'E2E %')->get();
foreach ($inquiries as $inquiry) {
    $inquiry->delete();
}
$deleted[ContactInquiry::class] = $inquiries->count();

$generations = AiGeneration::query()->where('input_snapshot', 'like', '%E2E%')->get();
foreach ($generations as $generation) {
    $generation->delete();
}
$deleted[AiGeneration::class] = $generations->count();

$reviews = Review::withTrashed()->where('customer_name', 'like', 'E2E %')->get();
foreach ($reviews as $review) {
    $review->forceDelete();
}
$deleted[Review::class] = $reviews->count();

echo json_encode($deleted, JSON_UNESCAPED_UNICODE).PHP_EOL;
