<?php

namespace App\Listeners;

use App\Actions\Category\SeedDefaultCategories;
use Illuminate\Auth\Events\Registered;

class SeedUserCategories
{
    public function __construct(private SeedDefaultCategories $seedCategories) {}

    public function handle(Registered $event): void
    {
        $this->seedCategories->handle($event->user);
    }
}
