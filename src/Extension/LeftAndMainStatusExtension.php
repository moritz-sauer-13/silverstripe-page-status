<?php

namespace MoritzSauer\PageStatus\Extension;

use MoritzSauer\PageStatus\Service\StatusRegistry;
use SilverStripe\CMS\Controllers\CMSPageEditController;
use SilverStripe\Control\Controller;
use SilverStripe\Core\Extension;
use SilverStripe\View\Requirements;

class LeftAndMainStatusExtension extends Extension
{
    /**
     * lekoala/silverstripe-cms-actions checks for this method on LeftAndMain
     * to redirect back to the page edit view after a custom action.
     */
    public function LinkPageEdit(int $id): string
    {
        return Controller::join_links(
            singleton(CMSPageEditController::class)->Link('show'),
            $id
        );
    }

    public function onAfterInit(): void
    {
        if (!StatusRegistry::singleton()->isEnabled()) {
            return;
        }

        Requirements::customCSS($this->buildAdminCSS(), 'page-status-admin');
    }

    private function buildAdminCSS(): string
    {
        $registry = StatusRegistry::singleton();
        $css = '';

        // Small colored circle dot — text is hidden, title attribute still shows tooltip
        $css .= '.cms-content-tools .cms-tree.jstree span.badge[class*="status-page-status-"] {'
            . 'font-size:0;line-height:0;width:10px;height:10px;border-radius:50%;'
            . 'min-width:0;display:inline-block;border:none;top:50%;transform:translateY(-50%);'
            . '}' . "\n";

        foreach ($registry->allSorted() as $key => $def) {
            $color = $registry->colorFor($key);
            $safeKey = preg_replace('/[^a-z0-9\-_]/', '', $key);

            $css .= sprintf(
                '.badge.status-page-status-%s { background-color: %s; color: %s; }' . "\n",
                $safeKey,
                $color,
                $registry->textColorFor($key)
            );
            $css .= sprintf(
                '.page-status-action--%s { border-left: 4px solid %s; }' . "\n",
                $safeKey,
                $color
            );
        }

        $css .= '.page-status-action--active { opacity: 0.6; font-weight: bold; }' . "\n";
        $css .= '.page-status-action { text-align: left; width: 100%; }' . "\n";
        $css .= '#PageStatusActions_PageStatusTab button:hover { background-color: #f4f6f8; }' . "\n";
        $css .= '#tab-PageStatusActions_PageStatusTab { padding-top: 5px; }' . "\n";

        // Shift preceding badges (e.g. Draft) left when our status dot is also present
        $css .= '.cms-content-tools .cms-tree .badge:has(~ .badge[class*="status-page-status-"]) { margin-right: 8px; }' . "\n";

        return $css;
    }
}
