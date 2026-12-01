<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportProblemRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * "Reporte um problema", in the footer. Reports go to the application log for the team to read.
 */
class ReportProblemController extends Controller
{
    public function create(Request $request): View
    {
        return view('pages.report', [
            // The page the person came from, when it is one of ours.
            'page' => str_starts_with((string) $request->headers->get('referer'), url('/')) ? $request->headers->get('referer') : null,
        ]);
    }

    public function store(ReportProblemRequest $request): RedirectResponse
    {
        $feedback = $request->validated('feedback');
        $informedData = $request->informedData();

        logger()->info("Error reported: $feedback", $informedData);

        return redirect()->route('pages.report')->with('success', __('pages.report.sent'));
    }
}
