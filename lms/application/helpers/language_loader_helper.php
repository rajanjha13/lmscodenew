<?php
/**
 * Language Loader Helper
 * Safely handles language file loading with error prevention
 */

if (!function_exists('safe_load_language')) {
    /**
     * Safely load language file with fallback
     * @param string $language_file - Language file name (without .php)
     * @param string $language_folder - Language folder name
     * @param boolean $add_suffix - Whether to add _lang suffix
     * @return boolean
     */
    function safe_load_language($language_file = '', $language_folder = 'english', $add_suffix = true) {
        $CI =& get_instance();
        
        if (empty($language_file)) {
            $language_file = 'english_lang';
        }
        
        // Add _lang suffix if not present
        if ($add_suffix && strpos($language_file, '_lang') === false) {
            $language_file = $language_file . '_lang';
        }
        
        try {
            // Check if already loaded
            if ($CI->lang->is_loaded($language_file . '.php')) {
                return true;
            }
            
            // Try to load the language
            $CI->lang->load($language_file, $language_folder);
            return true;
        } catch (Exception $e) {
            log_message('error', 'Language loading error: ' . $e->getMessage());
            // Fallback to english
            if ($language_folder !== 'english') {
                try {
                    $CI->lang->load('english_lang', 'english');
                    return true;
                } catch (Exception $e2) {
                    log_message('error', 'Fallback language loading error: ' . $e2->getMessage());
                    return false;
                }
            }
            return false;
        }
    }
}

if (!function_exists('get_system_language')) {
    /**
     * Get the configured system language
     * @return string - Language folder name
     */
    function get_system_language() {
        $CI =& get_instance();
        
        try {
            if (method_exists($CI, 'general_settings')) {
                $language = $CI->general_settings('language_name');
                if (!empty($language)) {
                    return strtolower($language);
                }
            }
        } catch (Exception $e) {
            log_message('error', 'Error getting system language: ' . $e->getMessage());
        }
        
        // Default to english
        return 'english';
    }
}

if (!function_exists('is_language_loaded')) {
    /**
     * Check if a language file is already loaded
     * @param string $language_file - Language file name
     * @return boolean
     */
    function is_language_loaded($language_file = 'english_lang') {
        $CI =& get_instance();
        
        try {
            return $CI->lang->is_loaded($language_file . '.php');
        } catch (Exception $e) {
            return false;
        }
    }
}
