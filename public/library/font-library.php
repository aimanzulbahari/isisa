<?php
declare(strict_types=1);

/**
 * Font library loader.
 *
 * Loads the local font files from public/assets/fonts, so the system does not
 * need Google Fonts (works offline and does not send visitors' data to Google).
 * Put it inside <head>, BEFORE the CSS files:
 *
 *   <?php require_once PUBLIC_PATH . '/library/font-library.php'; ?>
 *   <?= fontLibrary('auth') ?>
 *
 * Which one to use:
 *   fontLibrary('auth')       // Plus Jakarta Sans - for login pages (Jakarta folder)
 *   fontLibrary('error')      // Plus Jakarta Sans - for error pages (Jakarta folder)
 *   fontLibrary('dashboard')  // Inter             - for the dashboard (Inter folder)
 *   fontLibrary('home')       // Poppins           - for the landing page (poppin folder, one file per weight)
 *
 * The font names match the CSS variables of each page:
 *   auth-css / error-css : 'Plus Jakarta Sans'
 *   dashboard-css        : 'Inter'
 *
 * Variable fonts: ONE file covers every weight (Jakarta, Inter).
 * Static fonts (Poppins): one file per weight, listed in the 'static' key of the registry.
 */

if (!function_exists('fontLibraryRegistry')) {
    /**
     * Each font: its CSS name, folder inside assets/fonts and its files.
     * 'normal' and 'italic' are the variable font files.
     */
    function fontLibraryRegistry(): array
    {
        return [
            'jakarta' => [
                'family' => 'Plus Jakarta Sans',
                'folder' => 'assets/fonts/Jakarta',
                'normal' => 'PlusJakartaSans-VariableFont_wght.ttf',
                'italic' => 'PlusJakartaSans-Italic-VariableFont_wght.ttf',
                'weight' => '200 800', // Lightest and heaviest weight in the file
            ],
            'inter' => [
                'family' => 'Inter',
                'folder' => 'assets/fonts/Inter',
                // Inter variable font (axes: opsz + wght). The static/ folder is not used by this loader.
                'normal' => 'Inter-VariableFont_opsz,wght.ttf',
                'italic' => 'Inter-Italic-VariableFont_opsz,wght.ttf',
                'weight' => '100 900', // Lightest and heaviest weight in the file
            ],
            'poppins' => [
                'family' => 'Poppins',
                'folder' => 'assets/fonts/poppin',
                // Static font: one file per weight (upright only, the landing page has no italic text)
                'static' => [
                    400 => 'Poppins-Regular.ttf',
                    500 => 'Poppins-Medium.ttf',
                    600 => 'Poppins-SemiBold.ttf',
                    700 => 'Poppins-Bold.ttf',
                    800 => 'Poppins-ExtraBold.ttf',
                ],
            ],
        ];
    }
}

if (!function_exists('fontLibraryProfiles')) {
    /** Which font each type of page uses. */
    function fontLibraryProfiles(): array
    {
        return [
            'auth'      => ['jakarta'],
            'error'     => ['jakarta'],
            'dashboard' => ['inter'],
            'home'      => ['poppins'],
        ];
    }
}

if (!function_exists('fontLibrary')) {
    /**
     * Build the font tags: a preload hint (so the font starts downloading early)
     * and the @font-face rules.
     *
     * @param string|string[] $fonts A profile (auth / error / dashboard / home) or font name(s) (jakarta / inter / poppins).
     */
    function fontLibrary(string|array $fonts = 'dashboard'): string
    {
        $registry = fontLibraryRegistry();
        $names    = resolveLibraries($registry, fontLibraryProfiles(), $fonts);

        $preload = '';
        $css     = '';

        foreach ($names as $name) {
            $font = $registry[$name];

            // Static font: one @font-face per weight. Only Regular and SemiBold are preloaded (most used)
            foreach ($font['static'] ?? [] as $weight => $file) {
                $path = $font['folder'] . '/' . $file;
                if (!is_file(PUBLIC_PATH . '/' . $path)) {
                    throw new RuntimeException("Font file is missing: public/{$path}");
                }
                $url = e(asset($path, true));

                if (in_array($weight, [400, 600], true)) {
                    $preload .= '<link rel="preload" href="' . $url . '" as="font" type="font/ttf" crossorigin>' . PHP_EOL;
                }
                $css .= "@font-face{font-family:'{$font['family']}';font-style:normal;font-weight:{$weight};"
                      . "font-display:swap;src:url('{$url}') format('truetype');}" . PHP_EOL;
            }

            foreach (isset($font['static']) ? [] : ['normal', 'italic'] as $style) {
                $path = $font['folder'] . '/' . $font[$style];
                if (!is_file(PUBLIC_PATH . '/' . $path)) {
                    throw new RuntimeException("Font file is missing: public/{$path}");
                }
                $url = e(asset($path, true));

                // Only the upright style is preloaded: italic is rare and would waste bandwidth
                if ($style === 'normal') {
                    $preload .= '<link rel="preload" href="' . $url . '" as="font" type="font/ttf" crossorigin>' . PHP_EOL;
                }

                // font-display: swap = show text at once with a fallback font, then switch
                $css .= "@font-face{font-family:'{$font['family']}';font-style:{$style};font-weight:{$font['weight']};"
                      . "font-display:swap;src:url('{$url}') format('truetype');}" . PHP_EOL;
            }
        }

        return $preload . '<style>' . PHP_EOL . $css . '</style>' . PHP_EOL;
    }
}
