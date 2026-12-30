<?php

namespace App\Http\Controllers\Eo;

use App\Support\PerPage;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Eo\Concerns\OwnsRecords;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** The EO manager creates and deactivates its own gate/cashier accounts. */
class StaffController extends Controller
{
    use OwnsRecords;

    public function index()
    {
        return view('eo.staff.index', [
            'staff' => User::where('role', User::ROLE_EO_STAFF)->where('eo_id', $this->eoId())->orderBy('name')->paginate(PerPage::from(request()))->withQueryString(),
        ]);
    }

    public function create()
    {
        return view('eo.staff.form', ['staff' => new User(['is_active' => true])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, null);
        $staff = User::create($data + ['role' => User::ROLE_EO_STAFF, 'eo_id' => $this->eoId()]);
        AuditLog::record('eo_staff.created', $staff);

        return redirect()->route('eo.staff.index')->with('status', 'Akun staf dibuat.');
    }

    public function edit(User $staff)
    {
        $this->authorizeStaff($staff);

        return view('eo.staff.form', compact('staff'));
    }

    public function update(Request $request, User $staff)
    {
        $this->authorizeStaff($staff);
        $data = $this->validated($request, $staff);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $staff->update($data);
        AuditLog::record('eo_staff.updated', $staff);

        return redirect()->route('eo.staff.index')->with('status', 'Akun staf disimpan.');
    }

    private function authorizeStaff(User $staff): void
    {
        abort_unless($staff->role === User::ROLE_EO_STAFF, 404);
        $this->authorizeOwner($staff->eo_id);
    }

    private function validated(Request $request, ?User $staff): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', new \App\Rules\PersonName],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($staff?->id)],
            'phone' => ['nullable', 'string', 'max:30', \App\Support\Phone::rule()],
            'password' => [$staff ? 'nullable' : 'required', 'string', 'min:8'],
        ]);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
