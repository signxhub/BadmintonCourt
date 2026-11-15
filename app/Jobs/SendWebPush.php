<?php

namespace App\Jobs;

use App\Models\PushSubscription;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Throwable;

class SendWebPush implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 2;

    /** @param array<int> $userIds */
    public function __construct(public array $userIds, public array $payload) {}

    public function handle(): void
    {
        $public = config('services.vapid.public_key');
        $private = config('services.vapid.private_key');
        if (! $public || ! $private) {
            return; // push not configured (e.g. local/tests)
        }

        $push = new WebPush(['VAPID' => [
            'subject' => config('app.url'),
            'publicKey' => $public,
            'privateKey' => $private,
        ]], ['TTL' => 3600]);

        $subs = PushSubscription::query()->whereIn('user_id', $this->userIds)->get();
        foreach ($subs as $s) {
            try {
                $push->queueNotification(Subscription::create([
                    'endpoint' => $s->endpoint,
                    'publicKey' => $s->public_key,
                    'authToken' => $s->auth_token,
                ]), json_encode($this->payload, JSON_UNESCAPED_UNICODE));
            } catch (Throwable) {
                $s->delete();
            }
        }

        foreach ($push->flush() as $report) {
            if ($report->isSubscriptionExpired()) {
                PushSubscription::query()->where('endpoint', $report->getEndpoint())->delete();
            }
        }
    }
}
