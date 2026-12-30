<?php

namespace Bushww\EngageMuse\Data;

if (!defined('ABSPATH')) {
    exit();
} // Exit if accessed directly

class Data extends \Bushww\EngageMuse\Common\RegistryAbstract
{
    protected static $_instance = null;
}

include_once 'table/table.php';
Data::instance()->add_registry(Table::instance());
include_once 'log/log.php';
Data::instance()->add_registry(Log::instance());
include_once 'lookups/lookups.php';
Data::instance()->add_registry(Lookups::instance());
