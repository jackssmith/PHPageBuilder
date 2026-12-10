<?php

declare(strict_types=1);

namespace PHPageBuilder;

use InvalidArgumentException;
use RuntimeException;

/**
 * Translation manager for PHPageBuilder.
 *
 * Supports multiple locales, fallback translations,
 * nested keys, placeholders, pluralization and file loading.
 */
class Translator
{
    /**
     * Registered translations.
     *
     * @var array<string, array<string, mixed>>
     */
    private array $translations = [];

    /**
     * Current locale.
     */
    private string $locale;

    /**
     * Default locale.
     */
    private string $defaultLocale;

    /**
     * Fallback locale.
     */
    private ?string $fallbackLocale;

    /**
     * Missing translation behavior.
     */
    private bool $returnKeyOnMissing = true;

    /**
     * Constructor.
     */
    public function __construct(
        string $locale = 'en',
        string $defaultLocale = 'en',
        ?string $fallbackLocale = null
    ) {
        $this->locale = $this->normalizeLocale($locale);
        $this->defaultLocale = $this->normalizeLocale($defaultLocale);

        $this->fallbackLocale = $fallbackLocale !== null
            ? $this->normalizeLocale($fallbackLocale)
            : $this->defaultLocale;
    }

    /**
     * Customize or override translations.
     *
     * @param array<string, mixed> $translations
     * @return array<string, mixed>
     */
    public function customize(array $translations): array
    {
        $locale = $this->locale;

        $this->translations[$locale] = array_replace_recursive(
            $this->translations[$locale] ?? [],
            $translations
        );

        return $this->translations[$locale];
    }

    /**
     * Register translations for a locale.
     *
     * @param array<string, mixed> $translations
     */
    public function add(
        string $locale,
        array $translations,
        bool $override = true
    ): void {
        $locale = $this->normalizeLocale($locale);

        $this->translations[$locale] = $override
            ? array_replace_recursive(
                $this->translations[$locale] ?? [],
                $translations
            )
            : array_replace_recursive(
                $translations,
                $this->translations[$locale] ?? []
            );
    }

    /**
     * Register a single translation.
     */
    public function set(
        string $key,
        string $value,
        ?string $locale = null
    ): void {
        $locale ??= $this->locale;
        $locale = $this->normalizeLocale($locale);

        $this->setNestedValue(
            $this->translations[$locale],
            $key,
            $value
        );
    }

    /**
     * Translate a key.
     *
     * @param array<string, scalar> $replace
     */
    public function get(
        string $key,
        array $replace = [],
        ?string $locale = null
    ): string {
        $locale = $locale !== null
            ? $this->normalizeLocale($locale)
            : $this->locale;

        $translation = $this->findTranslation($key, $locale);

        if ($translation === null) {
            return $this->returnKeyOnMissing
                ? $key
                : '';
        }

        if (!is_string($translation)) {
            throw new RuntimeException(
                sprintf('Translation "%s" must be a string.', $key)
            );
        }

        return $this->replacePlaceholders(
            $translation,
            $replace
        );
    }

    /**
     * Alias for get().
     *
     * @param array<string, scalar> $replace
     */
    public function translate(
        string $key,
        array $replace = [],
        ?string $locale = null
    ): string {
        return $this->get($key, $replace, $locale);
    }

    /**
     * Translate a key using pluralization.
     *
     * Supports:
     * zero, one, other
     *
     * Example:
     * 'items' => [
     *     'one' => ':count item',
     *     'other' => ':count items',
     * ]
     *
     * @param array<string, scalar> $replace
     */
    public function plural(
        string $key,
        int|float $count,
        array $replace = [],
        ?string $locale = null
    ): string {
        $locale = $locale !== null
            ? $this->normalizeLocale($locale)
            : $this->locale;

        $translation = $this->findTranslation($key, $locale);

        if (!is_array($translation)) {
            return $this->get(
                $key,
                array_merge($replace, ['count' => $count]),
                $locale
            );
        }

        $pluralKey = $count === 0 && isset($translation['zero'])
            ? 'zero'
            : ($count == 1 ? 'one' : 'other');

        $value = $translation[$pluralKey]
            ?? $translation['other']
            ?? null;

        if (!is_string($value)) {
            return $this->returnKeyOnMissing ? $key : '';
        }

        return $this->replacePlaceholders(
            $value,
            array_merge($replace, ['count' => $count])
        );
    }

