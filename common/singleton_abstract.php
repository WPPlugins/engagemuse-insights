<?php

namespace Bushww\EngageMuse\Common;

if (!defined('ABSPATH')) {
    exit();
} // Exit if accessed directly

abstract class SingletonAbstract
{
    protected static $_instance = null;
    public static function instance()
    {
        if (is_null(static::$_instance)):
            static::$_instance = new static(); //@codeCoverageIgnore
        endif;
        return static::$_instance;
    }
}
