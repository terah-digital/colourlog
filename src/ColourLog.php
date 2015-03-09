<?php

namespace Terah\ColourLog;

use Psr\Log\AbstractLogger;
use Psr\Log\LogLevel;

class ColourLog extends AbstractLogger
{
    /**
     * @var resource $resource The file handle
     */
    protected $resource;

    /**
     * @var array $log_levels List of supported levels
     */
    protected $log_levels = [
        LogLevel::EMERGENCY => 1,
        LogLevel::ALERT     => 2,
        LogLevel::CRITICAL  => 3,
        LogLevel::ERROR     => 4,
        LogLevel::WARNING   => 5,
        LogLevel::NOTICE    => 6,
        LogLevel::INFO      => 7,
        LogLevel::DEBUG     => 8,
    ];

    protected $colours = [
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

            'black'         => '40',
            'red'           => '41',
            'green'         => '42',
            'yellow'        => '43',
            'blue'          => '44',
            'magenta'       => '45',
            'cyan'          => '46',
            'light_gray'    => '47',
            ]
    ];

    /**
     * Create a new Skeleton Instance
     */
    public function __construct($resource, $level=LogLevel::INFO)
    {

    }

    public function colourize($string, $foreground_color = null, $background_color = null)
    {
        $colored_string = "";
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
        $this->level = $this->log_levels[$level];
        return $this;
    }

    /**
     * Log messages to a CLImate instance.
     *
     * @param mixed          $level    The level of the log message
     * @param string|object  $message  If an object is passed it must implement __toString()
     * @param array          $context  Placeholders to be substituted in the message
     *
     * @return static
     */
    public function log($level, $message, array $context = [])
    {
        $logLevel = isset($this->log_levels[$level]) ? $level : LogLevel::EMERGENCY;
        if ( $this->log_levels[$logLevel] > $this->level ) {
            return $this;
        }
        # Handle objects implementing __toString
        $message = (string) $message;

        # Handle any placeholders in the $context array
        foreach ($context as $key => $val) {
            $placeholder = "{" . $key . "}";

            # If this context key is used as a placeholder, then replace it, and remove it from the $context array
            if (strpos($message, $placeholder) !== false) {
                $val = (string) $val;
                $message = str_replace($placeholder, $val, $message);
                unset($context[$key]);
            }
        }

        # Send the message to the climate instance
        $this->climate->{$level}($message);

        # Append any context information not used as placeholders
        $this->outputRecursiveContext($level, $context, 1);

        return $this;
    }


    /**
     * Handle recursive arrays in the logging context.
     *
     * @param mixed  $level    The level of the log message
     * @param array  $context  The array of context to output
     * @param int    $indent   The current level of indentation to be used
     *
     * @return void
     */
    protected function outputRecursiveContext($level, array $context, $indent)
    {
        foreach ($context as $key => $val) {
            $this->climate->tab($indent);

            $this->climate->{$level}()->inline("{$key}: ");

            if (is_array($val)) {
                $this->climate->{$level}("[");
                $this->outputRecursiveContext($level, $val, $indent + 1);
                $this->climate->tab($indent)->{$level}("]");
            } else {
                $this->climate->{$level}((string) $val);
            }
        }
    }
}

