<?php

use MoritzSauer\PageStatus\BatchAction\SetPageStatusCreatedBatchAction;
use MoritzSauer\PageStatus\BatchAction\SetPageStatusProgressBatchAction;
use MoritzSauer\PageStatus\BatchAction\SetPageStatusDoneBatchAction;
use SilverStripe\Admin\CMSBatchActionHandler;

CMSBatchActionHandler::register('set-page-status-created', SetPageStatusCreatedBatchAction::class);
CMSBatchActionHandler::register('set-page-status-progress', SetPageStatusProgressBatchAction::class);
CMSBatchActionHandler::register('set-page-status-done', SetPageStatusDoneBatchAction::class);
