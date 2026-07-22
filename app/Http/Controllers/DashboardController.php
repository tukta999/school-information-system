<?php

namespace App\Http\Controllers;

use App\Services\StudentDashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, StudentDashboardService $dashboardService): View
    {
        $requestedYearId = filter_var(
            $request->input('academic_year_id'),
            FILTER_VALIDATE_INT,
            FILTER_NULL_ON_FAILURE,
        );

        return view('dashboard', $dashboardService->summary($requestedYearId));
    }
}
