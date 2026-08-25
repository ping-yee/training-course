<?php

class CsvExporter
{
    public static function safeCell($value)
    {
        $value = (string) $value;

        if (preg_match('/^[=+\-@\x00\t\r\n]/u', $value)) {
            return "'" . $value;
        }

        return $value;
    }
}
