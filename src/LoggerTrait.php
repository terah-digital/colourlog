<?php declare(strict_types=1);

namespace Terah\ColourLog;

use Psr\Log\LoggerInterface;

/**
 * Basic Implementation of LoggerAwareInterface.
 */
trait LoggerTrait
{
    /** @var LoggerInterface */
    protected $logger;


    public function setLogger(LoggerInterface $logger) : LoggerInterface
    {
        $this->logger           = $logger;

        return $this;
    }

    /**
     * Gets a logger.
     *
     * @return LoggerInterface
     */
    public function getLogger() : LoggerInterface
    {
        return $this->logger;
    }
}
