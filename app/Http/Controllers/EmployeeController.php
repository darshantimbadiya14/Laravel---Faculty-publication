<?php

namespace App\Http\Controllers;

use App\Http\Requests\EmployeeRequest;
use App\Models\Certification;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $employees = Employee::withCount('certifications')
            ->when($request->query('q'), function ($q, $t) {
                $q->where(function ($w) use ($t) {
                    $w->where('name', 'like', "%{$t}%")
                      ->orWhere('employee_code', 'like', "%{$t}%")
                      ->orWhere('email', 'like', "%{$t}%")
                      ->orWhere('department', 'like', "%{$t}%");
                });
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('employees.index', compact('employees'));
    }

    public function create(): View
    {
        return view('employees.form', [
            'employee' => new Employee(['employee_code' => Employee::nextCode()]),
        ]);
    }

    public function store(EmployeeRequest $request): RedirectResponse
    {
        $data = $request->validated();
        unset($data['password'], $data['profile_image']);

        if ($request->hasFile('profile_image')) {
            $data['profile_image'] = $request->file('profile_image')->store('employees', 'public');
        }

        $employee = Employee::create($data);
        $this->syncLogin($employee, $request->input('password'));

        return redirect()->route('employees.show', $employee)->with('success', 'Employee added successfully.');
    }

    public function show(Employee $employee): View
    {
        $certifications = $employee->certifications()->with('category')->latest()->get();

        return view('employees.show', compact('employee', 'certifications'));
    }

    public function edit(Employee $employee): View
    {
        return view('employees.form', compact('employee'));
    }

    public function update(EmployeeRequest $request, Employee $employee): RedirectResponse
    {
        $data = $request->validated();
        unset($data['password'], $data['profile_image']);

        if ($request->hasFile('profile_image')) {
            if ($employee->profile_image) {
                Storage::disk('public')->delete($employee->profile_image);
            }
            $data['profile_image'] = $request->file('profile_image')->store('employees', 'public');
        }

        $employee->update($data);

        // keep the login e-mail / name in sync, and set a new password only if one was typed
        $this->syncLogin($employee, $request->input('password'));

        return redirect()->route('employees.show', $employee)->with('success', 'Employee updated successfully.');
    }

    public function destroy(Employee $employee): RedirectResponse
    {
        if (Certification::withTrashed()->where('employee_id', $employee->id)->exists()) {
            return back()->with('error', 'This employee has certifications. Delete those certifications first.');
        }

        if ($employee->profile_image) {
            Storage::disk('public')->delete($employee->profile_image);
        }

        $employee->user()?->delete();
        $employee->delete();

        return redirect()->route('employees.index')->with('success', 'Employee deleted successfully.');
    }

    /** Creates / updates the employee's login account (role = employee). */
    private function syncLogin(Employee $employee, ?string $password): void
    {
        $user = $employee->user;

        if ($user) {
            $attrs = ['name' => $employee->name, 'email' => $employee->email];
            if ($password) {
                $attrs['password'] = $password;
            }
            $user->update($attrs);

            return;
        }

        if ($password) {
            User::create([
                'name'        => $employee->name,
                'email'       => $employee->email,
                'password'    => $password,
                'role'        => 'employee',
                'employee_id' => $employee->id,
            ]);
        }
    }
}
