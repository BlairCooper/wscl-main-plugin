<?php
declare(strict_types=1);
namespace WSCL\Main\CcnBikes\BgTasks;

use Psr\Log\LoggerInterface;
use RCS\WP\BgProcess\BgProcess;
use WSCL\Main\CcnBikes\CcnClient;

class CcnBikesBgProcess extends BgProcess
{
    public function __construct(
        CcnClient $ccnApi,
        LoggerInterface $logger
    ) {
        parent::__construct(
            'wscl',
            'CcnBikesBgProcess',
            $logger,
            [
                CcnClient::class => $ccnApi
            ]
        );
    }
}
