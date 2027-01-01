<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class AppLayout extends Component
{
    // Single content container for every page: 2xl for forms and single-column pages, 5xl for dashboards and lists.
    public function __construct(public bool $wide = false) {}

    public function width(): string
    {
        return $this->wide ? 'max-w-5xl' : 'max-w-2xl';
    }

    public function render(): View
    {
        return view('layouts.app');
    }
}
