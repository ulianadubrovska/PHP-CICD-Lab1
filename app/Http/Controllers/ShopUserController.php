<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Services\UserService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class ShopUserController extends Controller
{
    public function __construct(
        private readonly UserService $userService
    ) {}

    public function index(): View
    {
        $users = $this->userService->getPaginatedList();

        return view('users.index', compact('users'));
    }

    public function create(): View
    {
        return view('users.form', [
            'user' => null,
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->userService->createUser(
            $request->validated()
        );

        return redirect()
            ->route('shop.users.index')
            ->with('success', 'Покупця успішно створено!');
    }

    public function edit(int $id): View
    {
        return view('users.form', [
            'user' => $this->userService->getUser($id),
        ]);
    }

    public function update(
        UpdateUserRequest $request,
        int $id
    ): RedirectResponse {
        $user = $this->userService->getUser($id);

        $this->userService->updateUser(
            $user,
            $request->validated()
        );

        return redirect()
            ->route('shop.users.index')
            ->with('success', 'Дані покупця оновлено!');
    }

    public function destroy(int $id): RedirectResponse
    {
        $user = $this->userService->getUser($id);

        if (! $this->userService->deleteUser($user)) {
            return redirect()
                ->route('shop.users.index')
                ->with(
                    'error',
                    'Покупця з пов’язаними записами видаляти не можна.'
                );
        }

        return redirect()
            ->route('shop.users.index')
            ->with('success', 'Покупця успішно видалено!');
    }
}
