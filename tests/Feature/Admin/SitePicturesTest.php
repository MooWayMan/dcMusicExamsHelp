<?php

// tests/Feature/Admin/SitePicturesTest.php
//
// Admin, Pictures: every picture the site's code uses, and where. It is read
// from the code, so these check it finds the ways a picture can be written.

use App\Models\User;
use App\Services\SitePictures;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('only an admin can see the pictures page', function () {
    $this->get('/admin/pictures')->assertRedirect('/login');
    $this->actingAs(User::factory()->create(['role' => 'teacher']))->get('/admin/pictures')->assertForbidden();

    $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/admin/pictures')->assertOk()->assertInertia(fn ($page) => $page
        ->component('admin/Pictures/Index')
        ->has('groups', count(SitePictures::GROUPS))
        ->has('groups.0.pictures.0', fn ($picture) => $picture->hasAll(['name', 'url', 'usedOn', 'group'])));
});

test('it finds a picture however its address is written, and says where it is', function () {
    $pictures = collect((new SitePictures)->all())->keyBy('name');
    $bucket = 'https://moowaymusicbucket.s3.eu-west-2.amazonaws.com/musicexamshelp/';

    // In full, joined to a base, by name alone in a photo section, and in the public folder.
    expect($pictures['IMG_7500.jpeg'])->toMatchArray(['url' => $bucket.'IMG_7500.jpeg', 'group' => 'photos', 'usedOn' => ['Homepage']])
        ->and($pictures['musicStudioTeachCerts.png']['usedOn'])->toContain('For Teachers', 'Group emails')
        ->and($pictures['blue_BG_7.jpg']['group'])->toBe('backgrounds')
        ->and($pictures['blue_BG_7.jpg']['url'])->toBe($bucket.'blue_BG_7.jpg')
        ->and($pictures['diploma-atcl.webp'])->toMatchArray(['url' => '/images/diploma-atcl.webp', 'usedOn' => ['Success Stories']])
        ->and($pictures['musicexamshelp_logo2.png'])->toMatchArray(['group' => 'logos', 'usedOn' => ['Most pages']]);
});

test('no picture is listed twice, and each says where it is used', function () {
    $pictures = collect((new SitePictures)->all());

    expect($pictures->pluck('url')->duplicates()->all())->toBe([])
        ->and($pictures->filter(fn ($picture) => $picture['usedOn'] === [])->all())->toBe([]);
});

test('a data file with pictures in it says which page shows them', function () {
    foreach (guardSources() as $path => $source) {
        $name = str_replace('resources/js/', '', $path);

        if (str_starts_with($name, 'data/') && preg_match('~\.(jpe?g|png|webp)[\'"`]~', $source)) {
            expect(array_keys(SitePictures::DATA_FILES))->toContain($name);
        }
    }
});
