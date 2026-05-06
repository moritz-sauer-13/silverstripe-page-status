<?php

namespace MoritzSauer\PageStatus\Report;

use MoritzSauer\PageStatus\Service\StatusRegistry;
use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Control\Controller;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\Model\List\SS_List;
use SilverStripe\Reports\Report;

class PageStatusReport extends Report
{
    public function canView($member = null): bool
    {
        if (!StatusRegistry::singleton()->isEnabled()) {
            return false;
        }

        return parent::canView($member);
    }

    public function title(): string
    {
        return _t('MoritzSauer\\PageStatus.REPORT_TITLE', 'Pflegestatus der Seiten');
    }

    public function description(): string
    {
        return _t(
            'MoritzSauer\\PageStatus.REPORT_DESCRIPTION',
            'Übersicht aller Seiten mit ihrem aktuellen Pflegestatus'
        );
    }

    public function sourceRecords($params = [], $sort = null, $limit = null): SS_List
    {
        $list = SiteTree::get();
        $registry = StatusRegistry::singleton();

        if (!empty($params['PageStatus'])) {
            $list = $list->filter('PageStatus', $params['PageStatus']);
        }

        if ($sort) {
            return $list->sort($sort);
        }

        // SS6 DataList::sort() rejects raw SQL expressions, so sort in PHP
        $order = array_flip(array_keys($registry->allSorted()));
        $defaultKey = $registry->defaultKey();

        $records = $list->sort('LastEdited', 'DESC')->toArray();
        usort($records, static function ($a, $b) use ($order, $defaultKey) {
            $aOrder = $order[$a->PageStatus ?: $defaultKey] ?? PHP_INT_MAX;
            $bOrder = $order[$b->PageStatus ?: $defaultKey] ?? PHP_INT_MAX;
            return $aOrder - $bOrder;
        });

        return ArrayList::create($records);
    }

    public function columns(): array
    {
        $registry = StatusRegistry::singleton();

        return [
            'Title' => [
                'title' => _t('MoritzSauer\\PageStatus.REPORT_COLUMN_TITLE', 'Titel'),
                'formatting' => function ($value, $item) {
                    return sprintf(
                        '<a href="%s">%s</a>',
                        Controller::join_links(singleton(\SilverStripe\CMS\Controllers\CMSPageEditController::class)->Link('show'), $item->ID),
                        htmlspecialchars($value ?? '', ENT_QUOTES)
                    );
                },
                'casting' => 'HTMLFragment',
            ],
            'PageStatus' => [
                'title' => _t('MoritzSauer\\PageStatus.REPORT_COLUMN_STATUS', 'Pflegestatus'),
                'formatting' => function ($value, $item) use ($registry) {
                    $key = $value ?: $registry->defaultKey();
                    if (!$registry->exists($key)) {
                        return htmlspecialchars($key ?? '', ENT_QUOTES);
                    }
                    return sprintf(
                        '<span class="badge status-page-status-%s" style="background-color:%s;color:%s">%s</span>',
                        htmlspecialchars($key, ENT_QUOTES),
                        htmlspecialchars($registry->colorFor($key), ENT_QUOTES),
                        htmlspecialchars($registry->textColorFor($key), ENT_QUOTES),
                        htmlspecialchars($registry->labelFor($key), ENT_QUOTES)
                    );
                },
                'casting' => 'HTMLFragment',
            ],
            'URLSegment' => [
                'title' => _t('MoritzSauer\\PageStatus.REPORT_COLUMN_URL', 'URL-Segment'),
            ],
            'LastEdited' => [
                'title' => _t('MoritzSauer\\PageStatus.REPORT_COLUMN_LAST_EDITED', 'Zuletzt bearbeitet'),
                'casting' => 'Datetime->Nice',
            ],
        ];
    }

    public function parameterFields(): FieldList
    {
        $registry = StatusRegistry::singleton();
        $options = ['' => _t('MoritzSauer\\PageStatus.REPORT_FILTER_ALL', 'Alle Status')];

        foreach ($registry->allSorted() as $key => $def) {
            $options[$key] = $registry->labelFor($key);
        }

        return FieldList::create(
            DropdownField::create('PageStatus', _t('MoritzSauer\\PageStatus.REPORT_COLUMN_STATUS', 'Pflegestatus'), $options)
        );
    }
}
