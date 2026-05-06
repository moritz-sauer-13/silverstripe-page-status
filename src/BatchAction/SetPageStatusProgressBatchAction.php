<?php

namespace MoritzSauer\PageStatus\BatchAction;

class SetPageStatusProgressBatchAction extends AbstractSetPageStatusBatchAction
{
    protected function statusKey(): string
    {
        return 'progress';
    }
}
