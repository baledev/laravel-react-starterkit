<?php

/**
 * Every string that is written in the code in English needs its Indonesian
 * translation. Keys built from variables, such as column titles, are not
 * found here; add them to lang/id.json by hand.
 *
 * @param  list<string>  $extensions
 * @return list<string>
 */
function translationKeysIn(string $directory, string $pattern, array $extensions): array
{
    $keys = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)) as $file) {
        $path = str_replace(DIRECTORY_SEPARATOR, '/', $file->getPathname());

        if (! in_array($file->getExtension(), $extensions, true) || preg_match('#/(ui|actions|routes|wayfinder)/#', $path)) {
            continue;
        }

        preg_match_all($pattern, (string) file_get_contents($file->getPathname()), $matches);

        foreach ($matches[1] as $key) {
            $keys[] = stripslashes($key);
        }
    }

    return array_values(array_unique($keys));
}

/**
 * @return array<string, string>
 */
function indonesianTranslations(): array
{
    return json_decode((string) file_get_contents(lang_path('id.json')), true, flags: JSON_THROW_ON_ERROR);
}

it('translates every string of the server code', function () {
    $keys = translationKeysIn(app_path(), "/__\(\s*'((?:[^'\\\\]|\\\\.)*)'/", ['php']);

    // The CRUD generator writes these from a template.
    $keys = array_filter($keys, fn (string $key): bool => ! str_contains($key, '{$'));

    expect(array_diff($keys, array_keys(indonesianTranslations())))->toBeEmpty();
});

it('translates every string of the React code', function () {
    $keys = translationKeysIn(resource_path('js'), "/\bt\(\s*'((?:[^'\\\\]|\\\\.)*)'/", ['ts', 'tsx']);

    expect($keys)->not->toBeEmpty()
        ->and(array_diff($keys, array_keys(indonesianTranslations())))->toBeEmpty();
});

it('keeps the placeholders of a translation the same as the original', function () {
    foreach (indonesianTranslations() as $key => $translation) {
        preg_match_all('/\{\{\w+\}\}/', $key, $original);
        preg_match_all('/\{\{\w+\}\}/', $translation, $translated);

        expect($translated[0])->toEqualCanonicalizing($original[0], "Placeholders of \"{$key}\" differ");
    }
});

it('has no translation that is left empty', function () {
    foreach (indonesianTranslations() as $key => $translation) {
        expect(trim($translation))->not->toBe('', "\"{$key}\" has no translation");
    }
});
