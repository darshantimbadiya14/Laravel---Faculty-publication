<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $logs = ActivityLog::with('user')
            ->when($request->query('user_id'), function ($q, $v) {
                return $v === 'system' ? $q->whereNull('user_id') : $q->where('user_id', $v);
            })
            ->when($request->query('action'), fn ($q, $v) => $q->where('action', $v))
            ->when($request->query('subject_type'), fn ($q, $v) => $q->where('subject_type', $v))
            ->when($request->query('date'), fn ($q, $v) => $q->whereDate('created_at', $v))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('logs.index', [
            'logs' => $logs,
            'users' => User::orderBy('name')->get(['id', 'name']),
            'subjectTypes' => ['Publication', 'Faculty', 'Certification', 'Employee', 'Category', 'CertificateRenewal'],
            'actions' => ['created', 'updated', 'deleted', 'restored', 'force_deleted'],
        ]);
    }
}
