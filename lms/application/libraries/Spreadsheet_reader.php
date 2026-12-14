<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Spreadsheet compatibility boundary for the PHP 8 upgrade.
 *
 * PHP 7.4 continues to use the bundled PHPExcel code while the existing test
 * runtime is in place. Once the application moves to PHP 8.2, the same callers
 * automatically use PhpSpreadsheet from its isolated Composer directory.
 * Controllers must only deal with row arrays, never a vendor-specific object.
 */
class Spreadsheet_reader
{
    public function read_rows($path)
    {
        if (!is_string($path) || $path === '' || !is_file($path)) {
            throw new RuntimeException('Spreadsheet file is unavailable.');
        }

        if (PHP_VERSION_ID >= 80200) {
            $autoload = APPPATH.'third_party/phpspreadsheet/vendor/autoload.php';
            if (!is_file($autoload)) {
                throw new RuntimeException('PHP 8 spreadsheet dependency is not installed.');
            }
            require_once $autoload;
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
            return $spreadsheet->getActiveSheet()->toArray(null, true, true, true);
        }

        require_once APPPATH.'third_party/phpexcel/PHPExcel.php';
        $file_type = PHPExcel_IOFactory::identify($path);
        $reader = PHPExcel_IOFactory::createReader($file_type);
        $spreadsheet = $reader->load($path);
        return $spreadsheet->getActiveSheet()->toArray(null, true, true, true);
    }
}
