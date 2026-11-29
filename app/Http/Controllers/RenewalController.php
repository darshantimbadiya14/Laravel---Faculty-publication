<?php

namespace App\Http\Controllers;

use App\Models\CertificateRenewal;
use App\Models\Certification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RenewalController extends Controller
{
    /** Renewal requests + history (employees see only their own). */
    public function index(Request $request): View
    {
        $renewals = CertificateRenewal::with(['certification.employee', 'requester', 'processor'])
            ->whereHas('certification', fn ($q) => $q->visibleTo($request->user()))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('renewals.index', compact('renewals'));
    }

    /**
     * Admin  -> renews immediately (history row = approved).
     * Others -> submit a renewal request (history row = pending, admin approves later).
     */
    public function store(Request $request, Certification $certification): RedirectResponse
    {
        $user = $request->user();

        abort_if(
            $user->isEmployee() && (int) $certification->employee_id !== (int) $user->employee_id,
            403,
            'You can only renew your own certifications.'
        );

        if (in_array($certification->display_status, ['pending', 'rejected'], true)) {
            return back()->with('error', 'Only approved certifications can be renewed.');
        }

        if ($certification->renewals()->where('status', 'pending')->exists()) {
            return back()->with('error', 'A renewal request is already pending for this certification.');
        }

        // new expiry must be after the current expiry (or after today if already expired / no expiry)
        $minDate = ($certification->expiry_date && $certification->expiry_date->isFuture())
            ? $certification->expiry_date
            : today();

        $data = $request->validate([
            'new_expiry_date' => ['required', 'date', 'after:' . $minDate->toDateString()],
            'remarks'         => ['nullable', 'string', 'max:500'],
        ], [
            'new_expiry_date.required' => 'Please enter the new expiry date.',
            'new_expiry_date.date'     => 'New expiry date must be a valid date.',
            'new_expiry_date.after'    => 'New expiry date must be after ' . $minDate->format('d-m-Y') . '.',
            'remarks.max'              => 'Remarks may not be longer than 500 characters.',
        ]);

        $renewal = DB::transaction(function () use ($user, $certification, $data) {
            $isAdmin = $user->isAdmin();

            $renewal = CertificateRenewal::create([
                'certification_id' => $certification->id,
                'requested_by'     => $user->id,
                'old_expiry_date'  => $certification->expiry_date?->toDateString(),
                'new_expiry_date'  => $data['new_expiry_date'],
                'remarks'          => $data['remarks'] ?? null,
                'status'           => $isAdmin ? 'approved' : 'pending',
                'processed_by'     => $isAdmin ? $user->id : null,
                'processed_at'     => $isAdmin ? now() : null,
            ]);

            if ($isAdmin) {
                $this->applyRenewal($renewal);
            }

            return $renewal;
        });

        return back()->with(
            'success',
            $renewal->status === 'approved'
                ? 'Certificate renewed. New expiry date: ' . $renewal->new_expiry_date->format('d-m-Y')
                : 'Renewal request submitted. The admin will review it.'
        );
    }

    public function approve(Request $request, CertificateRenewal $renewal): RedirectResponse
    {
        if ($renewal->status !== 'pending') {
            return back()->with('error', 'This request has already been processed.');
        }

        DB::transaction(function () use ($request, $renewal) {
            $renewal->update([
                'status'       => 'approved',
                'processed_by' => $request->user()->id,
                'processed_at' => now(),
            ]);
            $this->applyRenewal($renewal);
        });

        return back()->with('success', 'Renewal approved. The certificate is active again with the new expiry date.');
    }

    public function reject(Request $request, CertificateRenewal $renewal): RedirectResponse
    {
        if ($renewal->status !== 'pending') {
            return back()->with('error', 'This request has already been processed.');
        }

        $renewal->update([
            'status'       => 'rejected',
            'processed_by' => $request->user()->id,
            'processed_at' => now(),
        ]);

        return back()->with('success', 'Renewal request rejected.');
    }

    private function applyRenewal(CertificateRenewal $renewal): void
    {
        $renewal->certification->update([
            'expiry_date' => $renewal->new_expiry_date->toDateString(),
            'status'      => 'active',
        ]);
    }
}
