<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// Force IPv4 — the Google API key is IP-restricted and IPv6 calls get a 403.
add_action( 'http_api_curl', function ( $handle, $args, $url ) {
    if ( strpos( $url, 'translation.googleapis.com' ) !== false ) {
        curl_setopt( $handle, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4 );
    }
}, 10, 3 );

// Pre-translate on publish

add_action( 'transition_post_status', function ( $new_status, $old_status, $post ) {
    if ( $post->post_type !== 'post' ) return;
    if ( $new_status !== 'publish' || $old_status === 'publish' ) return; // only on first publish
    spt_translate_post_into_all_languages( $post->ID );
}, 10, 3 );

// Re-translate when an already-published post is updated.
add_action( 'post_updated', function ( $post_id, $post_after, $post_before ) {
    if ( $post_after->post_type !== 'post' ) return;
    if ( $post_after->post_status !== 'publish' ) return;
    if ( $post_after->post_content === $post_before->post_content && $post_after->post_title === $post_before->post_title ) return;
    spt_translate_post_into_all_languages( $post_id );
}, 10, 3 );

function spt_translate_post_into_all_languages( $post_id ) {
    $api_key = get_option( 'spt_api_key' );
    $enabled = (array) get_option( 'spt_enabled_languages', [] );
    if ( empty( $api_key ) || empty( $enabled ) ) return;

    $post = get_post( $post_id );
    if ( ! $post ) return;

    foreach ( $enabled as $lang ) {
        if ( $lang === 'en' ) continue;
        $result = spt_call_google_translate( $post->post_title, $post->post_content, $lang, $api_key );
        if ( $result ) {
            update_post_meta( $post_id, SPT_META_PREFIX . $lang, [
                // Title should never contain markup; content is allowed the same tags core post_content allows.
                'title'       => wp_strip_all_tags( $result['title'] ),
                'content'     => wp_kses_post( $result['content'] ),
                'source_hash' => md5( $post->post_title . $post->post_content ),
            ] );
        }
    }
}

// Google Translate API call (v2 REST, API key auth)

function spt_call_google_translate( $title, $content, $target_lang, $api_key ) {
    $endpoint = 'https://translation.googleapis.com/language/translate/v2?key=' . urlencode( $api_key );

    $body = [
        'q'      => [ $title, $content ],
        'target' => $target_lang,
        'source' => 'en',
        'format' => 'html', // preserves HTML tags in post_content
    ];

    $response = wp_remote_post( $endpoint, [
        'headers' => [ 'Content-Type' => 'application/json' ],
        'body'    => wp_json_encode( $body ),
        'timeout' => 30,
    ] );

    if ( is_wp_error( $response ) ) {
        error_log( 'SPT translate error: ' . $response->get_error_message() );
        return false;
    }

    $data         = json_decode( wp_remote_retrieve_body( $response ), true );
    $translations = $data['data']['translations'] ?? null;

    if ( ! $translations || count( $translations ) < 2 ) {
        error_log( 'SPT translate error: unexpected response ' . wp_remote_retrieve_body( $response ) );
        return false;
    }

    return [
        'title'   => $translations[0]['translatedText'],
        'content' => $translations[1]['translatedText'],
    ];
}