<?php
/**
 * Municipality and barangay logo URL helpers (filesystem-first).
 */

declare(strict_types=1);

/** @return array<string, string> */
function rbim_municipality_logo_files(): array
{
    return [
        'enrique villanueva' => 'Enrique Villanueva.jpg',
        'larena' => 'Larena.jpg',
        'lazi' => 'lazi.jpg',
        'maria' => 'maria.jpg',
        'san juan' => 'sanjuan.jpg',
        'siquijor' => 'Siquijor.png',
    ];
}

function rbim_asset_slug(string $name): string
{
    $name = trim($name);
    if ($name === '') {
        return '';
    }

    $slug = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name);
    if ($slug === false) {
        $slug = $name;
    }

    $slug = strtolower($slug);
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? $slug;

    return trim($slug, '-');
}

function rbim_municipality_key(string $municipality): string
{
    $key = strtolower(trim($municipality));
    if ($key === '') {
        return '';
    }

    $key = preg_replace('/^(municipality|city)\s+of\s+/i', '', $key) ?? $key;
    $key = preg_replace('/^(municipality|city)\s+/i', '', $key) ?? $key;

    return trim($key);
}

function rbim_municipality_logo_url(string $municipality, string $fallbackUrl): string
{
    $key = rbim_municipality_key($municipality);
    $file = rbim_municipality_logo_files()[$key] ?? null;
    if ($file === null) {
        return $fallbackUrl;
    }

    $root = __DIR__ . '/../assets/img/Munacipality/';
    $relative = 'assets/img/Munacipality/' . $file;
    if (is_file(__DIR__ . '/../' . $relative)) {
        return app_url($relative);
    }

    if ($key === 'siquijor' && is_dir($root)) {
        foreach (['Siquijor.png', 'siquijor.png'] as $altFile) {
            if (is_file($root . $altFile)) {
                return app_url('assets/img/Munacipality/' . $altFile);
            }
        }
    }

    return $fallbackUrl;
}

function rbim_stored_logo_url(string $relativeDir, string $basenamePrefix, int $id): ?string
{
    if ($id <= 0) {
        return null;
    }

    $root = __DIR__ . '/../' . trim(str_replace('\\', '/', $relativeDir), '/') . '/';
    $latestPath = null;
    $latestFilename = null;
    $latestModified = -1;
    foreach (['png', 'jpg', 'webp'] as $extension) {
        $filename = $basenamePrefix . $id . '.' . $extension;
        $path = $root . $filename;
        $modified = is_file($path) ? filemtime($path) : false;
        if ($modified !== false && $modified > $latestModified) {
            $latestPath = $path;
            $latestFilename = $filename;
            $latestModified = $modified;
        }
    }

    if ($latestPath === null || $latestFilename === null) {
        return null;
    }

    $version = hash_file('sha256', $latestPath);
    if ($version === false) {
        $version = $latestModified . '-' . filesize($latestPath);
    }

    return app_url(trim($relativeDir, '/') . '/' . $latestFilename . '?v=' . $version);
}

function rbim_qat_municipality_logo_url(int $municipalityId, string $municipality, string $fallbackUrl): string
{
    if ($municipalityId > 0) {
        $custom = rbim_stored_logo_url('assets/img/qat-municipality-logos', 'municipality-', $municipalityId);
        if ($custom !== null) {
            return $custom;
        }
    }

    return rbim_municipality_logo_url($municipality, $fallbackUrl);
}

function rbim_barangay_uploaded_logo_url(int $barangayId): ?string
{
    return rbim_stored_logo_url('assets/img/barangay-uploads', 'barangay-', $barangayId);
}

/** QAT fallback — neutral seal, not the provincial logo. */
function rbim_qat_municipality_logo_fallback_url(): string
{
    return app_url('assets/img/municipality-seal-neutral.svg');
}

/**
 * Local barangay seal path if present under assets/img/barangay/.
 */
function rbim_barangay_local_logo_url(string $barangay, string $municipality): ?string
{
    static $resolved = [];

    $cacheKey = strtolower(trim($municipality)) . '|' . strtolower(trim($barangay));
    if (array_key_exists($cacheKey, $resolved)) {
        return $resolved[$cacheKey];
    }

    $root = __DIR__ . '/../assets/img/barangay';
    $muniSlug = rbim_asset_slug($municipality);
    $brgySlug = rbim_asset_slug($barangay);
    $barangayTitle = str_replace(' ', '-', ucwords(strtolower(trim($barangay))));

    $extensions = ['png', 'jpg', 'jpeg', 'webp', 'svg'];
    $candidates = [];

    if ($muniSlug !== '' && $brgySlug !== '') {
        foreach ($extensions as $ext) {
            $candidates[] = $muniSlug . '/' . $brgySlug . '.' . $ext;
            $candidates[] = $muniSlug . '/' . $brgySlug . '-logo.' . $ext;
            $candidates[] = $muniSlug . '/' . $brgySlug . '-seal.' . $ext;
        }
    }

    if ($brgySlug !== '') {
        foreach ($extensions as $ext) {
            $candidates[] = $brgySlug . '.' . $ext;
            $candidates[] = 'Barangay-' . $barangayTitle . '.' . $ext;
            $candidates[] = 'Barangay-' . $brgySlug . '.' . $ext;
            $candidates[] = 'barangay-' . $brgySlug . '.' . $ext;
        }
    }

    foreach ($candidates as $relative) {
        $path = $root . '/' . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        if (is_file($path)) {
            $resolved[$cacheKey] = app_url('assets/img/barangay/' . str_replace('\\', '/', $relative));

            return $resolved[$cacheKey];
        }
    }

    $resolved[$cacheKey] = null;

    return null;
}

/** Official barangay.net.ph logo URL guess (browser loads; may 404 for some barangays). */
function rbim_barangay_remote_logo_url(string $barangay, string $municipality): ?string
{
    $brgySlug = rbim_asset_slug($barangay);
    $muniSlug = rbim_asset_slug($municipality);
    if ($brgySlug === '' || $muniSlug === '') {
        return null;
    }

  return 'https://' . $brgySlug . '-' . $muniSlug . '.barangay.net.ph/wp-content/uploads/2025/02/logo.png';
}

function rbim_barangay_logo_url(string $barangay, string $municipality, string $fallbackUrl, int $barangayId = 0): string
{
    if ($barangayId > 0) {
        $uploaded = rbim_barangay_uploaded_logo_url($barangayId);
        if ($uploaded !== null) {
            return $uploaded;
        }
    }

    $local = rbim_barangay_local_logo_url($barangay, $municipality);
    if ($local !== null) {
        return $local;
    }

    $remote = rbim_barangay_remote_logo_url($barangay, $municipality);
    if ($remote !== null) {
        return $remote;
    }

    return rbim_municipality_logo_url($municipality, $fallbackUrl);
}