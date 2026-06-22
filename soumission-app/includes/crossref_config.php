<?php
// Identifiants centralisés pour le mode PRODUCTION
define('CROSSREF_LOGIN', 'luyeyejosue@gmail.com/cspe'); // ✅ Login avec /cspe requis
define('CROSSREF_PASSWORD', '5657Ipondo');

// Mode test ? true = sandbox.crossref.org | false = production
define('CROSSREF_TEST_MODE', false); // ✅ PRODUCTION activée

// Fonction utilitaire facultative
function isCrossrefAutoDepositEnabled() {
    return true;
}
