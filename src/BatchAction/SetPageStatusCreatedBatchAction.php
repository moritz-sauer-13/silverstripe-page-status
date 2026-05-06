<?php

namespace MoritzSauer\PageStatus\BatchAction;

class SetPageStatusCreatedBatchAction extends AbstractSetPageStatusBatchAction
{
    protected function statusKey(): string
    {
        return 'created';
    }
}
