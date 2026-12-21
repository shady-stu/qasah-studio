<?php

declare(strict_types=1);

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

echo json_encode($deleted, JSON_UNESCAPED_UNICODE).PHP_EOL;
