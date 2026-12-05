<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\QueryServices\SessionQueryService;
use App\Services\SessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SessionController extends Controller
{
    public function __construct(
        protected SessionQueryService $sessionQueryService,
        protected SessionService $sessionService,
    ) {}

    public function index(Request $request): View
    {
        $users = $this->sessionQueryService->getUsersWithActiveSessions();
        $currentSessionId = $request->session()->getId();

        return view('sessions.index', compact('users', 'currentSessionId'));
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->is($user)) {
            return back()->with('error', 'Anda tidak dapat mencabut akses perangkat Anda sendiri dari halaman ini.');
        }

        $this->sessionService->revokeAllFor($user);

        return back()->with('success', "Akses {$user->name} telah dicabut dari semua perangkat.");
    }
}
