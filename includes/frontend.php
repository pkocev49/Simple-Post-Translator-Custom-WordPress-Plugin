<?php
if (! defined('ABSPATH')) exit;


add_action('wp_head',function(){
    if(!is_single()) return;
    ?>
    <style>
        .spt-lang-switcher { margin-bottom: 1em; }
        .spt-lang-switcher select { padding: 4px 8px; }
    </style>
    <?php
});

function spt_render_language_dropdown(){
    $enabled = (array) get_option('spt_enabled_languages', []);

    if ( empty( $enabled ) ) return '';

    $labels = spt_available_languages();
    $current = isset($_GET['spt_lang']) ? sanitize_text_field($_GET['spt_lang']) : 'en';

    ob_start();
    ?>
    <div class="spt-lang-switcher">
        <label for="spt-lang-select">Language: </label>
        <select id="spt-lang-select" onchange="location.href=this.value"></select>
    </div>
    <script>
        (function(){
            const select = document.getElementById('spt-lang-select');
            const base = window.location.pathname;
            const options = <?php echo wp_json_encode( array_merge( ['en' => 'English'], array_intersect_key( $labels, array_flip( $enabled )) ) );?>;
            Object.keys(options).forEach(function(code){
                const option = document.createElement('option');
                option.value = base + (code === 'en' ? '' : '?spt_lang=' + code);
                option.textContent = options[code];
                if (code === '<?php echo esc_js( $current ); ?>') option.selected = true;
                select.appendChild(option);
            });
        })();
    </script>
    <?php
    return ob_get_clean();
}

add_shortcode( 'spt_language_switcher', 'spt_render_language_dropdown' );

// Swap title/content on the fly when ?spt_lang=xx is presen

add_filter( 'the_title','spt_maybe_translate_title',10,2);


add_filter( 'the_content', 'spt_maybe_translate_content',5 );   // priority 10 - swaps the text

add_filter( 'the_content', function ( $content ) {            // priority 5 - prepends the switcher
    if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) return $content;
    return spt_render_language_dropdown() . $content;
}, 10 );

function spt_maybe_translate_title($title,$post_id = null){
    if( is_admin() || empty( $_GET['spt_lang']) || !in_the_loop() ) return $title;
    $lang = sanitize_text_field($_GET['spt_lang']);
    $data = get_post_meta(get_the_ID(), SPT_META_PREFIX . $lang, true);
    return !empty( $data['title']) ? $data['title'] : $title;
}

function spt_maybe_translate_content($content){
    if( is_admin() || empty($_GET['spt_lang']) || !in_the_loop()) return $content;
    $lang = sanitize_text_field($_GET['spt_lang']);
    $data = get_post_meta( get_the_ID(), SPT_META_PREFIX . $lang, true);
    return !empty($data['content']) ? $data['content'] : $content;
}