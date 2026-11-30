<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\CertificateRenewal;
use App\Models\Certification;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $stats = [
            'total'    => Certification::visibleTo($user)->count(),
            'active'   => Certification::visibleTo($user)->activeNow()->count(),
            'expired'  => Certification::visibleTo($user)->expiredNow()->count(),
            'pending'  => Certification::visibleTo($user)->where('status', 'pending')->count(),
            'rejected' => Certification::visibleTo($user)->where('status', 'rejected')->count(),
            'expiring' => Certification::visibleTo($user)->expiringSoon()->count(),
        ];

        $expiringSoon = Certification::with(['employee', 'category'])
            ->visibleTo($user)
            ->expiringSoon()
            ->orderBy('expiry_date')
            ->limit(8)
            ->get();

        $recent = Certification::with(['employee', 'category'])
            ->visibleTo($user)
            ->latest()
            ->limit(6)
            ->get();

        $categoryStats = Category::withCount(['certifications' => fn ($q) => $q->visibleTo($user)])
            ->orderByDesc('certifications_count')
            ->get()
            ->filter(fn ($c) => $c->certifications_count > 0);

        $extra = [];
        if ($user->isAdmin()) {
            $extra = [
                'employees'        => Employee::count(),
                'pendingRenewals'  => CertificateRenewal::where('status', 'pending')->count(),
                'recentActivities' => ActivityLog::with('user')->latest()->limit(6)->get(),
            ];
        }

        return view('dashboard.index', compact('stats', 'expiringSoon', 'recent', 'categoryStats', 'extra'));
    }

    /** Admin button: run the expiry reminder job right now (the scheduler does it daily). */
    public function runReminders(): RedirectResponse
    {
        Artisan::call('certificates:send-reminders');

        return back()->with('success', trim(Artisan::output()));
    }
}
