<?php
declare(strict_types=1);
namespace WSCL\Main\Staging;

use Psr\Log\LoggerInterface;
use RCS\PDF\PDFService;
use RCS\WP\Settings\AdminSettingsTab;
use RCS\WP\Validation\StringValidator;
use RCS\WP\Validation\UrlValidator;
use WSCL\Main\CcnBikes\CcnClient;
use WSCL\Main\RaceResult\RaceResultClient;
use WSCL\Main\WsclMainOptions;

class StagingOptionsTab extends AdminSettingsTab
{
    private const TAB_NAME = "Staging Settings";

    private const CCN_OPTIONS_SECTION_SETTINGS_ID = 'ccnSettingsSection';
    private const CCN_OPTIONS_SECTION_SETTINGS_TITLE = 'CCN Settings';
    private const RR_OPTIONS_SECTION_SETTINGS_ID = 'rrSettingsSection';
    private const RR_OPTIONS_SECTION_SETTINGS_TITLE = 'RaceResult Settings';
    private const PDF_OPTIONS_SECTION_SETTINGS_ID = 'pdfSettingsSection';
    private const PDF_OPTIONS_SECTION_SETTINGS_TITLE = 'PDF Service Settings';

    /** @var array<string, string> */
    private static $fieldNameMap = [
        WsclMainOptions::CCN_REST_API_URL_KEY => 'CCN Rest Api URL',
        WsclMainOptions::CCN_USERNAME_KEY => 'Username',
        WsclMainOptions::CCN_PASSWORD_KEY => 'Password',
        WsclMainOptions::CCN_MFA_TOKEN_MSG_PATTERN_KEY => 'MFA Message Subject Pattern',
        WsclMainOptions::CCN_REPORT_MSG_PATTERN_KEY => 'Report Message Subject Pattern',
        WsclMainOptions::PDF_SERVICE_URL_KEY => 'PDF Service URL',
        WsclMainOptions::RACE_RESULT_ACCOUNT_KEY => 'RaceResult Account Number',
        WsclMainOptions::RACE_RESULT_USERNAME_KEY => 'RaceResult Username',
        WsclMainOptions::RACE_RESULT_PASSWORD_KEY => 'RaceResult Password'
    ];

    public function __construct(
        WsclMainOptions $options,
        LoggerInterface $logger
    ) {
        parent::__construct(self::TAB_NAME, $options, $logger);
    }

