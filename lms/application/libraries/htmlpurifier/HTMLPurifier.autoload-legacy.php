<?php

/**
 * @file
 * Compatibility autoloader for legacy HTML Purifier integrations.
 *
 * PHP 8 removed the __autoload() symbol entirely, so declaring it makes this
 * file fail at parse time. All supported LMS runtimes provide SPL.
 */

if (function_exists('spl_autoload_register')) {
    spl_autoload_register(array('HTMLPurifier_Bootstrap', 'autoload'));
} else {
    trigger_error('HTML Purifier requires SPL autoload support.', E_USER_ERROR);
}

// vim: et sw=4 sts=4
