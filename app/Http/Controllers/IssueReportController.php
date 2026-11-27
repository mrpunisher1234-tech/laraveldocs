<?php

namespace App\Http\Controllers;

use App\Models\IssueReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IssueReportController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:190'],
            'message' => ['required', 'string', 'min:5', 'max:2000'],
            'page_title' => ['nullable', 'string', 'max:190'],
            'page_url' => ['nullable', 'string', 'max:2048'],
        ], [], [
            'email' => 'ایمیل',
            'message' => 'متن گزارش',
        ]);

        IssueReport::create([
            'email' => $data['email'],
            'message' => $data['message'],
            'page_title' => $data['page_title'] ?? null,
            'page_url' => $data['page_url'] ?? null,
            'ip' => $request->ip(),
        ]);

        return response()->json([
            'message' => 'گزارش شما ثبت شد. برنامه‌نویس به زودی مشکل را بررسی می‌کند',
        ], 201);
    }
}