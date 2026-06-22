<?php

/**
 * Signature officielle Congo-Afrique / CEPAS pour les e-mails HTML et texte.
 * Source alignée sur templates/emails/newsletter_template.php
 */

if (!function_exists('congoAfriqueEmailSignatureHtml')) {
    /**
     * @param string|null $legalNote Ligne sous « Visiter notre site » (newsletter, compte membre, etc.)
     */
    function congoAfriqueEmailSignatureHtml($legalNote = null)
    {
        $green = '#039600';
        if ($legalNote === null || $legalNote === '') {
            $legalNote = 'Vous recevez cet email car vous êtes abonné à notre newsletter.';
        }
        $safeNote = htmlspecialchars($legalNote, ENT_QUOTES, 'UTF-8');
        $siteUrl = rtrim(getenv('APP_URL') ?: 'https://congoafrique.cd', '/');

        return '
        <div class="ca-email-signature" style="margin-top:28px;padding-top:20px;border-top:1px solid #ddd;font-family:Arial,sans-serif;font-size:13px;line-height:1.55;color:#000;">
            <p style="margin:5px 0;"><strong style="color:' . $green . ';">Congo-Afrique</strong></p>
            <p style="margin:5px 0;">Revue mensuelle du Centre d\'Études Pour l\'Action Sociale (CEPAS)</p>
            <p style="margin:5px 0;">Fondée en 1961 par les Pères Jésuites sous le nom de « Documents pour l\'Action »</p>
            <p style="margin:5px 0;">Domaines : Économie – Politique – Droit – Vie Sociale – Culture</p>
            <hr style="border:none;border-top:1px solid #ddd;margin:15px 0;">
            <p style="margin:5px 0;"><strong>Bureaux :</strong></p>
            <p style="margin:5px 0;">9, Avenue Père Boka, Kinshasa | Gombe, en face du Ministère des Affaires Étrangères</p>
            <p style="margin:5px 0;">Boîte postale : B.P. 5717 Kinshasa – Gombe (République démocratique du Congo)</p>
            <p style="margin:5px 0;">Site Internet : <a href="https://www.cepas.online" style="color:' . $green . ';">www.cepas.online</a> | <a href="https://www.congoafrique.cd" style="color:' . $green . ';">www.congoafrique.cd</a></p>
            <p style="margin:5px 0;">E-mail : <a href="mailto:congoafrique2@gmail.com" style="color:' . $green . ';">congoafrique2@gmail.com</a></p>
            <p style="margin:5px 0;">Facebook : <a href="https://web.facebook.com/profile.php?id=61568312073793&amp;locale=fr_FR" style="color:' . $green . ';">Congo-Afrique Caf</a></p>
            <p style="margin:5px 0;">Téléphones : +243 (0) 82.28.93.992 (Secrétariat) | +243 (0) 82.29.15.688 (Marketing)</p>
            <hr style="border:none;border-top:1px solid #ddd;margin:15px 0;">
            <p style="margin:5px 0;">Dépôt Légal n° DK 3.02501-57046 | ISSN : 1819-1010</p>
            <p style="margin:5px 0;">Indexée dans : Crossref, DOAJ, Google Scholar, CiteFactor, Zenodo, Scilit, Openalex</p>
            <p style="margin:5px 0;">Imprimerie Médiaspaul / Kinshasa</p>
            <p style="margin-top:15px;"><a href="' . htmlspecialchars($siteUrl, ENT_QUOTES, 'UTF-8') . '" style="color:' . $green . ';font-weight:bold;">Visiter notre site</a></p>
            <p style="margin-top:20px;font-size:11px;color:#666;">' . $safeNote . '
            <a href="' . htmlspecialchars($siteUrl, ENT_QUOTES, 'UTF-8') . '" style="color:' . $green . ';"> Se désabonner</a></p>
        </div>';
    }
}

if (!function_exists('congoAfriqueEmailSignaturePlain')) {
    function congoAfriqueEmailSignaturePlain($legalNote = null)
    {
        if ($legalNote === null || $legalNote === '') {
            $legalNote = 'Vous recevez cet email car vous êtes abonné à notre newsletter.';
        }

        return implode("\n", [
            '',
            '—',
            'Congo-Afrique',
            'Revue mensuelle du Centre d\'Études Pour l\'Action Sociale (CEPAS)',
            'Fondée en 1961 par les Pères Jésuites sous le nom de « Documents pour l\'Action »',
            'Domaines : Économie – Politique – Droit – Vie Sociale – Culture',
            '',
            'Bureaux :',
            '9, Avenue Père Boka, Kinshasa | Gombe, en face du Ministère des Affaires Étrangères',
            'Boîte postale : B.P. 5717 Kinshasa – Gombe (République démocratique du Congo)',
            'Site Internet : www.cepas.online | www.congoafrique.cd',
            'E-mail : congoafrique2@gmail.com',
            'Facebook : Congo-Afrique Caf',
            'Téléphones : +243 (0) 82.28.93.992 (Secrétariat) | +243 (0) 82.29.15.688 (Marketing)',
            '',
            'Dépôt Légal n° DK 3.02501-57046 | ISSN : 1819-1010',
            'Indexée dans : Crossref, DOAJ, Google Scholar, CiteFactor, Zenodo, Scilit, Openalex',
            'Imprimerie Médiaspaul / Kinshasa',
            '',
            'Visiter notre site : https://congoafrique.cd',
            '',
            $legalNote . ' Se désabonner : https://congoafrique.cd',
        ]);
    }
}

if (!function_exists('authorAccountEmailLegalNote')) {
    function authorAccountEmailLegalNote()
    {
        return 'Vous recevez cet e-mail dans le cadre de la création ou de l\'activation de votre compte membre Congo-Afrique.';
    }
}
