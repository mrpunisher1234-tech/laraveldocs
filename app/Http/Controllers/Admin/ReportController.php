<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\IssueReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(): View
    {
        return view('admin.reports.index', [
            'reports' => IssueReport::latest('id')->paginate(20),
        ]);
    }

    public function destroy(IssueReport $report): RedirectResponse
    {
        $report->delete();

        return back()->with('success', 'گزارش حذف شد.');
    }
}