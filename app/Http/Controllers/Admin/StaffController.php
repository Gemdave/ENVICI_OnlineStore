<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmployeeProfile;
use App\Models\User;
use App\Support\Audit;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    // List employees and admins.
    public function index()
    {
        $staff = User::with('employeeProfile')->whereIn('role', ['employee', 'admin'])->orderBy('role')->orderBy('name')->get();

        return view('admin.staff.index', compact('staff'));
    }

    // Show the empty staff form.
    public function create()
    {
        return view('admin.staff.form', ['staff' => new User(['role' => 'employee', 'is_active' => true]), 'profile' => new EmployeeProfile(['employee_type' => 'commission'])]);
    }

    // Create an employee or admin account (already verified).
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'min:8'],
            'role' => ['required', Rule::in(['employee', 'admin'])],
        ] + $this->profileRules($request));

        $user = new User(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password'], 'role' => $data['role'], 'is_active' => true]);
        $user->forceFill(['email_verified_at' => now()])->save();

        if ($user->role === 'employee') {
            EmployeeProfile::create($this->profileData($user, $data));
        }
        Audit::log('staff.created', $user);

        return redirect()->route('admin.staff')->with('status', $user->name.' was added.');
    }

    // Show the edit form.
    public function edit(User $staff)
    {
        abort_unless(in_array($staff->role, ['employee', 'admin'], true), 404);

        return view('admin.staff.form', ['staff' => $staff, 'profile' => $staff->employeeProfile ?? new EmployeeProfile(['employee_type' => 'commission'])]);
    }

    // Save changes to a staff member.
    public function update(Request $request, User $staff)
    {
        abort_unless(in_array($staff->role, ['employee', 'admin'], true), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($staff->id)],
            'password' => ['nullable', 'min:8'],
        ] + $this->profileRules($request, $staff->role));

        $active = $request->boolean('is_active');
        if ((int) $staff->id === (int) $request->user()->id && ! $active) {
            return back()->withErrors(['is_active' => 'You cannot deactivate your own account.'])->withInput();
        }

        $staff->name = $data['name'];
        $staff->email = $data['email'];
        $staff->is_active = $active;
        if (! empty($data['password'])) {
            $staff->password = $data['password'];
        }
        $staff->save();

        if ($staff->role === 'employee') {
            EmployeeProfile::updateOrCreate(['user_id' => $staff->id], $this->profileData($staff, $data));
        }
        Audit::log('staff.updated', $staff);

        return redirect()->route('admin.staff')->with('status', 'Changes saved.');
    }

    // Validation rules for the employee-only fields.
    private function profileRules(Request $request, ?string $role = null): array
    {
        $isEmployee = ($role ?? $request->input('role')) === 'employee';

        return $isEmployee ? [
            'employee_type' => ['required', Rule::in(['commission', 'non_commission'])],
            'fixed_commission_pct' => ['required_if:employee_type,non_commission', 'nullable', 'numeric', 'min:0', 'max:100000'],
            'admin_fee_pct' => ['required', 'numeric', 'min:0', 'max:100'],
        ] : [];
    }

    // Convert the validated percentages into the stored employee profile fields.
    private function profileData(User $user, array $data): array
    {
        $isCommission = $data['employee_type'] === 'commission';

        return [
            'user_id' => $user->id,
            'employee_type' => $data['employee_type'],
            'fixed_commission_bp' => $isCommission ? 0 : Money::pctToBp($data['fixed_commission_pct'] ?? 0),
            'admin_fee_bp' => Money::pctToBp($data['admin_fee_pct']),
        ];
    }
}
