<?php
declare(strict_types=1);
namespace WSCL\Main\CcnBikes\Auth;

use Google\Client as GoogleClient;
use Psr\Log\LoggerInterface;
use RCS\WP\PluginInfoInterface;
use Webklex\PHPIMAP\ClientManager;
use Webklex\PHPIMAP\Message;

class UplifterAuthenticationException extends \Exception
{
}
