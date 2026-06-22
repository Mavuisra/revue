<?php
// Configuration des dates et heures
define('DEFAULT_TIMEZONE', 'Europe/Paris');
define('DATE_FORMAT', 'd/m/Y');
define('TIME_FORMAT', 'H:i');
define('DATETIME_FORMAT', 'd/m/Y H:i');
define('DATE_FORMAT_SQL', 'Y-m-d');
define('DATETIME_FORMAT_SQL', 'Y-m-d H:i:s');

// Définir le fuseau horaire par défaut
date_default_timezone_set(DEFAULT_TIMEZONE);

// Fonction pour formater une date
function formatDate($date, $format = DATE_FORMAT) {
    if (empty($date)) {
        return '';
    }
    
    if (is_string($date)) {
        $date = strtotime($date);
    }
    
    return date($format, $date);
}

// Fonction pour formater une heure
function formatTime($time, $format = TIME_FORMAT) {
    if (empty($time)) {
        return '';
    }
    
    if (is_string($time)) {
        $time = strtotime($time);
    }
    
    return date($format, $time);
}

// Fonction pour formater une date et heure
function formatDateTime($datetime, $format = DATETIME_FORMAT) {
    if (empty($datetime)) {
        return '';
    }
    
    if (is_string($datetime)) {
        $datetime = strtotime($datetime);
    }
    
    return date($format, $datetime);
}

// Fonction pour convertir une date en format SQL
function dateToSql($date) {
    if (empty($date)) {
        return null;
    }
    
    if (is_string($date)) {
        $date = strtotime($date);
    }
    
    return date(DATE_FORMAT_SQL, $date);
}

// Fonction pour convertir une date et heure en format SQL
function datetimeToSql($datetime) {
    if (empty($datetime)) {
        return null;
    }
    
    if (is_string($datetime)) {
        $datetime = strtotime($datetime);
    }
    
    return date(DATETIME_FORMAT_SQL, $datetime);
}

// Fonction pour convertir une date SQL en timestamp
function sqlToTimestamp($sqlDate) {
    if (empty($sqlDate)) {
        return null;
    }
    
    return strtotime($sqlDate);
}

// Fonction pour vérifier si une date est valide
function isValidDate($date) {
    if (empty($date)) {
        return false;
    }
    
    if (is_string($date)) {
        $timestamp = strtotime($date);
        return $timestamp !== false;
    }
    
    return true;
}

// Fonction pour vérifier si une date est dans le passé
function isPastDate($date) {
    if (empty($date)) {
        return false;
    }
    
    if (is_string($date)) {
        $date = strtotime($date);
    }
    
    return $date < time();
}

// Fonction pour vérifier si une date est dans le futur
function isFutureDate($date) {
    if (empty($date)) {
        return false;
    }
    
    if (is_string($date)) {
        $date = strtotime($date);
    }
    
    return $date > time();
}

// Fonction pour calculer la différence entre deux dates
function dateDiff($date1, $date2) {
    if (empty($date1) || empty($date2)) {
        return null;
    }
    
    if (is_string($date1)) {
        $date1 = strtotime($date1);
    }
    
    if (is_string($date2)) {
        $date2 = strtotime($date2);
    }
    
    return $date2 - $date1;
}

// Fonction pour calculer la différence entre deux dates en jours
function dateDiffInDays($date1, $date2) {
    $diff = dateDiff($date1, $date2);
    if ($diff === null) {
        return null;
    }
    
    return floor($diff / (60 * 60 * 24));
}

// Fonction pour calculer la différence entre deux dates en heures
function dateDiffInHours($date1, $date2) {
    $diff = dateDiff($date1, $date2);
    if ($diff === null) {
        return null;
    }
    
    return floor($diff / (60 * 60));
}

// Fonction pour calculer la différence entre deux dates en minutes
function dateDiffInMinutes($date1, $date2) {
    $diff = dateDiff($date1, $date2);
    if ($diff === null) {
        return null;
    }
    
    return floor($diff / 60);
}

// Fonction pour ajouter des jours à une date
function addDays($date, $days) {
    if (empty($date)) {
        return null;
    }
    
    if (is_string($date)) {
        $date = strtotime($date);
    }
    
    return strtotime("+{$days} days", $date);
}

