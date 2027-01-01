<?php

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

// IDOR sweep: every named GET route with a model parameter must refuse an outsider (no shared household).
it('denies outsiders on every GET route with a model parameter', function () {
    $w = sampleWorld();
    $outsider = User::factory()->create();
    $ids = [
        'category' => $w['cat']->id, 'account' => $w['acc']->id, 'bill' => $w['bill']->id, 'goal' => $w['goal']->id,
        'household' => $w['household']->id, 'transaction' => Transaction::where('created_by', $w['a']->id)->value('id'), 'id' => (string) Str::uuid(),
    ];
    $checked = 0;

    foreach (Route::getRoutes() as $route) {
        if (! in_array('GET', $route->methods()) || ! $route->getName() || ! $route->parameterNames()) {
            continue;
        }
        if (in_array($route->getName(), ['password.reset', 'verification.verify']) || str_starts_with($route->getName(), 'storage.')) {
            continue;
        }
        $params = [];
        foreach ($route->parameterNames() as $name) {
            expect(array_key_exists($name, $ids))->toBeTrue("{$route->getName()} has an unmapped parameter {$name}");
            $params[$name] = $ids[$name];
        }
        $status = $this->actingAs($outsider)->get(route($route->getName(), $params))->status();
        expect($status)->toBeIn([403, 404], "{$route->getName()} leaked to an outsider ({$status})");
        $checked++;
    }

    expect($checked)->toBeGreaterThanOrEqual(8);
});

it('denies a household member another member personal records', function () {
    $w = sampleWorld();
    $mine = Transaction::where('created_by', $w['a']->id)->where('scope', 'personal')->value('id');

    foreach ([route('transactions.edit', $mine), route('categories.edit', $w['cat']), route('accounts.edit', $w['acc']), route('bills.edit', $w['bill']), route('goals.show', $w['goal'])] as $url) {
        expect($this->actingAs($w['b'])->get($url)->status())->toBeIn([403, 404]);
    }
});
