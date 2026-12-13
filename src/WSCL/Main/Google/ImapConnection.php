<?php
declare(strict_types=1);
namespace WSCL\Main\Google;

use Psr\Log\LoggerInterface;
use Webklex\PHPIMAP\Client;
use Webklex\PHPIMAP\Folder;

class ImapConnection
{
    private Folder $inbox;

    /**
     * @var array<string, mixed> */
    private array $inboxInfo;

    /**
     * Initialize a connection to the IMAP client.
     * 
     * The client is assumed have been configured with the server and
     * authentication information.
     * 
     * @param Client $imapClient
     * @param LoggerInterface $logger
     *
     * @throws \RuntimeException
     */
    public function __construct(
        private readonly Client $imapClient,
        private readonly string $mfaSubjectPattern,
        private readonly string $rptSubjectPattern,
        private readonly LoggerInterface $logger
    ) {
        try {
            $imapClient->connect();

            $this->logger->debug('Connected successfully to MFA mailbox');

            // Fetch messages from INBOX
            $this->inbox = $imapClient->getFolder('INBOX');

            $this->inboxInfo = $this->inbox->examine();
        } catch (\Exception $e) {
            $msg = 'Error connecting to Google mailbox: ' . $e->getMessage();

            $this->logger->error($msg);

            throw new \RuntimeException($msg);
        }
    }

    public function fetchToken(): string
    {
        $mfaToken = '';
        $deadline = time() + 20;

        $this->logger->debug('Looking for MFA token in the mailbox');

        while (time() < $deadline && '' == $mfaToken) {
            // Re-select INBOX to refresh message state
            $currInfo = $this->inbox->select();

            if ($currInfo['uidnext'] > $this->inboxInfo['uidnext']) {
                // Fetch only messages newer than our baseline UID
                $messages = $this->inbox
                    ->query()
                    ->unseen()
                    ->get()
                    ->sortByDesc(fn($message) => $message->getDate());

                $this->logger->debug('Found {cnt} unread messages in the mailbox', ['cnt' => $messages->count()]);

                /**
                 * Loop through all the unseen message to ensure we remove any
                 * existing report or MFA messages by the time we're done.
                 */
                foreach ($messages as $message) {
                    $subject = $message->getSubject()->toString();

                    // If its a report complete notification, delete it
                    if (preg_match("/{$this->rptSubjectPattern}/", $subject)) {
                        $message->delete();
                    } else {
                        // Check if its an MFA message
                        if (preg_match("/{$this->mfaSubjectPattern}/", $subject)) {
                            if (
                                // Check if message is new since we connected to the mailbox
                                $message->getUid() >= $this->inboxInfo['uidnext'] &&
                                // And we haven't found a token yet
                                '' == $mfaToken
                            ) {
                                $body = strip_tags($message->getTextBody() ?: $message->getHtmlBody());
                                $matches = [];

                                // Extract a  6-digit code
                                if (preg_match('/\b(\d{6})\b/', $body, $matches)) {
                                    $mfaToken = $matches[1];

                                    $this->logger->debug('Found {token} in the mailbox', ['token' => $mfaToken]);
                                }
                            }

                            $message->delete();
                        }
                    }
                }
            } else {
                $this->logger->debug('No new messages yet');
            }

            if ('' == $mfaToken) {
                $this->logger->debug('MFA token not found, pausing before checking again');

                usleep(500_000);   // Wait 500ms before checking again
            }
        }

        $this->logger->debug('Returning {token} as the MFA token', ['token' => $mfaToken]);

        return $mfaToken;
    }
    public function disconnect(): void
    {
        $this->imapClient->disconnect();
    }
}
