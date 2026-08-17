<?php

/**
 * Plugin Name: Simple Post Translator
 * Description: Auto-translates published posts into admin-selected languages using the Google Translate API. Adds a language dropdown to posts.
 * Version: 1.0
 * Author: Pavel Kocev
 */

if (!defined('ABSPATH')) exit;

define('SPT_META_PREFIX', '_spt_translation_');
define('SPT_PLUGIN_DIR', plugin_dir_path(__FILE__));

require_once SPT_PLUGIN_DIR . 'includes/settings.php';
require_once SPT_PLUGIN_DIR . 'includes/translator.php';
require_once SPT_PLUGIN_DIR . 'includes/frontend.php';
