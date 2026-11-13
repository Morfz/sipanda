<?php

namespace App\Services;

use App\Enums\AnomalyType;
use App\Enums\Direction;
use App\Models\Employee;
use App\Models\Phone;
use App\Models\PhoneLog;
use App\Models\Violation;

class ScanResult
{
    public function __construct(
        public bool $success,
        public string $status, // 'SUCCESS', 'FLAGGED', 'DOUBLE_SCAN', 'FAILED'
        public string $message,
        public string $color, // 'green', 'red', 'yellow'
        public ?Direction $direction = null,
        public ?AnomalyType $anomalyType = null,
        public ?Phone $phone = null,
        public ?Employee $employee = null,
        public ?PhoneLog $log = null,
        public ?Violation $violation = null,
    ) {}

    public function isSuccess(): bool
    {
        return $this->success;
    }

    public function isDoubleScan(): bool
    {
        return $this->status === 'DOUBLE_SCAN';
    }

    public function hasAnomaly(): bool
    {
        return !is_null($this->anomalyType);
    }
}
