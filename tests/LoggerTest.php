<?php

namespace Terah\ColourLog\Test;

use Psr\Log\LogLevel;
use Terah\ColourLog\Logger;

class LoggerTest extends \PHPUnit_Framework_TestCase
{

    public $logger = null;

    public function setUp()
    {
        $this->logger = new Logger('/tmp/loggingtest.log', LogLevel::DEBUG, false, false);
    }

}
