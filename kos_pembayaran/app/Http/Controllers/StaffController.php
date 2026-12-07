<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\StaffInvitation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StaffController extends Controller
{
    private const MAX_STAFF_PER_OWNER = 2;

    public function index(Request $request): View
    {
        $owner = $request->user();
        $staff = User::query()
            ->where('role', 'staff')
            ->whereHas('assignedProperties', fn ($query) => $query->where('properties.user_id', $owner->id))
            ->with(['assignedProperties' => fn ($query) => $query->where('properties.user_id', $owner->id)])
            ->orderBy('name')
            ->get();

        $invitations = StaffInvitation::query()
            ->where('invited_by_user_id', $owner->id)
            ->where('status', 'pending')
            ->with('properties')
            ->latest()
            ->get();

        $activeStaffCount = $staff->where('status', 'active')->count();
        $pendingInvitationCount = StaffInvitation::query()
            ->where('invited_by_user_id', $owner->id)
            ->where('status', 'pending')
            ->where('expires_at', '>', now())
            ->count();

        return view('staff.index', [
            'staffMembers' => $staff,
            'invitations' => $invitations,
            'properties' => $owner->properties()->where('is_active', true)->orderBy('name')->get(),
            'invitationUrl' => $request->session()->get('invitation_url'),
            'staffCapacity' => self::MAX_STAFF_PER_OWNER,
            'staffCount' => $activeStaffCount + $pendingInvitationCount,
        ]);
    }

    public function invite(Request $request): RedirectResponse
    {
        $owner = $request->user();
        $email = $request->input('email');
        if (is_string($email)) {
            $request->merge(['email' => Str::lower(trim($email))]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'regex:/^[^@\s]+@[^@\s]+\.[a-zA-Z]{2,}$/', 'lowercase', 'max:255', Rule::unique('users', 'email')],
            'property_ids' => ['required', 'array', 'min:1'],
            'property_ids.*' => [
                'required',
                'integer',
                Rule::exists('properties', 'id')->where('user_id', $owner->id)->where('is_active', true),
            ],
        ], [
            'property_ids.required' => 'Pilih setidaknya satu properti untuk petugas.',
            'property_ids.min' => 'Pilih setidaknya satu properti untuk petugas.',
        ]);

        $token = Str::random(64);
        $invitation = DB::transaction(function () use ($validated, $owner, $token): StaffInvitation {
            User::query()->whereKey($owner->id)->lockForUpdate()->firstOrFail();

            StaffInvitation::query()
                ->where('invited_by_user_id', $owner->id)
                ->where('email', $validated['email'])
                ->where('status', 'pending')
                ->update(['status' => 'revoked']);

            $activeStaffCount = User::query()
                ->where('role', 'staff')
                ->where('status', 'active')
                ->whereHas('assignedProperties', fn ($query) => $query->where('properties.user_id', $owner->id))
                ->count();
            $pendingInvitationCount = StaffInvitation::query()
                ->where('invited_by_user_id', $owner->id)
                ->where('status', 'pending')
                ->where('expires_at', '>', now())
                ->count();

            if ($activeStaffCount + $pendingInvitationCount >= self::MAX_STAFF_PER_OWNER) {
                throw ValidationException::withMessages([
                    'staff' => 'Maksimal dua petugas aktif atau undangan petugas.',
                ]);
            }

            $invitation = StaffInvitation::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'token_hash' => hash('sha256', $token),
                'invited_by_user_id' => $owner->id,
                'status' => 'pending',
                'expires_at' => now()->addDays(7),
            ]);
            $invitation->properties()->sync($validated['property_ids']);

            AuditLog::create([
                'user_id' => $owner->id,
                'entity_type' => 'StaffInvitation',
                'entity_id' => $invitation->id,
                'action' => 'invite',
                'new_values' => [
                    'email' => $invitation->email,
                    'property_ids' => $validated['property_ids'],
                    'expires_at' => $invitation->expires_at,
                ],
            ]);

            return $invitation;
        });

        return redirect()->route('staff.index')
            ->with('invitation_url', route('staff.invite.accept', ['token' => $token]))
            ->with('toast_success', 'Undangan petugas dibuat. Salin tautan untuk dibagikan.');
    }

    public function acceptForm(string $token): View
    {
        $invitation = $this->findUsableInvitation($token);

        return view('staff.accept-invitation', [
            'invitation' => $invitation,
            'token' => $token,
        ]);
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.min' => 'Password minimal 8 karakter.',
        ]);

        $user = DB::transaction(function () use ($validated, $token): User {
            $invitation = StaffInvitation::query()
                ->where('token_hash', hash('sha256', $token))
                ->lockForUpdate()
                ->first();

            abort_unless(
                $invitation
                    && $invitation->status === 'pending'
                    && $invitation->expires_at->isFuture()
                    && ! User::query()->where('email', $invitation->email)->exists(),
                404,
            );

            $user = User::create([
                'name' => $validated['name'],
                'email' => $invitation->email,
                'password' => Hash::make($validated['password']),
                'role' => 'staff',
                'status' => 'active',
            ]);

            $propertyIds = $invitation->properties()->where('is_active', true)->pluck('properties.id');
            abort_if($propertyIds->isEmpty(), 410, 'Undangan tidak berlaku. Minta pemilik mengirim undangan baru.');

            foreach ($propertyIds as $propertyId) {
                DB::table('staff_property_assignments')->updateOrInsert(
                    ['user_id' => $user->id, 'property_id' => $propertyId],
                    [
                        'assigned_by_user_id' => $invitation->invited_by_user_id,
                        'assigned_at' => now(),
                        'revoked_at' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                );
            }

            $invitation->update([
                'status' => 'accepted',
                'accepted_at' => now(),
            ]);

            AuditLog::create([
                'user_id' => $user->id,
                'entity_type' => 'User',
                'entity_id' => $user->id,
                'action' => 'accept_staff_invitation',
                'new_values' => [
                    'role' => 'staff',
                    'invitation_id' => $invitation->id,
                ],
            ]);

            return $user;
        });

        auth()->login($user);
        $request->session()->regenerate();
        $request->session()->put('auth_version', (int) $user->auth_version);

        return redirect()->route('dashboard')->with('toast_success', 'Akun petugas berhasil dibuat.');
    }

    public function updateAssignments(Request $request, User $staff): RedirectResponse
    {
        $owner = $request->user();
        abort_unless($this->hasAssignmentForOwner($staff, $owner), 404);

        $validated = $request->validate([
            'property_ids' => ['required', 'array', 'min:1'],
            'property_ids.*' => [
                'required',
                'integer',
                Rule::exists('properties', 'id')->where('user_id', $owner->id)->where('is_active', true),
            ],
        ], [
            'property_ids.required' => 'Pilih setidaknya satu properti untuk petugas.',
            'property_ids.min' => 'Pilih setidaknya satu properti untuk petugas.',
        ]);

        DB::transaction(function () use ($staff, $owner, $validated): void {
            $currentPropertyIds = $staff->assignedProperties()
                ->where('properties.user_id', $owner->id)
                ->pluck('properties.id')
                ->all();
            $propertyIds = array_map('intval', $validated['property_ids']);

            DB::table('staff_property_assignments')
                ->where('user_id', $staff->id)
                ->whereNull('revoked_at')
                ->whereIn('property_id', $owner->properties()->select('id'))
                ->whereNotIn('property_id', $propertyIds)
                ->update(['revoked_at' => now(), 'updated_at' => now()]);

            foreach ($propertyIds as $propertyId) {
                DB::table('staff_property_assignments')->updateOrInsert(
                    ['user_id' => $staff->id, 'property_id' => $propertyId],
                    [
                        'assigned_by_user_id' => $owner->id,
                        'assigned_at' => now(),
                        'revoked_at' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                );
            }

            $staff->increment('auth_version');
            AuditLog::create([
                'user_id' => $owner->id,
                'entity_type' => 'User',
                'entity_id' => $staff->id,
                'action' => 'update_staff_assignments',
                'old_values' => ['property_ids' => $currentPropertyIds],
                'new_values' => ['property_ids' => $propertyIds],
            ]);
        });

        return back()->with('toast_success', 'Penugasan properti petugas diperbarui.');
    }

    public function deactivate(Request $request, User $staff): RedirectResponse
    {
        $owner = $request->user();
        abort_unless($this->hasAssignmentForOwner($staff, $owner), 404);

        $staff->forceFill([
            'status' => 'inactive',
            'auth_version' => $staff->auth_version + 1,
        ])->save();

        AuditLog::create([
            'user_id' => $owner->id,
            'entity_type' => 'User',
            'entity_id' => $staff->id,
            'action' => 'deactivate_staff',
        ]);

        return back()->with('toast_success', 'Akun petugas dinonaktifkan.');
    }

    public function activate(Request $request, User $staff): RedirectResponse
    {
        $owner = $request->user();
        abort_unless($this->hasAssignmentForOwner($staff, $owner), 404);

        $restoredAssignments = DB::table('staff_property_assignments')
            ->where('user_id', $staff->id)
            ->whereNotNull('revoked_at')
            ->whereIn('property_id', $owner->properties()->where('is_active', true)->select('id'))
            ->update([
                'revoked_at' => null,
                'assigned_by_user_id' => $owner->id,
                'assigned_at' => now(),
                'updated_at' => now(),
            ]);

        if ($restoredAssignments === 0 && $staff->assignedProperties()
            ->where('properties.user_id', $owner->id)
            ->doesntExist()) {
            return back()->withErrors([
                'staff' => 'Pilih minimal satu properti aktif sebelum mengaktifkan kembali petugas.',
            ]);
        }

        $staff->forceFill([
            'status' => 'active',
            'auth_version' => $staff->auth_version + 1,
        ])->save();

        AuditLog::create([
            'user_id' => $owner->id,
            'entity_type' => 'User',
            'entity_id' => $staff->id,
            'action' => 'activate_staff',
        ]);

        return back()->with('toast_success', 'Akun petugas diaktifkan kembali.');
    }

    public function resetPassword(Request $request, User $staff): RedirectResponse
    {
        $owner = $request->user();
        abort_unless($this->hasAssignmentForOwner($staff, $owner), 404);

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.min' => 'Password minimal 8 karakter.',
        ]);

        $staff->forceFill([
            'password' => Hash::make($validated['password']),
            'auth_version' => $staff->auth_version + 1,
        ])->save();

        AuditLog::create([
            'user_id' => $owner->id,
            'entity_type' => 'User',
            'entity_id' => $staff->id,
            'action' => 'reset_staff_password',
        ]);

        return back()->with('toast_success', 'Password petugas diatur ulang dan sesi lama telah berakhir.');
    }

    private function hasAssignmentForOwner(User $staff, User $owner): bool
    {
        return $staff->isStaff()
            && DB::table('staff_property_assignments')
                ->join('properties', 'properties.id', '=', 'staff_property_assignments.property_id')
                ->where('staff_property_assignments.user_id', $staff->id)
                ->where('properties.user_id', $owner->id)
                ->exists();
    }

    public function revokeInvitation(Request $request, StaffInvitation $invitation): RedirectResponse
    {
        abort_unless(
            $invitation->invited_by_user_id === $request->user()->id
                && $invitation->status === 'pending',
            404,
        );

        $invitation->update(['status' => 'revoked']);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'entity_type' => 'StaffInvitation',
            'entity_id' => $invitation->id,
            'action' => 'revoke_invitation',
        ]);

        return back()->with('toast_success', 'Undangan petugas dicabut.');
    }

    private function findUsableInvitation(string $token): StaffInvitation
    {
        $invitation = StaffInvitation::query()
            ->where('token_hash', hash('sha256', $token))
            ->where('status', 'pending')
            ->where('expires_at', '>', now())
            ->with('properties')
            ->first();

        abort_unless(
            $invitation && ! User::query()->where('email', $invitation->email)->exists(),
            404,
            'Undangan tidak berlaku. Minta pemilik mengirim undangan baru.',
        );

        return $invitation;
    }
}
