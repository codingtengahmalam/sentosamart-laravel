<?php

namespace App\Monitoring\Actions;

use App\Enums\AlertKind;
use App\Enums\StoreStatus;
use App\Models\Alert;
use App\Models\AlertRecipient;
use App\Models\Store;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Records an Alert for its occurrence with its recipients, and emails each recipient once the
 * surrounding database transaction has committed (at once outside one). Shared by the
 * Stockout, Sales Drop and Late Store Alerts:
 * - one Alert per occurrence: an occurrence that already has one raises nothing, so an Alert
 *   is never sent twice;
 * - a Store that isn't connected (Not Connected or Deactivated) raises no Alert;
 * - with no recipients the Alert is still recorded, and nobody is emailed;
 * - each recipient gets one email; it is recorded as sent, or with its error when the mailer
 *   fails, which doesn't stop the others.
 */
class RaiseAlert
{
    /**
     * @param  string  $occurrence  What the Alert is about, unique per kind, e.g. "stockout:42".
     * @param  CarbonImmutable  $occurredAt  The Reference Time that raised it.
     * @param  Collection<int, User>  $recipients
     * @param  array<string, mixed>  $details  The figures the email shows.
     * @param  array{product_id?: int, stockout_id?: int, late_period_id?: int}  $references  What the Alert points at, by kind.
     * @return Alert|null The Alert, or null when none was raised.
     */
    public function handle(
        AlertKind $kind,
        string $occurrence,
        Store $store,
        CarbonImmutable $occurredAt,
        Collection $recipients,
        array $details = [],
        array $references = [],
    ): ?Alert {
        if ($store->status !== StoreStatus::Connected) {
            return null;
        }

        $alert = Alert::query()->createOrFirst(['occurrence' => $occurrence], [
            'kind' => $kind,
            'store_id' => $store->id,
            'occurred_at' => $occurredAt,
            'details' => $details,
            ...$references,
        ]);

        if (! $alert->wasRecentlyCreated) {
            return null;
        }

        foreach ($recipients->unique('id') as $recipient) {
            $alert->recipients()->create(['user_id' => $recipient->id]);
        }

        DB::afterCommit(fn () => $this->send($alert));

        return $alert;
    }

    /**
     * Emails the Alert to each recipient that hasn't had it yet, recording each delivery.
     */
    private function send(Alert $alert): void
    {
        $recipients = $alert->recipients()->whereNull('sent_at')->with('user')->orderBy('id')->get();

        foreach ($recipients as $recipient) {
            /** @var AlertRecipient $recipient */
            try {
                Mail::to($recipient->user)->send($alert->mailFor($recipient->user));
                $recipient->update(['sent_at' => CarbonImmutable::now(), 'error' => null]);
            } catch (Throwable $exception) {
                report($exception);
                $recipient->update(['error' => $exception->getMessage()]);
            }
        }
    }
}
