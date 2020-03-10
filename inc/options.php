<?php
defined('ABSPATH') or die("Restricted access!");
?>
<div class="wrap">
    <h2>Connect Nudgify to your website</h2>
    <hr />

    <form name="dofollow" action="options.php" method="post">
        <?php settings_errors(); ?>
        <?php settings_fields('nudgify-site-key'); ?>
        <?php do_settings_sections('nudgify-site-key'); ?>

        <table class="form-table">
            <tr>
                <th>
                    <label for="nudgify-site-key">Site Key</label>
                </th>
                <td>
                    <input id="nudgify-site-key" class="regular-text code" name="nudgify-site-key" type="text" value="<?php echo esc_html(get_option('nudgify-site-key')); ?>" />

                    <p class="description" id="nudgify-site-key-description">
                        Paste your <strong>unique site key</strong>
                        to connect Nudgify to your website.
                    </p>
                </td>
            </tr>
        </table>
        <p class="submit">
            <input class="button button-primary" type="submit" name="Submit" value="Save changes" />
        </p>
    </form>
</div>
