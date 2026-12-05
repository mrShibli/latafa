<?php

namespace App\Http\Controllers;

use App\Models\Collection;
use Illuminate\View\View;

class EditController extends Controller
{
    public function show(Collection $collection): View
    {
        abort_unless($collection->is_published, 404);

        $collection->load(['products' => fn ($q) => $q->visibleOnStorefront()]);

        return view('pages.edit', [
            'collection' => $collection,
            'products' => $collection->products,
        ]);
    }
}