    /**
     * Check whether a translation exists.
     */
    public function has(
        string $key,
        ?string $locale = null
    ): bool {
        $locale = $locale !== null
            ? $this->normalizeLocale($locale)
            : $this->locale;

        return $this->findTranslation($key, $locale) !== null;
    }

    /**
     * Remove a translation.
     */
    public function remove(
        string $key,
        ?string $locale = null
    ): bool {
        $locale = $locale !== null
            ? $this->normalizeLocale($locale)
            : $this->locale;

        if (!isset($this->translations[$locale])) {
            return false;
        }

        return $this->removeNestedValue(
            $this->translations[$locale],
            $key
        );
    }

    /**
     * Change the current locale.
     */
    public function setLocale(string $locale): void
    {
        $this->locale = $this->normalizeLocale($locale);
    }

    /**
     * Get the current locale.
     */
    public function getLocale(): string
    {
        return $this->locale;
    }

    /**
     * Change the default locale.
     */
    public function setDefaultLocale(string $locale): void
    {
        $this->defaultLocale = $this->normalizeLocale($locale);
    }

    /**
     * Get the default locale.
     */
    public function getDefaultLocale(): string
    {
        return $this->defaultLocale;
    }

    /**
     * Change the fallback locale.
     */
    public function setFallbackLocale(?string $locale): void
    {
        $this->fallbackLocale = $locale !== null
            ? $this->normalizeLocale($locale)
            : null;
    }

    /**
     * Get the fallback locale.
     */
    public function getFallbackLocale(): ?string
    {
        return $this->fallbackLocale;
    }

    /**
     * Configure missing translation behavior.
     */
    public function setReturnKeyOnMissing(bool $enabled): void
    {
        $this->returnKeyOnMissing = $enabled;
    }

    /**
     * Get all registered locales.
     *
     * @return list<string>
     */
    public function getLocales(): array
    {
        return array_keys($this->translations);
    }

    /**
     * Get translations for a locale.
     *
     * @return array<string, mixed>
     */
    public function all(?string $locale = null): array
    {
        $locale = $locale !== null
            ? $this->normalizeLocale($locale)
            : $this->locale;

        return $this->translations[$locale] ?? [];
    }

