<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use LogicException;

class BpjsRuleHistoryBuilder extends Builder
{
    public function update(array $values)
    {
        throw new LogicException('BPJS rule history records are append-only.');
    }

    public function delete()
    {
        throw new LogicException('BPJS rule history records are append-only.');
    }
}
