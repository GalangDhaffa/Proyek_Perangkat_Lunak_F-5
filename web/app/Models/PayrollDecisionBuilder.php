<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use LogicException;

class PayrollDecisionBuilder extends Builder
{
    public function update(array $values)
    {
        throw new LogicException('Payroll decisions are append-only.');
    }

    public function delete()
    {
        throw new LogicException('Payroll decisions are append-only.');
    }
}
