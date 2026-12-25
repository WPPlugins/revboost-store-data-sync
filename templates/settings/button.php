<?php
/**
 * Save Button for RevBoost Store Data Sync Settings
 *
 * @package RevBoostStoreDataSync
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="revsheet-footer" style="margin-top: 20px;">
    <button type="submit" class="button button-primary button-large revsheet-btn-save">
        <?php esc_html_e( 'Save Changes', 'revboost-store-data-sync' ); ?>
    </button>
    <span class="revsheet-save-status" style="margin-left: 10px; display: inline-block;"></span>
</div>
