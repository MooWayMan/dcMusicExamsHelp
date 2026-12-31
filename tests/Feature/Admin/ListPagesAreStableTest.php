<?php

// tests/Feature/Admin/ListPagesAreStableTest.php
//
// Orders imported together share a created_at. Sorted on that alone, Postgres
// may order them differently for each page: on 31 Dec 2026 five unpaid orders
// could not be found on any page and five others showed twice.

use App\Models\Order;
use App\Models\User;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

test('every order appears once across the pages, however alike they are', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    Order::factory()->count(40)->create(['created_at' => '2026-11-29 10:00:00', 'commission_paid_at' => null]);

    $seen = [];
    foreach ([1, 2, 3] as $page) {
        $this->get("/admin/orders?paid=unpaid&page={$page}")->assertInertia(function ($p) use (&$seen) {
            $seen = [...$seen, ...array_column($p->toArray()['props']['orders']['data'], 'id')];
        });
    }

    expect($seen)->toHaveCount(40)->and($seen)->toBe(Order::orderByDesc('id')->pluck('id')->all());
});

test('every paged admin list breaks ties on the id', function () {
    $offenders = [];

    foreach (guardSources() as $path => $code) {
        if (! str_starts_with($path, 'app/Http/Controllers/Admin/')) {
            continue;
        }
        foreach (array_slice(explode('->paginate(', $code), 0, -1) as $before) {
            preg_match_all('/->orderBy(?:Desc)?\(\s*([^,)]+)/', $before, $sorts);
            if (! preg_match('/^[\'"](\w+\.)?id[\'"]$/', trim(end($sorts[1]) ?: ''))) {
                $offenders[] = $path;
            }
        }
    }

    expect($offenders)->toBe([]);
});
