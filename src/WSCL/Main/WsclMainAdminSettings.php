<?php
declare(strict_types=1);
namespace WSCL\Main;

use Psr\Log\LoggerInterface;
use RCS\WP\PluginInfoInterface;
use RCS\WP\Settings\AdminSettings;
use RCS\WP\Settings\AdminSettingsTab;


class WsclMainAdminSettings extends AdminSettings
{
    private const OPTIONS_PAGE_TITLE = 'WSCL Customization Settings';
    private const OPTIONS_MENU_TITLE = 'WSCL Customizations';
    private const OPTIONS_PAGE_SLUG = 'WSCLSiteOptions';

    /**
     * Initialize the class and set its properties.
     *
     * @param PluginInfoInterface $pluginInfo
     * @param LoggerInterface $logger
     * @param AdminSettingsTab[] $tabs
     */
    public function __construct(
        PluginInfoInterface $pluginInfo,
        LoggerInterface $logger,
        array $tabs
    ) {
        parent::__construct(
            $pluginInfo,
            self::OPTIONS_PAGE_TITLE,
            self::OPTIONS_PAGE_SLUG,
            self::OPTIONS_MENU_TITLE,
            $tabs,
            $logger
        );
    }
}
