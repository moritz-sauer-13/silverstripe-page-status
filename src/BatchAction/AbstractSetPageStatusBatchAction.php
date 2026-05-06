<?php

namespace MoritzSauer\PageStatus\BatchAction;

use MoritzSauer\PageStatus\Service\StatusRegistry;
use SilverStripe\Admin\CMSBatchAction;
use SilverStripe\CMS\Controllers\CMSMain;
use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Model\List\SS_List;

abstract class AbstractSetPageStatusBatchAction extends CMSBatchAction
{
    abstract protected function statusKey(): string;

    public function getActionTitle(): string
    {
        $registry = StatusRegistry::singleton();
        $key = $this->statusKey();
        $i18nKey = 'MoritzSauer\\PageStatus.BATCH_ACTION_' . strtoupper($key);
        return _t($i18nKey, sprintf('Pflegestatus: %s', $registry->labelFor($key)));
    }

    public function run(SS_List $pages): HTTPResponse
    {
        $key = $this->statusKey();
        $status = ['modified' => [], 'error' => [], 'deleted' => []];

        foreach ($pages as $page) {
            $id = $page->ID;
            if (!$page->canEdit()) {
                $status['error'][$id] = $id;
                continue;
            }
            $page->PageStatus = $key;
            $page->write();

            $updatedPage = SiteTree::get()->byID($id);
            if ($updatedPage) {
                $status['modified'][$id] = [
                    'TreeTitle' => CMSMain::singleton()->getRecordTreeMarkup($updatedPage),
                ];
            }
        }

        $label = StatusRegistry::singleton()->labelFor($key);
        return $this->response(
            _t(
                'MoritzSauer\\PageStatus.SUCCESS',
                'Pflegestatus aktualisiert: {label}',
                ['label' => $label]
            ),
            $status
        );
    }

    public function applicablePages($ids): array
    {
        if (!StatusRegistry::singleton()->isEnabled()) {
            return [];
        }

        return $this->applicablePagesHelper($ids, 'canEdit');
    }
}
