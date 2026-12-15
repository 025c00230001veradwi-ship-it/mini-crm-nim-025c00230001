<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', User::class);

        $users = User::query()->orderBy('name')->paginate(10);

        return view('users.index', compact('users'));
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('users.create', ['user' => new User]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $data = $request->validated();

        DB::transaction(fn () => (new User(Arr::except($data, ['role', 'account_status'])))
            ->forceFill(Arr::only($data, ['role', 'account_status']))
            ->save());

        return redirect()->route('users.index')->with('success', 'Akun berhasil dibuat.');
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        return view('users.edit', compact('user'));
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $data = $request->payload();

        DB::transaction(fn () => $user->fill(Arr::except($data, ['role', 'account_status']))
            ->forceFill(Arr::only($data, ['role', 'account_status']))
            ->save());

        return redirect()->route('users.index')->with('success', 'Akun berhasil diperbarui.');
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        if ($user->hasAssignedRecords()) {
            return back()->with('error', 'Akun masih memegang customer atau lead. Ubah status menjadi nonaktif, atau pindahkan datanya ke Sales lain lebih dulu.');
        }

        DB::transaction(fn () => $user->delete());

        return redirect()->route('users.index')->with('success', 'Akun berhasil dihapus.');
    }
}