    /**
     * Load translations from a PHP or JSON file.
     *
     * @return int Number of loaded translation entries.
     */
    public function load(
        string $file,
        ?string $locale = null,
        bool $override = true
    ): int {
        if (!is_file($file) || !is_readable($file)) {
            throw new RuntimeException(
                sprintf('Translation file "%s" does not exist or is not readable.', $file)
            );
        }

        $locale ??= $this->locale;
        $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));

        if ($extension === 'php') {
            $translations = require $file;
        } elseif ($extension === 'json') {
            $content = file_get_contents($file);

            if ($content === false) {
                throw new RuntimeException(
                    sprintf('Unable to read translation file "%s".', $file)
                );
            }

            $translations = json_decode(
                $content,
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } else {
            throw new InvalidArgumentException(
                'Translation files must use PHP or JSON format.'
            );
        }

        if (!is_array($translations)) {
            throw new RuntimeException(
                'Translation file must return an array.'
            );
        }

        $this->add($locale, $translations, $override);

        return count($translations);
    }

    /**
     * Load all PHP and JSON translation files from a directory.
     *
     * Expected structure:
     *
     * translations/
     *   en/
     *     messages.php
     *     validation.json
     *   fr/
     *     messages.php
     *
     * @return int Number of loaded files.
     */
    public function loadDirectory(string $directory): int
    {
        if (!is_dir($directory)) {
            throw new RuntimeException(
                sprintf('Translation directory "%s" does not exist.', $directory)
            );
        }

        $files = glob(
            rtrim($directory, '/\\')
            . DIRECTORY_SEPARATOR
            . '*'
            . DIRECTORY_SEPARATOR
            . '*.{php,json}',
            GLOB_BRACE
        );

        if ($files === false) {
            throw new RuntimeException(
                'Unable to scan translation directory.'
            );
        }

        $loaded = 0;

        foreach ($files as $file) {
            $locale = basename(dirname($file));

            $translations = $this->load($file, $locale);

            $loaded++;
        }

        return $loaded;
    }

    /**
     * Export all translations.
     *
     * @return array<string, array<string, mixed>>
     */
    public function export(): array
    {
        return $this->translations;
    }

    /**
     * Import translations.
     *
     * @param array<string, array<string, mixed>> $translations
     */
    public function import(array $translations): void
    {
        foreach ($translations as $locale => $items) {
            if (!is_array($items)) {
                throw new InvalidArgumentException(
                    sprintf('Translations for "%s" must be an array.', $locale)
                );
            }

            $this->add($locale, $items);
        }
    }

    /**
     * Clear translations.
     */
    public function clear(?string $locale = null): void
    {
        if ($locale === null) {
            $this->translations = [];

            return;
        }

        $locale = $this->normalizeLocale($locale);

        unset($this->translations[$locale]);
    }

    /**
     * Reset the translator.
     */
    public function reset(): void
    {
        $this->translations = [];
        $this->locale = $this->defaultLocale;
        $this->fallbackLocale = $this->defaultLocale;
        $this->returnKeyOnMissing = true;
    }

    /**
     * Find a translation using locale fallback.
     */
    private function findTranslation(
        string $key,
        string $locale
    ): mixed {
        $translation = $this->getNestedValue(
            $this->translations[$locale] ?? [],
            $key
        );

        if ($translation !== null) {
            return $translation;
        }

        if (
            $this->fallbackLocale !== null &&
            $locale !== $this->fallbackLocale
        ) {
            $translation = $this->getNestedValue(
                $this->translations[$this->fallbackLocale] ?? [],
                $key
            );

            if ($translation !== null) {
                return $translation;
            }
        }

        if ($locale !== $this->defaultLocale) {
            return $this->getNestedValue(
                $this->translations[$this->defaultLocale] ?? [],
                $key
            );
        }

        return null;
    }

    /**
     * Get a nested translation value.
     */
    private function getNestedValue(
        array $translations,
        string $key
    ): mixed {
        $keys = explode('.', $key);
        $value = $translations;

        foreach ($keys as $segment) {
            if (
                !is_array($value) ||
                !array_key_exists($segment, $value)
            ) {
                return null;
            }

            $value = $value[$segment];
        }

        return $value;
    }

    /**
     * Set a nested translation value.
     */
    private function setNestedValue(
        array &$translations,
        string $key,
        mixed $value
    ): void {
        $keys = explode('.', $key);
        $current = &$translations;

        foreach ($keys as $index => $segment) {
            if ($segment === '') {
                throw new InvalidArgumentException(
                    'Translation keys cannot contain empty segments.'
                );
            }

            if ($index === count($keys) - 1) {
                $current[$segment] = $value;
                return;
            }

            if (
                !isset($current[$segment]) ||
                !is_array($current[$segment])
            ) {
                $current[$segment] = [];
            }

            $current = &$current[$segment];
        }
    }

    /**
     * Remove a nested translation.
     */
    private function removeNestedValue(
        array &$translations,
        string $key
    ): bool {
        $keys = explode('.', $key);
        $current = &$translations;

        foreach ($keys as $index => $segment) {
            if (
                !is_array($current) ||
                !array_key_exists($segment, $current)
            ) {
                return false;
            }

            if ($index === count($keys) - 1) {
                unset($current[$segment]);

                return true;
            }

            $current = &$current[$segment];
        }

        return false;
    }

    /**
     * Replace translation placeholders.
     *
     * Supports:
     * :name
     * {name}
     *
     * @param array<string, scalar> $replace
     */
    private function replacePlaceholders(
        string $translation,
        array $replace
    ): string {
        foreach ($replace as $key => $value) {
            $value = (string) $value;

            $translation = str_replace(
                [
                    ':' . $key,
                    '{' . $key . '}',
                ],
                $value,
                $translation
            );
        }

        return $translation;
    }

    /**
     * Normalize and validate locale identifiers.
     */
    private function normalizeLocale(string $locale): string
    {
        $locale = trim(str_replace('_', '-', $locale));

        if (
            $locale === '' ||
            !preg_match(
                '/^[a-zA-Z]{2,3}(?:-[a-zA-Z0-9]{2,8})*$/',
                $locale
            )
        ) {
            throw new InvalidArgumentException(
                sprintf('Invalid locale "%s".', $locale)
            );
        }

        return strtolower($locale);
    }
}
