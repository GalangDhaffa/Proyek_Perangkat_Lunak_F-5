<?php

namespace App\Services;

final readonly class PayrollActor
{
    public function __construct(
        public string $id,
        public string $name,
        public string $role,
        public ?string $employeeId = null,
        public ?string $jobTitle = null,
    ) {}
}
