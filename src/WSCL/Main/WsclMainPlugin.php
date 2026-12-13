<?php
declare(strict_types=1);
namespace WSCL\Main;

use Psr\Container\ContainerInterface;
use RCS\Logging\ErrorLogInterceptor;
use RCS\WP\ShortcodeProxy;
use RCS\WP\WordPressPlugin;
use WSCL\Main\Google\OAuthRefreshCronJob;
use WSCL\Main\MailerLite\Cron\MailerLiteCronJob;
use WSCL\Main\Maps\TeamMapShortcode;
use WSCL\Main\Maps\VenueMapShortcode;
use WSCL\Main\Petitions\PetitionsHelper;
use WSCL\Main\Scholarships\Cron\ScholarshipsCronJob;
use WSCL\Main\Scholarships\ScholarshipsHelper;
use WSCL\Main\Scholarships\Shortcodes\ProgramBalanceShortcode;
use WSCL\Main\Scholarships\Shortcodes\ProgramFeeShortcode;
use WSCL\Main\Scholarships\Shortcodes\ProgramNameShortcode;
use WSCL\Main\Shortcodes\DirectorEmailAliasShortcode;
use WSCL\Main\Shortcodes\DirectorFirstNameShortcode;
use WSCL\Main\Shortcodes\DirectorFullNameShortcode;
use WSCL\Main\Shortcodes\InsertJotFormShortcode;
use WSCL\Main\Shortcodes\PetitionApprovalShortcode;
use WSCL\Main\Shortcodes\PetitionInfoTableShortcode;
use WSCL\Main\Shortcodes\PostExcerptShortcode;
use WSCL\Main\Shortcodes\PostTitleShortcode;
use WSCL\Main\Shortcodes\RaceParticipantsCategoriesShortcode;
use WSCL\Main\Shortcodes\RaceResultRegistrationShortcode;
use WSCL\Main\Shortcodes\ResultsDetailsRaceDateShortcode;
use WSCL\Main\Shortcodes\ResultsDetailsRaceNameShortcode;
use WSCL\Main\Shortcodes\ResultsDetailsRaceNumberShortcode;
use WSCL\Main\Shortcodes\ResultsDetailsRaceResultsShortcode;
use WSCL\Main\Shortcodes\ResultsDetailsRaceTitleShortcode;
use WSCL\Main\Shortcodes\ResultsEntryShortcode;
use WSCL\Main\Shortcodes\ResultsLinkButtonShortcode;
use WSCL\Main\Shortcodes\ResultsPhotoLinkShortcode;
use WSCL\Main\Shortcodes\ResultsRaceShortcode;
use WSCL\Main\Shortcodes\ResultsTableShortcode;

class WsclMainPlugin extends WordPressPlugin
{
    private WsclMainOptionsInterface $options;

    /**
     * 
     * {@inheritDoc}
     */
    protected function onConstruct(): void
    {
        new ErrorLogInterceptor([
            E_USER_NOTICE => [
                '_load_textdomain_just_in_time'
            ]
        ]);

        // Enable conditional menus - do this immediately as using a hook will be too late
        add_theme_support('avia_conditionals_for_mega_menu');
    }

    /**
     * 
     * {@inheritDoc}
     */
    protected function getDefinitions(): array
    {
        return ServiceConfig::getDefinitions();
    }

    /**
     * Setup any actions/filter/etc.
     *
     * This function runs during object construction.
     *
     * {@inheritDoc}
     */
    protected function initialize(ContainerInterface $container): void
    {
        if (defined('ABSPATH')) { // Wrap in case we get invoked via unit testing
            require_once ABSPATH . '/wp-admin/includes/plugin.php';
        }

        $this->initializeContainer($container);

        add_action(
            'init',
            function () {

                wp_register_script('wscl_js_urls', false);
                wp_enqueue_script('wscl_js_urls');
                wp_add_inline_script(
                    'wscl_js_urls',
                    'const wscl_ajax_url="' . admin_url('admin-ajax.php') . '"; const wscl_json_url="' . get_home_url() . '/wp-json/";'
                );
            }
        );

        add_filter(
            'wp_mail_from',
            function (string $fromEmail) {
                return $this->options->getSiteEmailAddress();
            }
        );

        add_filter(
            'wp_mail_from_name',
            function (string $fromName) {
                return $this->options->getSiteEmailName();
            }
        );

        add_filter('wp_is_application_passwords_available', '__return_true');

        add_action(
            'http_api_curl',
            function ($handle, array $parsed_args, string $url) {
                curl_setopt($handle, CURLOPT_VERBOSE, true);
                // curl_setopt($handle, CURLOPT_STDERR, 1);
            },
            10,
            3
        );
    }

    /**
     * 
     * @param ContainerInterface $container
     * 
     * @return void
     */
    private function initializeContainer(ContainerInterface $container): void
    {
        if (!function_exists('get_home_path')) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }

        $this->loadContainerClasses(
            $container,
            [
                ScholarshipsHelper::class,
                MailerLiteCronJob::class,
                ScholarshipsCronJob::class,
                ServiceConfig::STAGING_REST_CONTROLLERS,
                PetitionsHelper::class,
                SgSecurityHelper::class
            ]
        );

        if (is_admin()) {
            $this->loadContainerClasses(
                $container,
                [
                    WsclMainAdminSettings::class
                ]
            );
        }

        $this->options = $container->get(WsclMainOptionsInterface::class);

        /** @var ShortcodeProxy $scProxy */
        $scProxy = $container->get(ShortcodeProxy::class);
        $scProxy->addShortcodes(
            [
                DirectorEmailAliasShortcode::class,
                DirectorFirstNameShortcode::class,
                DirectorFullNameShortcode::class,
                InsertJotFormShortcode::class,
                PetitionApprovalShortcode::class,
                PetitionInfoTableShortcode::class,
                PostExcerptShortcode::class,
                PostTitleShortcode::class,
                RaceParticipantsCategoriesShortcode::class,
                RaceResultRegistrationShortcode::class,
                ResultsDetailsRaceDateShortcode::class,
                ResultsDetailsRaceNameShortcode::class,
                ResultsDetailsRaceNumberShortcode::class,
                ResultsDetailsRaceResultsShortcode::class,
                ResultsDetailsRaceTitleShortcode::class,
                ResultsEntryShortcode::class,
                ResultsLinkButtonShortcode::class,
                ResultsPhotoLinkShortcode::class,
                ResultsRaceShortcode::class,
                ResultsTableShortcode::class,

                TeamMapShortcode::class,
                VenueMapShortcode::class,

                ProgramBalanceShortcode::class,
                ProgramFeeShortcode::class,
                ProgramNameShortcode::class
            ]
        );
    }
}
