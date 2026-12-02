<?php

use App\Enum\OrderStatusEnum;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Support\OrderStageOverdueTracker;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Tests\TestCase;

uses(TestCase::class);

function overdueReportCutoffOrder(string $stageStartedAt): Order
{
    $order = new Order;
    $order->forceFill([
        'id' => 1,
        'status' => OrderStatusEnum::REVIEW->value,
        'created_at' => Carbon::parse($stageStartedAt),
    ]);

    $statusEntry = new OrderStatus;
    $statusEntry->forceFill([
        'id' => 1,
        'order_id' => 1,
        'status' => OrderStatusEnum::REVIEW->value,
        'created_at' => Carbon::parse($stageStartedAt),
    ]);

    $order->setRelation('orderStatus', new Collection([$statusEntry]));

    return $order;
}

test('email cutoff excludes orders that become overdue on the send day', function (
    string $cutoff,
    string $newlyOverdueStageStart,
    string $previouslyOverdueStageStart
) {
    $tracker = app(OrderStageOverdueTracker::class);
    $sendDay = Carbon::parse($cutoff, 'America/New_York');
    $newlyOverdue = overdueReportCutoffOrder($newlyOverdueStageStart);
    $previouslyOverdue = overdueReportCutoffOrder($previouslyOverdueStageStart);

    expect($tracker->resolveStageAge($newlyOverdue, $sendDay)['overdue'])->toBeTrue()
        ->and($tracker->wasOverdueBefore($newlyOverdue, $sendDay))->toBeFalse()
        ->and($tracker->wasOverdueBefore($previouslyOverdue, $sendDay))->toBeTrue();
})->with([
    'Tuesday report' => [
        '2026-09-01 08:00:00',
        '2026-08-26 09:00:00 America/New_York',
        '2026-08-25 09:00:00 America/New_York',
    ],
    'Thursday report' => [
        '2026-09-03 08:00:00',
        '2026-08-28 09:00:00 America/New_York',
        '2026-08-27 09:00:00 America/New_York',
    ],
]);
