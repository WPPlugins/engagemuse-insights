<?php
namespace Bushww\EngageMuse\Mods\Aiquery;

if (!defined('ABSPATH')) {
    exit();
}
// Exit if accessed directly

ob_start();
?>
{
    "AJAX_ACTION": "engagemuse_perform_aiquery",
    "CAPABILITY": "edit_posts",
    "PARAMETERS": {
        "post_id": "post_id",
        "post_content": "post_content",
        "post_title": "post_title"
    },
    "QUERY_URL_NAME": "engagemuse_aiquery_url",
    "NONCE_CONTAINER": "engagemuse_aiquery_nonce"
}
<?php
$EngageMuseInsightsJSON = ob_get_contents();
ob_end_clean();
return $EngageMuseInsightsJSON;
