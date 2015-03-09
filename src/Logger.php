<?php

namespace Terah\ColourLog;

use Psr\Log\AbstractLogger;
use Psr\Log\LogLevel;

class Logger extends AbstractLogger
{
    /**  @var resource $resource The file handle */
    protected $resource         = null;

    /** @var string $level */
    protected $level            = LogLevel::INFO;

    /** @var bool $close_locally */
    protected $close_locally    = false;

    protected $separator        = ' | ';

    /**
     * @var array $log_levels List of supported levels
     */
    protected $log_levels       = [
        LogLevel::EMERGENCY => [1, 'white', 'red', 'default', 'EMERG'],
        LogLevel::ALERT     => [2, 'white', 'yellow', 'default', 'ALERT'],
        LogLevel::CRITICAL  => [3,'red', 'default', 'bold' , 'CRIT'],
        LogLevel::ERROR     => [4,'red', 'default', 'default', 'ERROR'],
        LogLevel::WARNING   => [5, 'yellow', 'default', 'default', 'WARN'],
        LogLevel::NOTICE    => [6, 'light_cyan', 'default', 'default', 'NOTICE'],
        LogLevel::INFO      => [7, 'green', 'default', 'default', 'INFO'],
        LogLevel::DEBUG     => [8, 'dark_gray', 'default', 'default', 'DEBUG'],
    ];

    /**
     * @var array
     */
    protected $colours          = [
        'fore' => [
            'black'         => '0;30',
            'dark_gray'     => '1;30',
            'blue'          => '0;34',
            'light_blue'    => '1;34',
            'green'         => '0;32',
            'light_green'   => '1;32',
            'cyan'          => '0;36',
            'light_cyan'    => '1;36',
            'red'           => '0;31',
            'light_red'     => '1;31',
            'purple'        => '0;35',
            'light_purple'  => '1;35',
            'brown'         => '0;33',
            'yellow'        => '1;33',
            'light_gray'    => '0;37',
            'white'         => '1;37',
        ],
        'back'  => [
            'default'       => '49',
            'black'         => '40',
            'red'           => '41',
            'green'         => '42',
            'yellow'        => '43',
            'blue'          => '44',
            'magenta'       => '45',
            'cyan'          => '46',
            'light_gray'    => '47',
        ],
        'bold' => [],
    ];

    /**
     * @param mixed  $resource
     * @param string $level
     * @param bool   $use_locking
     * @param bool   $gzip_file
     */
    public function __construct($resource, $level=LogLevel::INFO, $use_locking=false, $gzip_file=false)
    {
        $this->resource    = $resource;
        $this->setLogLevel($level);
        $this->use_locking = $use_locking;
        $this->gzip_file   = $gzip_file;
    }

    /**
     * @param      $string
     * @param null $foreground_color
     * @param null $background_color
     * @param bool $bold
     * @return string
     */
    public function colourize($string, $foreground_color = null, $background_color = null, $bold=false)
    {
        $colored_string = '';
        // Check if given foreground color found
        if ( isset($this->colours['fore'][$foreground_color]) )
        {
            $colored_string .= "\033[" . $this->colours['fore'][$foreground_color] . "m";
        }
        // Check if given background color found
        if ( isset($this->colours['back'][$background_color]) )
        {
            $colored_string .= "\033[" . $this->colours['back'][$background_color] . "m";
        }
        // Add string and end coloring
        $colored_string .=  $string . "\033[0m";
        return $colored_string;
    }

    /**
     * @param string $level Ignore logging attempts at a level less the $level
     * @return static
     */
    public function setLogLevel($level)
    {
        if ( ! isset($this->log_levels[$level]) )
        {
            throw new \InvalidArgumentException("Log level is invalid");
        }
        $this->level = $this->log_levels[$level][0];
        return $this;
    }

    public function lock()
    {
        $this->use_locking = true;
        return $this;
    }

    public function gzipped()
    {
        $this->gzip_file = true;
        return $this;
    }

    /**
     * Log messages to resource
     *
     * @param mixed          $level    The level of the log message
     * @param string|object  $message  If an object is passed it must implement __toString()
     * @param array          $context  Placeholders to be substituted in the message
     *
     * @return static
     */
    public function log($level, $message, array $context = [])
    {
        $logLevel   = isset($this->log_levels[$level]) ? $level : LogLevel::INFO;
        list($logLevel, $fore, $back, $style) = $this->log_levels[$level];
        if ( $logLevel > $this->level )
        {
            return $this;
        }
        $message = $this->formatMessage($level, $message, $context);
        $this->write($this->colourize($message, $fore, $back, $style) . PHP_EOL);
        return $this;
    }

    protected function formatMessage($level, $message, array $context = [])
    {
        # Handle objects implementing __toString
        $message = (string) $message;
        $message .= empty($context) ? '' : PHP_EOL . print_r($context, true);
        $data = [
            'date'      => date('Y-m-d H:i:s'),
            'level'     => strtoupper(str_pad($this->log_levels[$level][4], 6, ' ', STR_PAD_RIGHT)),
            'message'   => $message,
        ];
        return implode($this->separator, $data);
    }

    /**
     * Write the content to the stream
     *
     * @param  string $content
     */
    public function write($content)
    {
        $resource = $this->getResource();
        if ($this->use_locking)
        {
            flock($resource, LOCK_EX);
        }
        gzwrite($resource, $content);
        if ($this->use_locking)
        {
            flock($resource, LOCK_UN);
        }
    }

    protected function getResource()
    {
        if (is_resource($this->resource))
        {
            return $this->resource;
        }
        $this->close_locally = true;
        if (!is_writable($this->resource))
        {
            throw new \Exception("The resource [{$this->resource}] is not writable");
        }
        if (!($this->resource = $this->openResource()))
        {
            throw new \Exception("The resource could not be opened");
        }
        return $this->resource;
    }

    protected function openResource()
    {
        if ($this->gzip_file)
        {
            return gzopen($this->resource, 'a');
        }
        return fopen($this->resource, 'a');
    }

    public function _destruct()
    {
        if ($this->close_locally)
        {
            gzclose($this->getResource());
        }
    }
}

