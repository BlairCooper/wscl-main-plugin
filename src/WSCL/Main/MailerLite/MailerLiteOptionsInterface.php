<?php
declare(strict_types=1);
namespace WSCL\Main\MailerLite;

use RCS\WP\PluginOptionsInterface;

interface MailerLiteOptionsInterface
{
    public function getMailerLiteApiKey(): ?string;
    public function getDeveloperEmailAddress(): string;
}
