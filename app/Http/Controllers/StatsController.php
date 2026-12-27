<?php

namespace App\Http\Controllers;

use App\Models\Template;
use App\Support\Analytics;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StatsController extends Controller
{
    public function show(Request $request, Template $template): Response
    {
        abort_unless($template->isOwnedBy($request->user()->id), 404);

        $period = $request->query('period', 'tout');
        if (! in_array($period, ['7j', '30j', 'tout'], true)) {
            $period = 'tout';
        }

        return Inertia::render('Stats/Show', [
            'template' => ['id' => $template->id, 'title' => $template->title],
            'stats' => Analytics::stats($template->id, $template->liveSchema(), $period),
        ]);
    }
}
