<?php

namespace App\Libraries\Transactions;

interface AfterCommit
{
    public function afterCommit();
}