// Fonction pour soustraire des jours d'une date
function subDays($date, $days) {
    if (empty($date)) {
        return null;
    }
    
    if (is_string($date)) {
        $date = strtotime($date);
    }
    
    return strtotime("-{$days} days", $date);
}

// Fonction pour ajouter des heures à une date
function addHours($date, $hours) {
    if (empty($date)) {
        return null;
    }
    
    if (is_string($date)) {
        $date = strtotime($date);
    }
    
    return strtotime("+{$hours} hours", $date);
}

// Fonction pour soustraire des heures d'une date
function subHours($date, $hours) {
    if (empty($date)) {
        return null;
    }
    
    if (is_string($date)) {
        $date = strtotime($date);
    }
    
    return strtotime("-{$hours} hours", $date);
}

// Fonction pour ajouter des minutes à une date
function addMinutes($date, $minutes) {
    if (empty($date)) {
        return null;
    }
    
    if (is_string($date)) {
        $date = strtotime($date);
    }
    
    return strtotime("+{$minutes} minutes", $date);
}

// Fonction pour soustraire des minutes d'une date
function subMinutes($date, $minutes) {
    if (empty($date)) {
        return null;
    }
    
    if (is_string($date)) {
        $date = strtotime($date);
    }
    
    return strtotime("-{$minutes} minutes", $date);
}

// Fonction pour obtenir le premier jour du mois
function getFirstDayOfMonth($date) {
    if (empty($date)) {
        return null;
    }
    
    if (is_string($date)) {
        $date = strtotime($date);
    }
    
    return strtotime(date('Y-m-01', $date));
}

// Fonction pour obtenir le dernier jour du mois
function getLastDayOfMonth($date) {
    if (empty($date)) {
        return null;
    }
    
    if (is_string($date)) {
        $date = strtotime($date);
    }
    
    return strtotime(date('Y-m-t', $date));
}

// Fonction pour obtenir le premier jour de la semaine
function getFirstDayOfWeek($date) {
    if (empty($date)) {
        return null;
    }
    
    if (is_string($date)) {
        $date = strtotime($date);
    }
    
    $day = date('w', $date);
    return strtotime("-{$day} days", $date);
}

// Fonction pour obtenir le dernier jour de la semaine
function getLastDayOfWeek($date) {
    if (empty($date)) {
        return null;
    }
    
    if (is_string($date)) {
        $date = strtotime($date);
    }
    
    $day = date('w', $date);
    return strtotime("+" . (6 - $day) . " days", $date);
}

// Fonction pour obtenir le premier jour de l'année
function getFirstDayOfYear($date) {
    if (empty($date)) {
        return null;
    }
    
    if (is_string($date)) {
        $date = strtotime($date);
    }
    
    return strtotime(date('Y-01-01', $date));
}

// Fonction pour obtenir le dernier jour de l'année
function getLastDayOfYear($date) {
    if (empty($date)) {
        return null;
    }
    
    if (is_string($date)) {
        $date = strtotime($date);
    }
    
    return strtotime(date('Y-12-31', $date));
}

// Fonction pour vérifier si une date est un jour férié
function isHoliday($date) {
    if (empty($date)) {
        return false;
    }
    
    if (is_string($date)) {
        $date = strtotime($date);
    }
    
    $holidays = getHolidays(date('Y', $date));
    return in_array(date('Y-m-d', $date), $holidays);
}

// Fonction pour obtenir les jours fériés d'une année
function getHolidays($year) {
    $holidays = [];
    
    // Jours fériés fixes
    $holidays[] = $year . '-01-01'; // Jour de l'an
    $holidays[] = $year . '-05-01'; // Fête du travail
    $holidays[] = $year . '-05-08'; // Victoire 1945
    $holidays[] = $year . '-07-14'; // Fête nationale
    $holidays[] = $year . '-08-15'; // Assomption
    $holidays[] = $year . '-11-01'; // Toussaint
    $holidays[] = $year . '-11-11'; // Armistice
    $holidays[] = $year . '-12-25'; // Noël
    
    // Pâques et jours fériés mobiles
    $easter = getEasterDate($year);
    $holidays[] = date('Y-m-d', strtotime('-2 days', $easter)); // Vendredi saint
    $holidays[] = date('Y-m-d', strtotime('+1 day', $easter)); // Lundi de Pâques
    $holidays[] = date('Y-m-d', strtotime('+39 days', $easter)); // Ascension
    $holidays[] = date('Y-m-d', strtotime('+50 days', $easter)); // Lundi de Pentecôte
    
    return $holidays;
}