    public function addSettings(string $pageSlug): void
    {
        /**
         * Settings section
         */
        add_settings_section(
            self::CCN_OPTIONS_SECTION_SETTINGS_ID,
            self::CCN_OPTIONS_SECTION_SETTINGS_TITLE,
            function () {
                print '<hr>';
            },
            $pageSlug
        );

        add_settings_field(
            WsclMainOptions::CCN_REST_API_URL_KEY,
            self::$fieldNameMap[WsclMainOptions::CCN_REST_API_URL_KEY],    // field Title
            function () {
                $this->renderUrlField(
                    WsclMainOptions::CCN_REST_API_URL_KEY,
                    'The URL for the Uplifter server URL (e.g. https://upliftercycling.com/en/rest/v2/).',
                    [
                        'size' => 64,
                        'maxlength' => 64,
                        'required' => null
                    ]

                );
            },  // Callback
            $pageSlug,  // Page
                $this::CCN_OPTIONS_SECTION_SETTINGS_ID  // Section
        );

        add_settings_field(
            WsclMainOptions::CCN_USERNAME_KEY,
            self::$fieldNameMap[WsclMainOptions::CCN_USERNAME_KEY],    // field Title
            function () {
                $this->renderEmailField(
                    WsclMainOptions::CCN_USERNAME_KEY,
                    'The username for Uplifter (e.g. wil@washingtonleague.org).',
                    false,
                    [
                        'size' => 40,
                        'maxlength' => 64,
                        'required' => null
                    ]
                );
            },  // Callback
            $pageSlug,  // Page
                $this::CCN_OPTIONS_SECTION_SETTINGS_ID  // Section
        );

        add_settings_field(
            WsclMainOptions::CCN_PASSWORD_KEY,
            self::$fieldNameMap[WsclMainOptions::CCN_PASSWORD_KEY],    // field Title
            function () {
                $this->renderPasswordField(
                    WsclMainOptions::CCN_PASSWORD_KEY,
                    'The password associated with the username.',
                    [
                        'size' => 40,
                        'maxlength' => 64,
                        'required' => null
                    ]
                );
            },  // Callback
            $pageSlug,  // Page
                $this::CCN_OPTIONS_SECTION_SETTINGS_ID  // Section
        );

        add_settings_field(
            WsclMainOptions::CCN_MFA_TOKEN_MSG_PATTERN_KEY,
            self::$fieldNameMap[WsclMainOptions::CCN_MFA_TOKEN_MSG_PATTERN_KEY],    // field Title
            function () {
                $this->renderTextField(
                    WsclMainOptions::CCN_MFA_TOKEN_MSG_PATTERN_KEY,
                    'A Regular Expression used to identify MFA messages in a mailbox.',
                    [
                        'size' => 64,
                        'maxlength' => 64,
                        'required' => null
                    ]
                );
            },  // Callback
            $pageSlug,  // Page
                $this::CCN_OPTIONS_SECTION_SETTINGS_ID  // Section
        );

        add_settings_field(
            WsclMainOptions::CCN_REPORT_MSG_PATTERN_KEY,
            self::$fieldNameMap[WsclMainOptions::CCN_REPORT_MSG_PATTERN_KEY],    // field Title
            function () {
                $this->renderTextField(
                    WsclMainOptions::CCN_REPORT_MSG_PATTERN_KEY,
                    'A Regular Expression used to identify Report completion messages in a mailbox.',
                    [
                        'size' => 64,
                        'maxlength' => 64,
                        'required' => null
                    ]
                );
            },  // Callback
            $pageSlug,  // Page
                $this::CCN_OPTIONS_SECTION_SETTINGS_ID  // Section
        );

        add_settings_section(
            self::RR_OPTIONS_SECTION_SETTINGS_ID,
            self::RR_OPTIONS_SECTION_SETTINGS_TITLE,
            function () {
                print '<hr>';
            },
            $pageSlug
        );

        add_settings_field(
            WsclMainOptions::RACE_RESULT_ACCOUNT_KEY,
            self::$fieldNameMap[WsclMainOptions::RACE_RESULT_ACCOUNT_KEY],    // field Title
            function () {
                $this->renderNumberField(
                    WsclMainOptions::RACE_RESULT_ACCOUNT_KEY,
                    'The RaceResult account number',
                    [
                        'size' => 15,
                        'maxlength' => 6
                    ]
                );
            },  // Callback
            $pageSlug,  // Page
                $this::RR_OPTIONS_SECTION_SETTINGS_ID  // Section
        );

        add_settings_field(
            WsclMainOptions::RACE_RESULT_USERNAME_KEY,
            self::$fieldNameMap[WsclMainOptions::RACE_RESULT_USERNAME_KEY],    // field Title
            function () {
                $this->renderTextField(
                    WsclMainOptions::RACE_RESULT_USERNAME_KEY,
                    'The RaceResult username',
                    [
                        'size' => 40,
                        'maxlength' => 64
                    ]
                );
            },  // Callback
            $pageSlug,  // Page
                $this::RR_OPTIONS_SECTION_SETTINGS_ID  // Section
        );

        add_settings_field(
            WsclMainOptions::RACE_RESULT_PASSWORD_KEY,
            self::$fieldNameMap[WsclMainOptions::RACE_RESULT_PASSWORD_KEY],    // field Title
            function () {
                $this->renderPasswordField(
                    WsclMainOptions::RACE_RESULT_PASSWORD_KEY,
                    'The RaceResult password',
                    [
                        'size' => 40,
                        'maxlength' => 64
                    ]
                );
            },  // Callback
            $pageSlug,  // Page
                $this::RR_OPTIONS_SECTION_SETTINGS_ID  // Section
        );

        add_settings_section(
            self::PDF_OPTIONS_SECTION_SETTINGS_ID,
            self::PDF_OPTIONS_SECTION_SETTINGS_TITLE,
            function () {
                print '<hr>';
            },
            $pageSlug
        );

        add_settings_field(
            WsclMainOptions::PDF_SERVICE_URL_KEY,
            self::$fieldNameMap[WsclMainOptions::PDF_SERVICE_URL_KEY],    // field Title
            function () {
                $this->renderUrlField(
                    WsclMainOptions::PDF_SERVICE_URL_KEY,
                    'The URL for the PDF service URL (e.g. https://pdfsvc.raincitysolutions.com/xml2pdf/).',
                    [
                        'size' => 64,
                        'maxlength' => 64,
                        'required' => null
                    ]
                );
            },  // Callback
            $pageSlug,  // Page
                $this::PDF_OPTIONS_SECTION_SETTINGS_ID  // Section
        );
    }

