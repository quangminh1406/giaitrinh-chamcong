<?php

namespace Tests\Unit;

use App\Modules\Audit\Services\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class AuditLogImmutabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_log_cannot_be_updated_or_deleted(): void
    {
        $log = AuditLogger::log('test.action', 'TestEntity', 1, null, ['ok' => true]);

        $this->expectException(LogicException::class);
        $log->update(['action' => 'tampered']);
    }

    public function test_audit_log_cannot_be_deleted(): void
    {
        $log = AuditLogger::log('test.action', 'TestEntity', 1);

        $this->expectException(LogicException::class);
        $log->delete();
    }
}
