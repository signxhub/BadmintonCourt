<?php

namespace App\Livewire\Admin\Concerns;

use App\Domain\Wallet\InsufficientBalance;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

trait StaffAction
{
    /** Allow the page if the user is admin or holds any of the permissions. */
    protected function authorizeAny(array $permissions): void
    {
        $u = auth()->user();
        abort_unless($u->isAdmin() || collect($permissions)->contains(fn ($p) => $u->can($p)), 403);
    }

    /** Run a domain action and turn business-rule failures into a toast. */
    protected function attempt(callable $fn, ?string $successKey = null): bool
    {
        try {
            $fn();
            if ($successKey) {
                $this->dispatch('toast', message: __($successKey));
            }

            return true;
        } catch (ValidationException $e) {
            $this->dispatch('toast', message: collect($e->errors())->flatten()->first(), type: 'error');
        } catch (InsufficientBalance|InvalidArgumentException|\DomainException $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');
        }

        return false;
    }
}