    /**
     * Sanitize each setting field as needed
     *
     * @param   string  $pageSlug   The page slug for any errors.
     * @param   array<string, mixed> $input Contains all settings fields as array keys
     */
    public function sanitize(string $pageSlug, ?array $input): ?array
    {
        $result = $input;

        if (null !== $input) {
            $this->logger->info('Sanitizing data: ', $input);
            foreach ($input as $key => $value) {
                switch ($key) {
                    case WsclMainOptions::CCN_REST_API_URL_KEY:
                        $this->validateCcnRestApiUrl($key, $value, $pageSlug);
                        break;

                    case WsclMainOptions::CCN_USERNAME_KEY:
                        $this->validateStringValue($key, $value, $pageSlug, self::$fieldNameMap[$key], 'Invalid CCN username');
                        break;

                    case WsclMainOptions::CCN_PASSWORD_KEY:
                        $this->validateStringValue($key, $value, $pageSlug, self::$fieldNameMap[$key], 'Invalid CCN password');
                        break;

                    case WsclMainOptions::CCN_MFA_TOKEN_MSG_PATTERN_KEY:
                    case WsclMainOptions::CCN_REPORT_MSG_PATTERN_KEY:
                        $this->validateRegexValue($key, $value, $pageSlug);
                        break;

                    case WsclMainOptions::PDF_SERVICE_URL_KEY:
                        $this->validatePdfServiceUrl($key, $value, $pageSlug);
                        break;

                    case WsclMainOptions::RACE_RESULT_ACCOUNT_KEY:
                        $this->validateNumericValue($key, $value, $pageSlug, self::$fieldNameMap[$key], null, null, 'Invalid RaceResult account');
                        break;

                    case WsclMainOptions::RACE_RESULT_USERNAME_KEY:
                        $this->validateStringValue($key, $value, $pageSlug, self::$fieldNameMap[$key], 'Invalid RaceResult username');
                        break;

                    case WsclMainOptions::RACE_RESULT_PASSWORD_KEY:
                        $this->validateStringValue($key, $value, $pageSlug, self::$fieldNameMap[$key], 'Invalid RaceResult password');
                        break;

                    default:
                        break;
                }
            }

            $this->checkCcnAuthentication($pageSlug, $input);
            $this->checkRaceResultAuthentication($pageSlug, $input);

            $this->logger->info('Post sanitized data:', $this->options->getValues());

            $result = $this->options->getValues();
        }

        return $result;
    }

    private function validateCcnRestApiUrl(string $key, string $value, string $pageSlug): void
    {
        $validator = new UrlValidator($pageSlug, $key, self::$fieldNameMap[$key]);
        if ($validator->isValid($value)) {
            if (substr($value, strlen($value) - 1) !== '/') {
                $value .= '/';
            }

            $jsonBody = file_get_contents($value);
            if ($jsonBody) {
                $json = json_decode($jsonBody);

                if (isset($json) && isset($json->{'membership_app/identity-memberships'})) {
                    $this->options->setValue($key, trim($value));
                } else {
                    $validator->addError('Does not appear to refer to the CCN REST API');
                }
            } else {
                $validator->addError('Does not appear to refer to the CCN REST API');
            }
        } else {
            $validator->addError("Invalid server");
        }
    }

