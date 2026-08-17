<?php

if ( ! defined( 'ABSPATH' ) ) exit;

function spt_available_languages(){
    return [
        'sr' => 'Serbian',
        'mk' => 'Macedonian',
    ];
}

add_action('admin_menu',function(){
    add_options_page('Simple Post Translator','Post Translator','manage_options','simple-post-translator','spt_settings_page');
});

add_action('admin_init',function(){
    register_setting('spt_settings_group','spt_api_key');
    register_setting('spt_settings_group','spt_enabled_languages');
});

function spt_settings_page(){
    $enabled = get_option('spt_enabled_languages',[]);
    ?>
    <div class="wrap">
        <h1>Simple Post Translator</h1>
        <form method="post" action="options.php">
            <?php settings_fields( 'spt_settings_group' ); ?>
            <table class="form-table">
                <tr>
                    <th><label for="spt_api_key">Google Translate API Key</label></th>
                    <td><input type="password" id="spt_api_key" name="spt_api_key" value="<?php echo esc_attr( get_option( 'spt_api_key' ) ); ?>" class="regular-text" autocomplete="off"></td>
                </tr>
                <tr>
                    <th>Languages to offer</th>
                    <td>
                        <?php foreach ( spt_available_languages() as $code => $label ) : ?>
                            <label style="display:block;margin-bottom:4px;">
                                <input type="checkbox" name="spt_enabled_languages[]" value="<?php echo esc_attr( $code ); ?>"
                                    <?php checked( in_array( $code, (array) $enabled, true ) ); ?>>
                                <?php echo esc_html( $label ); ?> (<?php echo esc_html( $code ); ?>)
                            </label>
                        <?php endforeach; ?>
                    </td>
                </tr>
            </table>
            <?php submit_button(); ?>
        </form>
    </div>
    <?php

}