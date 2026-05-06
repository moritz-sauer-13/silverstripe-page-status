<?php

namespace MoritzSauer\PageStatus\Extension;

use LeKoala\CmsActions\CustomAction;
use MoritzSauer\PageStatus\Service\StatusRegistry;
use SilverStripe\Core\Extension;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\Tab;
use SilverStripe\Forms\TabSet;

class PageStatusExtension extends Extension
{
    private static array $db = [
        'PageStatus' => 'Varchar(32)',
    ];

    private static array $indexes = [
        'PageStatus' => true,
    ];

    /**
     * SS6 calls allMethodNames() on the extension (if it exists) inside
     * findMethodsFrom() to discover which methods to expose on the owner.
     * We return all real public methods plus one dynamic handler per status key,
     * so adding a key in statuses.yml requires no PHP changes.
     * The actual dispatch for the dynamic names is handled by __call below.
     */
    public function allMethodNames(bool $custom = false): array
    {
        // Real public methods of this extension (SS stores them lowercased)
        $methods = array_map('strtolower', get_class_methods($this));

        $registry = StatusRegistry::singleton();
        if (!$registry->isEnabled()) {
            return $methods;
        }

        foreach (array_keys($registry->all()) as $key) {
            $methods[] = 'dosetpagestatus_' . strtolower($key);
        }

        return $methods;
    }

    public function __call(string $method, array $args): string
    {
        if (preg_match('/^dosetpagestatus_(.+)$/', strtolower($method), $m)) {
            return $this->applyStatus($m[1]);
        }

        throw new \BadMethodCallException("Method $method does not exist on " . static::class);
    }

    public function updateCMSFields(FieldList $fields): void
    {
        $fields->removeByName('PageStatus');
    }

    public function populateDefaults(): void
    {
        $registry = StatusRegistry::singleton();
        if (!$registry->isEnabled()) {
            return;
        }

        $owner = $this->getOwner();
        if (empty($owner->PageStatus)) {
            $owner->PageStatus = $registry->defaultKey();
        }
    }

    public function updateStatusFlags(array &$flags): void
    {
        $registry = StatusRegistry::singleton();
        if (!$registry->isEnabled()) {
            return;
        }

        $owner = $this->getOwner();
        $key = $owner->PageStatus ?: $registry->defaultKey();

        if (!$registry->exists($key)) {
            return;
        }

        $flags['page-status-' . $key] = [
            'text'  => $registry->labelFor($key),
            'title' => $registry->descriptionFor($key),
        ];
    }

    public function updateCMSActions(FieldList $actions): void
    {
        $registry = StatusRegistry::singleton();
        if (!$registry->isEnabled()) {
            return;
        }

        $owner = $this->getOwner();
        $currentKey = $owner->PageStatus ?: $registry->defaultKey();

        $actionLabel = sprintf(
            '%s: %s',
            _t('MoritzSauer\\PageStatus.ACTION_LABEL', 'Pflegestatus'),
            $registry->labelFor($currentKey)
        );

        $tabSet = TabSet::create('PageStatusActions');
        $tabSet->addExtraClass('ss-ui-action-tabset action-menus page-status-actions btn-outline-secondary');

        $tab = Tab::create('PageStatusTab', $actionLabel);

        foreach ($registry->allSorted() as $key => $def) {
            $buttonLabel = $registry->labelFor($key);
            $action = CustomAction::create('doSetPageStatus_' . $key, $buttonLabel);
            $action->addExtraClass('page-status-action page-status-action--' . $key);
            $action->setShouldRefresh(true);

            if ($key === $currentKey) {
                $action->addExtraClass('page-status-action--active');
                $action->setReadonly(true);
            }

            $tab->push($action);
        }

        $tabSet->push($tab);
        $actions->push($tabSet);
    }

    protected function applyStatus(string $key): string
    {
        $owner = $this->getOwner();
        $registry = StatusRegistry::singleton();

        if (!$owner->canEdit()) {
            return _t('MoritzSauer\\PageStatus.ERROR_PERMISSIONS', 'Keine Berechtigung zum Ändern des Pflegestatus');
        }

        if (!$registry->exists($key)) {
            return _t('MoritzSauer\\PageStatus.ERROR_INVALID_STATUS', 'Ungültiger Status');
        }

        $owner->PageStatus = $key;
        $owner->write();

        return _t(
            'MoritzSauer\\PageStatus.SUCCESS',
            'Pflegestatus aktualisiert: {label}',
            ['label' => $registry->labelFor($key)]
        );
    }
}
