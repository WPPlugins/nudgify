<?php

/*
 * This file is part of the Monolog package.
 *
 * (c) Jordi Boggiano <j.boggiano@seld.be>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
namespace WP_Nudgify\Monolog\Handler;

use WP_Nudgify\Monolog\Logger;
use WP_Nudgify\Monolog\Formatter\NormalizerFormatter;
use WP_Nudgify\Doctrine\CouchDB\CouchDBClient;
/**
 * CouchDB handler for Doctrine CouchDB ODM
 *
 * @author Markus Bachmann <markus.bachmann@bachi.biz>
 */
class DoctrineCouchDBHandler extends \WP_Nudgify\Monolog\Handler\AbstractProcessingHandler
{
    private $client;
    public function __construct(\WP_Nudgify\Doctrine\CouchDB\CouchDBClient $client, $level = \WP_Nudgify\Monolog\Logger::DEBUG, $bubble = \true)
    {
        $this->client = $client;
        parent::__construct($level, $bubble);
    }
    /**
     * {@inheritDoc}
     */
    protected function write(array $record)
    {
        $this->client->postDocument($record['formatted']);
    }
    protected function getDefaultFormatter()
    {
        return new \WP_Nudgify\Monolog\Formatter\NormalizerFormatter();
    }
}
