<?php

namespace App\Http\Controllers;

use App\Models\Certification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Public pages (no login) - opened when someone scans the certificate QR code.
 */
class VerificationController extends Controller
{
    public function index(): View
    {
        return view('verify.index');
    }

    public function search(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'certificate_number' => ['required', 'string', 'max:30'],
        ], [
            'certificate_number.required' => 'Please enter a certificate number.',
        ]);

        $certification = Certification::where('certificate_number', trim($data['certificate_number']))->first();

        if (! $certification) {
            return back()
                ->withInput()
                ->withErrors(['certificate_number' => 'No certificate found with this number in our system.']);
        }

        return redirect()->route('verify.show', $certification->verification_token);
    }

    public function show(string $token): View
    {
        $certification = Certification::with(['employee', 'category'])
            ->where('verification_token', $token)
            ->first();

        return view('verify.show', compact('certification'));
    }
}
