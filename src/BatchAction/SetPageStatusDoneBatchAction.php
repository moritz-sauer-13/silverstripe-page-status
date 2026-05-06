<?php

namespace MoritzSauer\PageStatus\BatchAction;

class SetPageStatusDoneBatchAction extends AbstractSetPageStatusBatchAction
{
    protected function statusKey(): string
    {
        return 'done';
    }
}
