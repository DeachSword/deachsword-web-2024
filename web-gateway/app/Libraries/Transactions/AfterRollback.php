<?php

namespace App\Libraries\Transactions;

interface AfterRollback
{
    public function afterRollback();
}
