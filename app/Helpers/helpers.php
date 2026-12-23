<?php

if (!function_exists('DateThai')) {
    /**
     * Convert English date to Thai format
     * 
     * @param string $strDate (YYYY-MM-DD or YYYY-MM-DD HH:MM:SS)
     * @return string
     */
    function DateThai($strDate)
    {
        if (!$strDate || $strDate == '0000-00-00' || $strDate == '0000-00-00 00:00:00') {
            return "-";
        }

        $strYear = date("Y", strtotime($strDate)) + 543;
        $strMonth = date("n", strtotime($strDate));
        $strDay = date("j", strtotime($strDate));
        $strHour = date("H", strtotime($strDate));
        $strMinute = date("i", strtotime($strDate));
        $strSeconds = date("s", strtotime($strDate));
        $strMonthCut = array("", "ม.ค.", "ก.พ.", "มี.ค.", "เม.ย.", "พ.ค.", "มิ.ย.", "ก.ค.", "ส.ค.", "ก.ย.", "ต.ค.", "พ.ย.", "ธ.ค.");
        $strMonthThai = $strMonthCut[$strMonth];

        // Return only Date if time is 00:00:00
        if ($strHour == '00' && $strMinute == '00') {
            return "$strDay $strMonthThai $strYear";
        }

        return "$strDay $strMonthThai $strYear $strHour:$strMinute";
    }
}

if (!function_exists('dateThaifromFull')) {
    function dateThaifromFull($strDate)
    {
        if (!$strDate || $strDate == '0000-00-00') return "-";
        $strYear = date("Y", strtotime($strDate)) + 543;
        $strMonth = (int)date("m", strtotime($strDate));
        $strDay = (int)date("d", strtotime($strDate));
        $strMonthFull = array("", "มกราคม", "กุมภาพันธ์", "มีนาคม", "เมษายน", "พฤษภาคม", "มิถุนายน", "กรกฎาคม", "สิงหาคม", "กันยายน", "ตุลาคม", "พฤศจิกายน", "ธันวาคม");
        $strMonthThai = $strMonthFull[$strMonth];
        return "$strDay $strMonthThai พ.ศ. $strYear";
    }
}

if (!function_exists('csv_safe')) {
    /**
     * Neutralize spreadsheet formula injection (=, +, -, @, tab, CR) on non-numeric string cells.
     */
    function csv_safe($value)
    {
        if (!is_string($value) || $value === '' || is_numeric($value)) {
            return $value;
        }
        if (preg_match('/^[=+\-@\t\r]/', $value)) {
            return "'" . $value;
        }
        return $value;
    }
}

if (!function_exists('csv_safe_row')) {
    function csv_safe_row(array $row): array
    {
        return array_map('csv_safe', $row);
    }
}
