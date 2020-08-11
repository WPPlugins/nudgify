<?php
defined('ABSPATH') or die("Restricted access!");
?>
<div class="wrap">
    <h2>Connect Nudgify to your website</h2>
    
    <hr />

    <form name="dofollow" action="options.php" method="post">
        <?php settings_errors(); ?>
        <?php settings_fields('nudgify-options'); ?>
        <?php do_settings_sections('nudgify-options'); ?>

        <?php if (get_option('nudgify-connected')): ?>
            <div class="notice notice-success"> 
                <p><strong>Your site is connected to Nudgify.</strong></p>
            </div>
        <?php endif; ?>

        <table class="form-table">
            <tr>
                <th>
                    <label for="nudgify-site-key">Site Key</label>
                </th>
                <td>
                    <input 
                        id="nudgify-site-key" 
                        class="regular-text code" 
                        name="nudgify-site-key" 
                        type="text" 
                        value="<?php echo esc_html(get_option('nudgify-site-key')); ?>" 
                    />

                    <p class="description">
                        Go to your the <a href="https://app.nudgify.com/integrations/wordpress" target="_blank" rel="noopener">Wordpress Integration page</a> for your current site to find your Site Key.
                    </p>
                </td>
            </tr>
            <tr>
                <th>
                    <label for="nudgify-api-token">API Key</label>
                </th>
                <td>
                    <input 
                        id="nudgify-api-token" 
                        class="regular-text code" 
                        name="nudgify-api-token" 
                        type="text" 
                        value="<?php echo esc_html(get_option('nudgify-api-token')); ?>" 
                    />

                    <p class="description">
                        Go to your <a href="https://app.nudgify.com/settings" target="_blank" rel="noopener">Profile Details</a> to find your API Key.
                    </p>
                </td>
            </tr>

        </table>

        <?php submit_button('Save'); ?>
    </form>
</div>