// Fonction pour obtenir la date de Pâques
function getEasterDate($year) {
    $a = $year % 19;
    $b = floor($year / 100);
    $c = $year % 100;
    $d = floor($b / 4);
    $e = $b % 4;
    $f = floor(($b + 8) / 25);
    $g = floor(($b - $f + 1) / 3);
    $h = (19 * $a + $b - $d - $g + 15) % 30;
    $i = floor($c / 4);
    $k = $c % 4;
    $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
    $m = floor(($a + 11 * $h + 22 * $l) / 451);
    $month = floor(($h + $l - 7 * $m + 114) / 31);
    $day = (($h + $l - 7 * $m + 114) % 31) + 1;
    
    return strtotime("{$year}-{$month}-{$day}");
}

// Fonction pour obtenir l'âge à partir d'une date de naissance
function getAge($birthdate) {
    if (empty($birthdate)) {
        return null;
    }
    
    if (is_string($birthdate)) {
        $birthdate = strtotime($birthdate);
    }
    
    $today = time();
    $age = date('Y', $today) - date('Y', $birthdate);
    
    if (date('md', $today) < date('md', $birthdate)) {
        $age--;
    }
    
    return $age;
}

// Fonction pour vérifier si une date est un jour ouvré
function isWorkingDay($date) {
    if (empty($date)) {
        return false;
    }
    
    if (is_string($date)) {
        $date = strtotime($date);
    }
    
    $day = date('w', $date);
    return $day > 0 && $day < 6 && !isHoliday($date);
}

// Fonction pour obtenir le prochain jour ouvré
function getNextWorkingDay($date) {
    if (empty($date)) {
        return null;
    }
    
    if (is_string($date)) {
        $date = strtotime($date);
    }
    
    do {
        $date = strtotime('+1 day', $date);
    } while (!isWorkingDay($date));
    
    return $date;
}

// Fonction pour obtenir le jour ouvré précédent
function getPreviousWorkingDay($date) {
    if (empty($date)) {
        return null;
    }
    
    if (is_string($date)) {
        $date = strtotime($date);
    }
    
    do {
        $date = strtotime('-1 day', $date);
    } while (!isWorkingDay($date));
    
    return $date;
}

// Fonction pour formater une durée
function formatDuration($seconds) {
    if ($seconds < 60) {
        return $seconds . ' secondes';
    }
    
    if ($seconds < 3600) {
        $minutes = floor($seconds / 60);
        return $minutes . ' minute' . ($minutes > 1 ? 's' : '');
    }
    
    if ($seconds < 86400) {
        $hours = floor($seconds / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        $text = $hours . ' heure' . ($hours > 1 ? 's' : '');
        if ($minutes > 0) {
            $text .= ' ' . $minutes . ' minute' . ($minutes > 1 ? 's' : '');
        }
        return $text;
    }
    
    $days = floor($seconds / 86400);
    $hours = floor(($seconds % 86400) / 3600);
    $text = $days . ' jour' . ($days > 1 ? 's' : '');
    if ($hours > 0) {
        $text .= ' ' . $hours . ' heure' . ($hours > 1 ? 's' : '');
    }
    return $text;
}

// Fonction pour obtenir le nombre de jours ouvrés entre deux dates
function getWorkingDaysBetween($date1, $date2) {
    if (empty($date1) || empty($date2)) {
        return null;
    }
    
    if (is_string($date1)) {
        $date1 = strtotime($date1);
    }
    
    if (is_string($date2)) {
        $date2 = strtotime($date2);
    }
    
    $count = 0;
    $current = $date1;
    
    while ($current <= $date2) {
        if (isWorkingDay($current)) {
            $count++;
        }
        $current = strtotime('+1 day', $current);
    }
    
    return $count;
} 