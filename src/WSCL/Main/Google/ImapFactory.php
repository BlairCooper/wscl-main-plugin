<?php
declare(strict_types=1);
namespace WSCL\Main\Google;

use Psr\Log\LoggerInterface;
use Webklex\PHPIMAP\ClientManager;
use WSCL\Main\CcnBikes\CcnBikesOptionsInterface;

class ImapFactory
{
    private ClientManager $clientManager;

    public function __construct(
        private readonly OAuthFactory $oauthFactory,
        private readonly CcnBikesOptionsInterface $options,
        private readonly LoggerInterface $logger
    ) {
        $this->clientManager = new ClientManager();
    }

    /**
     * Establish a connection to the IMAP server for the user account
     * provided.
     * 
     * @param string $userEmail
     * 
     * @return ImapConnection An established connection with the IMAP server
     * 
     * @throws \RuntimeException Thrown if a connection with the server
     *      cannot be established.
     */
    public function connect(string $userEmail): ImapConnection
    {
        $accessToken = $this->oauthFactory->fetchOauthToken($userEmail);

        $imapClient = $this->clientManager->make(
            [
                'host' => 'imap.gmail.com',
                'port' => 993,
                'encryption' => 'ssl',
                'validate_cert' => true,
                'username' => $userEmail,
                'password' => $accessToken,
                'protocol' => 'imap',
                'fetch' => \Webklex\PHPIMAP\IMAP::ST_UID,
                'authentication' => 'oauth', // Triggers SASL XOAUTH2
            ]
        );

        return new ImapConnection(
            $imapClient,
            $this->options->getCcnMfaSubjectPattern(),
            $this->options->getCcnReportSubjectPattern(),
            $this->logger
        );
    }
}
