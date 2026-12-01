<?php

use App\Models\AuditLog;
use App\Models\SignIn;

it('prunes each kind of record after its own retention period', function () {
    config(['audit.retention_days' => ['changes' => 30, 'sign_ins' => 7]]);
    $this->freezeSecond();

    $keptLog = AuditLog::factory()->create(['created_at' => now()->subDays(30)]);
    AuditLog::factory()->create(['created_at' => now()->subDays(31)]);
    $keptSignIn = SignIn::factory()->create(['created_at' => now()->subDays(7)]);
    SignIn::factory()->create(['created_at' => now()->subDays(8)]);

    $this->artisan('model:prune')->assertSuccessful();

    expect(AuditLog::pluck('id')->all())->toBe([$keptLog->id])
        ->and(SignIn::pluck('id')->all())->toBe([$keptSignIn->id]);
});

it('keeps records forever when the retention period is zero', function () {
    config(['audit.retention_days' => ['changes' => 0, 'sign_ins' => 0]]);

    AuditLog::factory()->create(['created_at' => now()->subYears(10)]);
    SignIn::factory()->create(['created_at' => now()->subYears(10)]);

    $this->artisan('model:prune')->assertSuccessful();

    expect(AuditLog::count())->toBe(1)
        ->and(SignIn::count())->toBe(1);
});
