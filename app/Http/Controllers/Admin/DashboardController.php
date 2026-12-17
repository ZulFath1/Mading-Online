<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AnalyticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly AnalyticsService $analyticsService
    ) {}

    public function index(Request $request): View
    {
        $data = $this->analyticsService->getDashboardData(
            $request->string('from')->toString() ?: null,
            $request->string('to')->toString() ?: null
        );

        return view('admin.dashboard', $data);
    }
}
