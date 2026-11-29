<?php

namespace App\Http\Controllers;

use App\Http\Requests\CertificationRequest;
use App\Models\Category;
use App\Models\Certification;
use App\Models\Employee;
use App\Support\Qr;
use App\Support\SimpleXlsx;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CertificationController extends Controller
{
    private const FILTERS = ['q', 'category_id', 'employee_id', 'status', 'expiry_from', 'expiry_to'];

    /* ================================================================== */
    /* Listing, search, filter                                             */
    /* ================================================================== */

    public function index(Request $request): View
    {
        $certifications = $this->filteredQuery($request)
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('certifications.index', [
            'certifications' => $certifications,
            'categories'     => Category::orderBy('name')->get(),
            'employees'      => $request->user()->isEmployee() ? collect() : Employee::orderBy('name')->get(),
        ]);
    }

    private function filteredQuery(Request $request)
    {
        return Certification::with(['employee', 'category'])
            ->visibleTo($request->user())
            ->filter($request->only(self::FILTERS));
    }

    /* ================================================================== */
    /* Create / Update                                                     */
    /* ================================================================== */

    public function create(): View
    {
        return view('certifications.form', [
            'certification' => new Certification(['status' => 'pending']),
            'nextNumber'    => Certification::generateNumber(),
            'categories'    => Category::active()->orderBy('name')->get(),
            'employees'     => Employee::orderBy('name')->get(),
        ]);
    }

    public function store(CertificationRequest $request): RedirectResponse
    {
        $data = $request->validated();
        unset($data['certificate_file'], $data['remove_file']);

        if ($request->hasFile('certificate_file')) {
            $data['file_path'] = $request->file('certificate_file')->store('certificates', 'public');
        }

        // only the admin chooses the status; staff entries wait for approval
        if (! $request->user()->isAdmin() || empty($data['status'])) {
            $data['status'] = $request->user()->isAdmin() ? 'active' : 'pending';
        }

        $certification = Certification::create($data);

        return redirect()
            ->route('certifications.show', $certification)
            ->with('success', 'Certification added successfully. Certificate No: ' . $certification->certificate_number);
    }

    public function edit(Certification $certification): View
    {
        return view('certifications.form', [
            'certification' => $certification,
            'nextNumber'    => $certification->certificate_number,
            'categories'    => Category::orderBy('name')->get(),
            'employees'     => Employee::orderBy('name')->get(),
        ]);
    }

    public function update(CertificationRequest $request, Certification $certification): RedirectResponse
    {
        $data = $request->validated();
        $removeFile = (bool) ($data['remove_file'] ?? false);
        unset($data['certificate_file'], $data['remove_file']);

        if (! $request->user()->isAdmin()) {
            unset($data['status']); // staff cannot change status
        } elseif (empty($data['status'])) {
            unset($data['status']);
        }

        if ($request->hasFile('certificate_file')) {
            $this->deleteFile($certification);
            $data['file_path'] = $request->file('certificate_file')->store('certificates', 'public');
        } elseif ($removeFile) {
            $this->deleteFile($certification);
            $data['file_path'] = null;
        }

        $certification->update($data);

        return redirect()
            ->route('certifications.show', $certification)
            ->with('success', 'Certification updated successfully.');
    }

    /* ================================================================== */
    /* Show / preview / downloads                                          */
    /* ================================================================== */

    public function show(Certification $certification): View
    {
        $this->authorizeView($certification);

        $certification->load(['employee', 'category', 'renewals.requester', 'renewals.processor']);

        return view('certifications.show', [
            'certification'  => $certification,
            'qrSvg'          => Qr::svg($certification->verify_url, 170),
            'hasPendingRenewal' => $certification->renewals->contains('status', 'pending'),
        ]);
    }

    /** Inline preview of the uploaded file (image / PDF). */
    public function file(Certification $certification)
    {
        $this->authorizeView($certification);
        abort_unless($certification->file_path && Storage::disk('public')->exists($certification->file_path), 404, 'No file uploaded.');

        return Storage::disk('public')->response($certification->file_path);
    }

    /** Download the originally uploaded file. */
    public function downloadFile(Certification $certification)
    {
        $this->authorizeView($certification);
        abort_unless($certification->file_path && Storage::disk('public')->exists($certification->file_path), 404, 'No file uploaded.');

        return Storage::disk('public')->download(
            $certification->file_path,
            $certification->certificate_number . '.' . $certification->file_extension
        );
    }

    /** Download a generated certificate PDF (with QR code). */
    public function downloadPdf(Certification $certification)
    {
        $this->authorizeView($certification);

        if (in_array($certification->display_status, ['pending', 'rejected'], true)) {
            return back()->with('error', 'Certificate PDF is available only after the certification is approved.');
        }

        $certification->load(['employee', 'category']);

        $pdf = Pdf::loadView('pdf.certificate', [
            'certification' => $certification,
            'qr'            => Qr::dataUri($certification->verify_url, 160),
        ])->setPaper('a4', 'landscape');

        return $pdf->download($certification->certificate_number . '.pdf');
    }

    /* ================================================================== */
    /* Exports (respect the current search / filters)                      */
    /* ================================================================== */

    public function exportExcel(Request $request)
    {
        $items = $this->filteredQuery($request)->latest()->get();

        $headers = [
            '#', 'Certificate No', 'Certificate Name', 'Holder', 'Employee ID', 'Category',
            'Issuing Organization', 'Issue Date', 'Expiry Date', 'Status', 'Description',
        ];

        $rows = [];
        foreach ($items as $i => $c) {
            $rows[] = [
                $i + 1,
                $c->certificate_number,
                $c->certificate_name,
                $c->employee?->name,
                $c->employee?->employee_code,
                $c->category?->name,
                $c->issuing_organization,
                $c->issue_date->format('d-m-Y'),
                $c->expiry_date?->format('d-m-Y') ?? 'No expiry',
                ucfirst($c->display_status),
                $c->description,
            ];
        }

        $tmp = tempnam(sys_get_temp_dir(), 'cert') . '.xlsx';
        SimpleXlsx::create($tmp, $headers, $rows);

        return response()
            ->download($tmp, 'certifications-' . now()->format('Y-m-d') . '.xlsx')
            ->deleteFileAfterSend(true);
    }

    public function exportPdf(Request $request)
    {
        $items = $this->filteredQuery($request)->latest()->get();

        return Pdf::loadView('pdf.certifications', ['items' => $items])
            ->setPaper('a4', 'landscape')
            ->download('certifications-' . now()->format('Y-m-d') . '.pdf');
    }

    /* ================================================================== */
    /* Admin only: delete, approve / reject, bulk, trash                   */
    /* ================================================================== */

    public function destroy(Certification $certification): RedirectResponse
    {
        $certification->delete(); // soft delete

        return redirect()
            ->route('certifications.index')
            ->with('success', 'Certification moved to Trash. You can restore it from the Trash page.');
    }

    public function approve(Certification $certification): RedirectResponse
    {
        $certification->update(['status' => 'active']);

        return back()->with('success', 'Certification approved.');
    }

    public function reject(Certification $certification): RedirectResponse
    {
        $certification->update(['status' => 'rejected']);

        return back()->with('success', 'Certification rejected.');
    }

    public function bulkDelete(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids'   => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:certifications,id'],
        ], [
            'ids.required' => 'Please select at least one certification.',
            'ids.min'      => 'Please select at least one certification.',
        ]);

        $count = 0;
        foreach (Certification::whereIn('id', $data['ids'])->get() as $certification) {
            $certification->delete();
            $count++;
        }

        return back()->with('success', "{$count} certification(s) moved to Trash.");
    }

    public function bulkStatus(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids'    => ['required', 'array', 'min:1'],
            'ids.*'  => ['integer', 'exists:certifications,id'],
            'status' => ['required', 'in:' . implode(',', Certification::STATUSES)],
        ], [
            'ids.required'    => 'Please select at least one certification.',
            'ids.min'         => 'Please select at least one certification.',
            'status.required' => 'Please choose the new status.',
            'status.in'       => 'Please choose a valid status.',
        ]);

        $count = 0;
        foreach (Certification::whereIn('id', $data['ids'])->get() as $certification) {
            $certification->update(['status' => $data['status']]);
            $count++;
        }

        return back()->with('success', "Status of {$count} certification(s) changed to " . ucfirst($data['status']) . '.');
    }

    public function trash(Request $request): View
    {
        $certifications = Certification::onlyTrashed()
            ->with(['employee', 'category'])
            ->when($request->query('q'), fn ($q, $t) => $q->where(function ($w) use ($t) {
                $w->where('certificate_number', 'like', "%{$t}%")->orWhere('certificate_name', 'like', "%{$t}%");
            }))
            ->latest('deleted_at')
            ->paginate(10)
            ->withQueryString();

        return view('certifications.trash', compact('certifications'));
    }

    public function restore(int $id): RedirectResponse
    {
        $certification = Certification::onlyTrashed()->findOrFail($id);
        $certification->restore();

        return redirect()->route('certifications.trash')->with('success', 'Certification restored successfully.');
    }

    public function forceDelete(int $id): RedirectResponse
    {
        $certification = Certification::onlyTrashed()->findOrFail($id);
        $this->deleteFile($certification);
        $certification->forceDelete();

        return redirect()->route('certifications.trash')->with('success', 'Certification permanently deleted.');
    }

    /* ================================================================== */

    private function authorizeView(Certification $certification): void
    {
        $user = auth()->user();

        abort_if(
            $user->isEmployee() && (int) $certification->employee_id !== (int) $user->employee_id,
            403,
            'You can only access your own certifications.'
        );
    }

    private function deleteFile(Certification $certification): void
    {
        if ($certification->file_path) {
            Storage::disk('public')->delete($certification->file_path);
        }
    }
}
