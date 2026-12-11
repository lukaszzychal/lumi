<?php

declare(strict_types=1);

namespace App\Features\Messaging;

use App\Domain\Messaging\PhoneNumber;
use App\Features\Billing\PlanAllowance;
use App\Http\Controllers\Controller;
use App\Http\Present;
use App\Models\SmsMessage;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** "Skrzynka SMS (demo)": what the sandbox gateway would have sent. */
final class SmsOutboxController extends Controller
{
    public function __invoke(Request $request, PlanAllowance $allowance): Response
    {
        Gate::authorize('view-sms-outbox');
        /** @var User $user */
        $user = $request->user();
        $messages = $user->limitToVisibleSalons(SmsMessage::query())
            ->with('salon:id,name')
            ->latest('id')
            ->paginate(30)
            ->through(fn (SmsMessage $m) => [
                'id' => $m->id,
                'to' => PhoneNumber::fromInput($m->to)->masked(),
                'body' => $m->body,
                'parts' => $m->parts,
                'status' => $m->status->value,
                'statusLabel' => $m->status->label(),
                'gateway' => $m->gateway,
                'salon' => $m->salon?->name,
                'at' => Present::dateTime($m->created_at),
            ]);

        return Inertia::render('Sms/Outbox', [
            'messages' => $messages,
            'gateway' => config('lumi.sms.gateway'),
            'usage' => $user->tenant ? $allowance->usage($user->tenant)['sms'] : null,
        ]);
    }
}
