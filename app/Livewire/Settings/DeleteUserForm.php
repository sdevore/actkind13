<?php

namespace App\Livewire\Settings;

use App\Actions\DeleteAccount;
use App\Concerns\PasswordValidationRules;
use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class DeleteUserForm extends Component
{
    use PasswordValidationRules;

    public string $password = '';

    /**
     * What happens to their acts and comments: "delete" or "keep".
     */
    public string $posts = 'delete';

    /**
     * Delete the currently authenticated user.
     */
    public function deleteUser(Logout $logout, DeleteAccount $deleteAccount): void
    {
        abort_if(Auth::user()->hasModerationRecord(), 403);

        $this->validate([
            'password' => $this->currentPasswordRules(),
            'posts' => ['required', 'in:delete,keep'],
        ]);

        $user = Auth::user();
        $logout();
        $deleteAccount($user, keepPosts: $this->posts === 'keep');

        $this->redirect('/', navigate: true);
    }
}
