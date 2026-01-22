<?php

namespace Bushww\EngageMuse\CPT;

if (!defined('ABSPATH')) {
    exit();
} // Exit if accessed directly

class CPT extends \Bushww\EngageMuse\Common\RegistryAbstract
{
    protected static $_instance = null;
}

include 'audience_dimensions/registry/registry.php';
CPT::instance()->add_registry(\Bushww\EngageMuse\CPT\AudienceDimensions\Registry::instance());
include 'audience_dimensions/management/management.php';
CPT::instance()->add_registry(\Bushww\EngageMuse\CPT\AudienceDimensions\Management::instance());
include 'audience_dimensions/output/output.php';
CPT::instance()->add_registry(\Bushww\EngageMuse\CPT\AudienceDimensions\Output::instance());
include 'audience_dimensions/taxonomy_tableadmin/taxonomy_tableadmin.php';
CPT::instance()->add_registry(
    \Bushww\EngageMuse\CPT\AudienceDimensions\TaxonomyTableAdmin::instance(),
);
