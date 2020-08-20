<?php

namespace WP_Nudgify;

use WP_Nudgify\Monolog\Logger;
use WP_Nudgify\Monolog\Handler\AbstractProcessingHandler;
class Raven_Breadcrumbs_MonologHandler extends \WP_Nudgify\Monolog\Handler\AbstractProcessingHandler
{
    /**
     * Translates Monolog log levels to Raven log levels.
     */
    protected $logLevels = array(\WP_Nudgify\Monolog\Logger::DEBUG => \WP_Nudgify\Raven_Client::DEBUG, \WP_Nudgify\Monolog\Logger::INFO => \WP_Nudgify\Raven_Client::INFO, \WP_Nudgify\Monolog\Logger::NOTICE => \WP_Nudgify\Raven_Client::INFO, \WP_Nudgify\Monolog\Logger::WARNING => \WP_Nudgify\Raven_Client::WARNING, \WP_Nudgify\Monolog\Logger::ERROR => \WP_Nudgify\Raven_Client::ERROR, \WP_Nudgify\Monolog\Logger::CRITICAL => \WP_Nudgify\Raven_Client::FATAL, \WP_Nudgify\Monolog\Logger::ALERT => \WP_Nudgify\Raven_Client::FATAL, \WP_Nudgify\Monolog\Logger::EMERGENCY => \WP_Nudgify\Raven_Client::FATAL);
    protected $excMatch = '/^exception \'([^\']+)\' with message \'(.+)\' in .+$/s';
    /**
     * @var Raven_Client the client object that sends the message to the server
     */
    protected $ravenClient;
    /**
     * @param Raven_Client $ravenClient
     * @param int          $level       The minimum logging level at which this handler will be triggered
     * @param bool         $bubble      Whether the messages that are handled can bubble up the stack or not
     */
    public function __construct(\WP_Nudgify\Raven_Client $ravenClient, $level = \WP_Nudgify\Monolog\Logger::DEBUG, $bubble = \true)
    {
        parent::__construct($level, $bubble);
        $this->ravenClient = $ravenClient;
    }
    /**
     * @param string $message
     * @return array|null
     */
    protected function parseException($message)
    {
        if (\preg_match($this->excMatch, $message, $matches)) {
            return array($matches[1], $matches[2]);
        }
        return null;
    }
    /**
     * {@inheritdoc}
     */
    protected function write(array $record)
    {
        // sentry uses the 'nobreadcrumb' attribute to skip reporting
        if (!empty($record['context']['nobreadcrumb'])) {
            return;
        }
        if (isset($record['context']['exception']) && ($record['context']['exception'] instanceof \Exception || \PHP_VERSION_ID >= 70000 && $record['context']['exception'] instanceof \Throwable)) {
            /**
             * @var \Exception|\Throwable $exc
             */
            $exc = $record['context']['exception'];
            $crumb = array('type' => 'error', 'level' => $this->logLevels[$record['level']], 'category' => $record['channel'], 'data' => array('type' => \get_class($exc), 'value' => $exc->getMessage()));
        } else {
            // TODO(dcramer): parse exceptions out of messages and format as above
            if ($error = $this->parseException($record['message'])) {
                $crumb = array('type' => 'error', 'level' => $this->logLevels[$record['level']], 'category' => $record['channel'], 'data' => array('type' => $error[0], 'value' => $error[1]));
            } else {
                $crumb = array('level' => $this->logLevels[$record['level']], 'category' => $record['channel'], 'message' => $record['message'], 'data' => $record['context']);
            }
        }
        $this->ravenClient->breadcrumbs->record($crumb);
    }
}
\class_alias('WP_Nudgify\\Raven_Breadcrumbs_MonologHandler', 'Raven_Breadcrumbs_MonologHandler', \false);
