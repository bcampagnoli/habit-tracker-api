<?php

use App\Models\Habit;
use App\Models\HabitLog;
use App\Models\User;
use App\Notifications\WeeklyReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

test('the weekly report has one column per habit and one row per day', function (): void {
    Notification::fake();

    $user = User::factory()->create();
    // Títulos iguais e dois registros no mesmo dia não podem desalinhar a tabela.
    $habits = Habit::factory()->count(2)->for($user)->create(['title' => 'Ler']);
    HabitLog::factory()->for($habits[0])->create(['completed_at' => now()->startOfDay()]);
    HabitLog::factory()->for($habits[0])->create(['completed_at' => now()->startOfDay()->addMinute()]);

    $this->artisan('report:weekly')->assertSuccessful();

    Notification::assertSentTo($user, WeeklyReport::class, function (WeeklyReport $report) use ($user): bool {
        $lines = explode("\n", $report->getMap());

        expect($lines)->toHaveCount(9)
            ->and(array_unique(array_map(fn (string $line): int => substr_count($line, '|'), $lines)))->toHaveCount(1)
            ->and(substr_count($report->getMap(), 'Ok'))->toBe(1)
            ->and((string) $report->toMail($user)->render())->toContain('<table');

        return true;
    });
});
