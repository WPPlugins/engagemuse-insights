<?php

namespace Bushww\EngageMuse\Blocks;

if (!defined('ABSPATH')) {
    exit();
} // Exit if accessed directly

class Blocks extends \Bushww\EngageMuse\Common\RegistryAbstract
{
    protected static $_instance = null;
}

include_once 'doprofile/doprofile.php';
Blocks::instance()->add_registry(DoProfile::instance());
