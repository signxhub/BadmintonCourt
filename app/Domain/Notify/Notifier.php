<?php

namespace App\Domain\Notify;

use App\Jobs\SendWebPush;
use App\Models\User;
use App\Notifications\ClubNotification;
use Illuminate\Support\Collection;
use Throwable;

/** In-app notification (always) + Web Push (when the member subscribed). */
class Notifier
{
    /** @param User|iterable<User> $users */
    public function send(User|iterable $users, string $title, string $body, ?string $url = null, string $icon = 'bell'): void
    {
        $users = $users instanceof User ? collect([$users]) : Collection::make($users);
        $users = $users->filter()->unique('id');
        if ($users->isEmpty()) {
            return;
        }

        foreach ($users as $u) {
            $u->notifyNow(new ClubNotification($title, $body, $url, $icon));
        }

        try {
            SendWebPush::dispatch($users->pluck('id')->all(), [
                'title' => $title, 'body' => $body, 'url' => $url, 'tag' => md5($title.$url),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    public function toStaffWith(string $permission, string $title, string $body, ?string $url = null): void
    {
        $staff = User::query()->where('status', 'active')->get()
            ->filter(fn (User $u) => $u->isAdmin() || ($u->isManager() && $u->can($permission)));
        $this->send($staff, $title, $body, $url);
    }
}
