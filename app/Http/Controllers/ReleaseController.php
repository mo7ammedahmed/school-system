<?php

namespace App\Http\Controllers;

use App\Support\ReleaseNotes;
use Inertia\Inertia;
use Inertia\Response;

class ReleaseController extends Controller
{
    /**
     * Hidden admin-only release notes page.
     */
    public function index(): Response
    {
        return Inertia::render('Releases/Index', [
            'releases' => ReleaseNotes::all(),
        ]);
    }
}
