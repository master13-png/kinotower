<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $deleted = $request->boolean('deleted');
        $users = User::with('gender')->orderBy('fio')->orderBy('id');

        if ($deleted) {
            $users->onlyTrashed();
        }

        return view('admin.users.index', [
            'users' => $users->paginate(20)->withQueryString(),
            'deleted' => $deleted,
        ]);
    }

    public function destroy(User $user): RedirectResponse
    {
        $user->delete();

        return to_route('admin.users.index')->with('status', 'Пользователь удалён.');
    }

    public function restore(int $user): RedirectResponse
    {
        User::onlyTrashed()->findOrFail($user)->restore();

        return to_route('admin.users.index', ['deleted' => 1])->with('status', 'Пользователь восстановлен.');
    }
}
