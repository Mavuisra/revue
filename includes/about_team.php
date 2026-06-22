<?php

function getDefaultAboutTeamMembers(): array
{
    return [
        [
            'key' => 'nzadi',
            'name' => 'Alain NZADI-A-NZADI, S.J.',
            'role' => 'Redacteur en Chef',
            'photo' => '/assets/images/team/nzadi.jpg',
            'alt' => 'Alain NZADI-A-NZADI',
            'col_class' => 'col-md-6',
            'aos_delay' => 400,
        ],
        [
            'key' => 'kambale',
            'name' => 'Germain KAMBALE MAKWERA, S.J.',
            'role' => 'Redacteur en Chef adjoint',
            'photo' => '/assets/images/team/kambale.jpg',
            'alt' => 'Germain KAMBALE',
            'col_class' => 'col-md-6',
            'aos_delay' => 500,
        ],
        [
            'key' => 'tekila',
            'name' => 'Venant TEKILA KAPAMBA-ZAY',
            'role' => 'Assistant a la Redaction',
            'photo' => '/assets/images/team/tekila.jpg',
            'alt' => 'Venant TEKILA',
            'col_class' => 'col-md-4',
            'aos_delay' => 600,
        ],
        [
            'key' => 'gina',
            'name' => 'Gina INDIANG BILONGO',
            'role' => 'Secretaire et Infographe',
            'photo' => '/assets/images/team/gina.jpg',
            'alt' => 'Gina INDIANG',
            'col_class' => 'col-md-4',
            'aos_delay' => 700,
        ],
        [
            'key' => 'tricianna',
            'name' => 'Tricianna TSHISHIMBI NGALULA',
            'role' => 'Marketing et Diffusion',
            'photo' => '/assets/images/team/tricianna.jpg',
            'alt' => 'Tricianna TSHISHIMBI',
            'col_class' => 'col-md-4',
            'aos_delay' => 800,
        ],
        [
            'key' => 'josue',
            'name' => 'Josue LUYEYE LUMFUANKENDA',
            'role' => 'IT Manager et Infographe',
            'photo' => '/assets/images/team/josue.jpg',
            'alt' => 'Josue LUYEYE',
            'col_class' => 'col-md-4',
            'aos_delay' => 900,
        ],
    ];
}

function getAboutTeamDataPath(): string
{
    return dirname(__DIR__) . '/uploads/team/about_team_members.json';
}

function loadAboutTeamMembers(): array
{
    $defaults = getDefaultAboutTeamMembers();
    $path = getAboutTeamDataPath();
    $legacyPath = dirname(__DIR__) . '/data/about_team_members.json';

    if (!file_exists($path) && file_exists($legacyPath)) {
        $path = $legacyPath;
    }

    if (!file_exists($path)) {
        return $defaults;
    }

    $raw = file_get_contents($path);
    if ($raw === false) {
        return $defaults;
    }

    $data = json_decode($raw, true);
    if (!is_array($data)) {
        return $defaults;
    }

    $byKey = [];
    foreach ($data as $item) {
        if (is_array($item) && !empty($item['key'])) {
            $byKey[(string) $item['key']] = $item;
        }
    }

    $merged = [];
    foreach ($defaults as $default) {
        $key = $default['key'];
        $current = $byKey[$key] ?? [];
        $merged[] = [
            'key' => $key,
            'name' => trim((string)($current['name'] ?? $default['name'])),
            'role' => trim((string)($current['role'] ?? $default['role'])),
            'photo' => trim((string)($current['photo'] ?? $default['photo'])),
            'alt' => trim((string)($current['alt'] ?? $default['alt'])),
            'col_class' => $default['col_class'],
            'aos_delay' => $default['aos_delay'],
        ];
    }

    return $merged;
}

function saveAboutTeamMembers(array $members): bool
{
    $path = getAboutTeamDataPath();
    $dir = dirname($path);
    if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
        return false;
    }

    return file_put_contents(
        $path,
        json_encode($members, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
    ) !== false;
}
