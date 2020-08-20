<?php

namespace WP_Nudgify\Psr\Log;

/**
 * Basic Implementation of LoggerAwareInterface.
 */
trait LoggerAwareTrait
{
    /**
     * The logger instance.
     *
     * @var LoggerInterface
     */
    protected $logger;
    /**
     * Sets a logger.
     *
     * @param LoggerInterface $logger
     */
    public function setLogger(\WP_Nudgify\Psr\Log\LoggerInterface $logger)
    {
        $this->logger = $logger;
    }
}
