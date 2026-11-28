<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ResetStaffPasswordRequest;
use App\Http\Requests\Admin\StoreStaffRequest;
use App\Http\Requests\Admin\UpdateStaffRequest;
use App\Models\User;
use App\Services\AdminAuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function __construct(private readonly AdminAuditLogger $auditLogger) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $query = User::query()->where('role', 'cashier');

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($status = $request->query('status')) {
            if ($status === 'active') {
                $query->where('is_active', true)->whereNotNull('email_verified_at');
            } elseif ($status === 'inactive') {
                $query->where('is_active', false);
            } elseif ($status === 'unverified') {
                $query->whereNull('email_verified_at')->where('is_active', true);
            }
        }

        $staffMembers = $query->latest()->paginate(10)->withQueryString();

        return view('admin.staff.index', [
            'staffMembers' => $staffMembers,
            'search' => $request->query('search'),
            'currentStatus' => $request->query('status'),
        ]);
    }

    public function store(StoreStaffRequest $request): RedirectResponse
    {
        Gate::authorize('create', User::class);

        $validated = $request->validated();

        $staff = new User([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make((string) $validated['password']),
        ]);

        // Set role and flags explicitly (never via mass assignment)
        $staff->role = 'cashier';
        $staff->is_active = true;
        $staff->email_verified_at = null;
        $staff->must_change_password = true;
        $staff->save();

        // Send verification email — failure must not break staff creation
        try {
            $staff->sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            Log::error('Failed to send staff verification email.', [
                'user_id' => $staff->id,
                'exception' => $e->getMessage(),
            ]);
        }

        $this->auditLogger->log(
            'staff_created',
            $staff,
            [],
            [
                'name' => $staff->name,
                'email' => $staff->email,
                'phone' => $staff->phone,
                'role' => 'cashier',
                'is_active' => true,
            ]
        );

        return redirect()->route('admin.staff.index')
            ->with('success', "Cashier account for '{$staff->name}' created. A verification email has been sent.");
    }

    public function update(UpdateStaffRequest $request, User $staff): RedirectResponse
    {
        abort_unless($staff->isCashier(), 404);
        Gate::authorize('update', $staff);

        $before = [
            'name' => $staff->name,
            'email' => $staff->email,
            'phone' => $staff->phone,
        ];

        $emailChanged = mb_strtolower(trim((string) $request->validated('email'))) !== mb_strtolower($staff->email);

        $staff->update($request->validated());

        // Email change → reset verification and send new link
        if ($emailChanged) {
            $staff->email_verified_at = null;
            $staff->save();

            $this->invalidateUserSessions($staff->id);

            try {
                $staff->sendEmailVerificationNotification();
            } catch (\Throwable $e) {
                Log::error('Failed to send staff re-verification email.', [
                    'user_id' => $staff->id,
                    'exception' => $e->getMessage(),
                ]);
            }
        }

        $after = [
            'name' => $staff->name,
            'email' => $staff->email,
            'phone' => $staff->phone,
        ];

        $this->auditLogger->log('staff_updated', $staff, $before, $after);

        $message = "Cashier '{$staff->name}' updated successfully.";
        if ($emailChanged) {
            $message .= ' A new verification email has been sent.';
        }

        return redirect()->route('admin.staff.index')->with('success', $message);
    }

    public function toggleActive(User $staff): RedirectResponse
    {
        abort_unless($staff->isCashier(), 404);
        Gate::authorize('toggleActive', $staff);

        $before = ['is_active' => (bool) $staff->is_active];
        $newState = ! $staff->is_active;

        $staff->is_active = $newState;
        if (! $newState) {
            $staff->setRememberToken(Str::random(60));
        }
        $staff->save();

        if (! $newState) {
            $this->invalidateUserSessions($staff->id);
        }

        $this->auditLogger->log(
            $newState ? 'staff_activated' : 'staff_deactivated',
            $staff,
            $before,
            ['is_active' => $newState]
        );

        $verb = $newState ? 'activated' : 'deactivated';

        return redirect()->route('admin.staff.index')
            ->with('success', "Cashier '{$staff->name}' has been {$verb}.");
    }

    public function resetPassword(ResetStaffPasswordRequest $request, User $staff): RedirectResponse
    {
        abort_unless($staff->isCashier(), 404);
        Gate::authorize('resetPassword', $staff);

        $validated = $request->validated();

        $staff->password = Hash::make((string) $validated['password']);
        $staff->must_change_password = true;
        $staff->setRememberToken(Str::random(60));
        $staff->save();

        $this->invalidateUserSessions($staff->id);

        $this->auditLogger->log(
            'staff_password_reset',
            $staff,
            [],
            ['password_reset' => true, 'must_change_password' => true]
        );

        return redirect()->route('admin.staff.index')
            ->with('success', "Password reset for '{$staff->name}'. Existing sessions have been terminated.");
    }

    public function resendVerification(User $staff): RedirectResponse
    {
        abort_unless($staff->isCashier(), 404);
        Gate::authorize('update', $staff);

        if ($staff->hasVerifiedEmail()) {
            return redirect()->route('admin.staff.index')
                ->with('info', "'{$staff->name}' is already verified.");
        }

        try {
            $staff->sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            Log::error('Failed to resend staff verification email.', [
                'user_id' => $staff->id,
                'exception' => $e->getMessage(),
            ]);

            return redirect()->route('admin.staff.index')
                ->with('error', 'Could not send the verification email. Please try again later.');
        }

        $this->auditLogger->log('staff_verification_resent', $staff, [], []);

        return redirect()->route('admin.staff.index')
            ->with('success', "Verification email resent to '{$staff->name}'.");
    }

    public function destroy(User $staff): RedirectResponse
    {
        abort_unless($staff->isCashier(), 404);
        Gate::authorize('delete', $staff);

        $before = [
            'id' => $staff->id,
            'name' => $staff->name,
            'email' => $staff->email,
            'role' => $staff->role,
            'is_active' => (bool) $staff->is_active,
        ];
        $staffId = $staff->id;
        $staffName = $staff->name;

        $this->invalidateUserSessions($staffId);
        $staff->delete();

        $this->auditLogger->log('staff_deleted', User::class, $before, [], $staffId);

        return redirect()->route('admin.staff.index')
            ->with('success', "Cashier '{$staffName}' deleted successfully.");
    }

    /**
     * Delete all stored sessions for the given user when using the database session driver.
     */
    private function invalidateUserSessions(int $userId): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $userId)
                ->delete();
        }
    }
}
