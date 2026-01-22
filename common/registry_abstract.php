<?php

namespace Bushww\EngageMuse\Common;

if (!defined('ABSPATH')) {
    exit();
} // Exit if accessed directly

abstract class RegistryAbstract extends SingletonAbstract
{
    public $registries = [];

    public function add_registry($registryOb)
    {
        $this->registries[] = $registryOb;
    }
}
