<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

/**
 * The public list of batch representatives. Searching by mobile number and passing year
 * happens in the representative-directory Livewire component.
 */
class BatchRepresentativeController extends Controller
{
    public function __invoke(): View
    {
        return view('pages.representatives');
    }
}