    private function validatePdfServiceUrl(string $key, string $value, string $pageSlug): void
    {
        $validator = new UrlValidator($pageSlug, $key, self::$fieldNameMap[$key]);
        if ($validator->isValid($value)) {
            if (substr($value, strlen($value) - 1) !== '/') {
                $value .= '/';
            }

            try {
                $pdfSvc = new PDFService($value, $this->logger);
                if ($pdfSvc->isServiceActive()) {
                    $this->options->setValue($key, trim($value));
                } else {
                    $validator->addError('Does not appear to refer to a PDF Service provider');
                }
            } catch (\RCS\PDF\PDFServiceException $pse) {
                $validator->addError('Does not appear to refer to a PDF Service provider');
            }
        } else {
            $validator->addError("Invalid URL");
        }
    }

    private function validateRegexValue(string $key, string $value, string $pageSlug): void
    {
        $validator = new StringValidator($pageSlug, $key, self::$fieldNameMap[$key]);

        if ($validator->isValid($value)) {
            // Remove any leading or trailing slashes
            $value = trim($value, '/');

            // If preg_match doesn't return false, pattern is a valid regex
            if (@preg_match('/' . $value . '/', '') !== false) {
                $this->options->setValue($key, trim($value));
            } else {
                $validator->addError('Invalid RegEx pattern');
            }
        } else {
            $validator->addError('Missing RegEx pattern');
        }
    }

    /**
     *
     * @param string $pageSlug
     * @param string[] $input
     */
    private function checkCcnAuthentication(string $pageSlug, ?array $input): void
    {
        global $wp_settings_errors;

        if (
            empty($wp_settings_errors) &&
            isset($input[WsclMainOptions::CCN_REST_API_URL_KEY]) &&
            isset($input[WsclMainOptions::CCN_USERNAME_KEY]) &&
            isset($input[WsclMainOptions::CCN_PASSWORD_KEY])
        ) {
            if (
                !\apply_filters(
                    CcnClient::VALIDATE_CCN_CREDENTIALS,
                    false,
                    $input[WsclMainOptions::CCN_REST_API_URL_KEY],
                    $input[WsclMainOptions::CCN_USERNAME_KEY],
                    $input[WsclMainOptions::CCN_PASSWORD_KEY]
                )
            ) {
                \add_settings_error(
                    $pageSlug,
                    WsclMainOptions::CCN_REST_API_URL_KEY,
                    'Unable to authenticate against the CCN server, bad username or password?',
                    'error'
                );
            }
        }
    }

    /**
     *
     * @param string $pageSlug
     * @param mixed[] $input
     */
    private function checkRaceResultAuthentication(string $pageSlug, ?array $input): void
    {
        global $wp_settings_errors;

        if (
            empty($wp_settings_errors) &&
            isset($input[WsclMainOptions::RACE_RESULT_ACCOUNT_KEY]) &&
            isset($input[WsclMainOptions::RACE_RESULT_USERNAME_KEY]) &&
            isset($input[WsclMainOptions::RACE_RESULT_PASSWORD_KEY])
        ) {
            if (
                !RaceResultClient::isValidConfiguration(
                    $input[WsclMainOptions::RACE_RESULT_USERNAME_KEY],
                    $input[WsclMainOptions::RACE_RESULT_PASSWORD_KEY],
                    $this->logger
                )
            ) {
                \add_settings_error(
                    $pageSlug,
                    WsclMainOptions::RACE_RESULT_USERNAME_KEY,
                    'Unable to authenticate against the RaceResult server, bad username or password?',
                    'error'
                );

            }
        }
    }
}
