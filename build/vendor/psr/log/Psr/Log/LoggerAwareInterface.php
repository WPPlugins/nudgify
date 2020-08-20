<?php

namespace WP_Nudgify\Psr\Log;

/**
 * Describes a logger-aware instance.
 */
interface LoggerAwareInterface
{
    /**
     * Sets a logger instance on the object.
     *
     * @param LoggerInterface $logger
     *
     * @return void
     */
    public function setLogger(\WP_Nudgify\Psr\Log\LoggerInterface $logger);
}
