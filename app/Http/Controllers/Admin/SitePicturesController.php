<?php

// app/Http/Controllers/Admin/SitePicturesController.php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SitePictures;
use Inertia\Inertia;
use Inertia\Response;

class SitePicturesController extends Controller
{
    public function __invoke(SitePictures $pictures): Response
    {
        $all = collect($pictures->all())->groupBy('group');

        return Inertia::render('admin/Pictures/Index', [
            'groups' => collect(SitePictures::GROUPS)
                ->map(fn (string $title, string $key) => ['title' => $title, 'pictures' => $all->get($key, collect())->values()])
                ->filter(fn (array $group) => $group['pictures']->isNotEmpty())
                ->values(),
        ]);
    }
}
