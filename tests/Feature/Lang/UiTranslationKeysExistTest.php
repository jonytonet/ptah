<?php

declare(strict_types=1);

namespace Ptah\Tests\Feature\Lang;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * 1.67.5: `ai_widget_no_provider`, `ai_config_created` and `ai_config_updated`
 * were used in src/ but never defined, so the user read the raw key. Every
 * literal `ptah::ui.xxx` in src/ must exist in en and pt_BR (a key built with
 * a variable, `ptah::ui.foo_{$x}` or `'ptah::ui.foo_'.$x`, is not checked).
 *
 * 1.68.0 (auditoria de idioma): the views too — `__()`, `@lang`, `trans()`,
 * `trans_choice()` and `@js(__())` in resources/views — and en and pt_BR must
 * carry the same set of keys, so no screen falls back to the raw key (or to
 * the other language) in one of them.
 */
class UiTranslationKeysExistTest extends TestCase
{
    /** @return array<string, list<string>> key => files that use it */
    private static function usedKeys(string $root, string $dir, string $suffix): array
    {
        $used = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root.'/'.$dir, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if (! str_ends_with($file->getFilename(), $suffix)) {
                continue;
            }
            $code = (string) file_get_contents($file->getPathname());
            if (preg_match_all('/ptah::ui\.([a-z0-9_]+)([\'"]\s*\.|\{)?/', $code, $m)) {
                foreach ($m[1] as $i => $key) {
                    // Chave dinamica: o literal termina em "_" ou e concatenado
                    // ('ptah::ui.guide_faq_q'.$i, "ptah::ui.x{$y}") e a variavel vem depois.
                    if (! str_ends_with($key, '_') && $m[2][$i] === '') {
                        $used[$key][] = substr($file->getPathname(), strlen($root) + 1);
                    }
                }
            }
        }

        return $used;
    }

    /** @param  array<string, list<string>>  $used */
    private static function missing(string $root, array $used): array
    {
        $missing = [];
        foreach (['en', 'pt_BR'] as $locale) {
            $lang = require $root."/resources/lang/{$locale}/ui.php";
            foreach ($used as $key => $where) {
                if (! array_key_exists($key, $lang)) {
                    $missing[] = "{$locale}: {$key} (".$where[0].')';
                }
            }
        }

        return $missing;
    }

    #[Test]
    public function every_ptah_ui_key_used_in_src_exists_in_en_and_pt_br(): void
    {
        $root = dirname(__DIR__, 3);
        $used = self::usedKeys($root, 'src', '.php');

        $this->assertNotEmpty($used);
        $missing = self::missing($root, $used);
        $this->assertSame([], $missing, "Chaves usadas e inexistentes:\n".implode("\n", $missing));
    }

    #[Test]
    public function every_ptah_ui_key_used_in_the_views_exists_in_en_and_pt_br(): void
    {
        $root = dirname(__DIR__, 3);
        $used = self::usedKeys($root, 'resources/views', '.blade.php');

        $this->assertGreaterThan(500, count($used), 'a varredura das views achou poucas chaves');
        $missing = self::missing($root, $used);
        $this->assertSame([], $missing, "Chaves usadas nas views e inexistentes:\n".implode("\n", $missing));
    }

    #[Test]
    public function en_and_pt_br_have_the_same_keys(): void
    {
        $root = dirname(__DIR__, 3);
        $en = require $root.'/resources/lang/en/ui.php';
        $pt = require $root.'/resources/lang/pt_BR/ui.php';

        $this->assertSame([], array_keys(array_diff_key($en, $pt)), 'Chaves so no en');
        $this->assertSame([], array_keys(array_diff_key($pt, $en)), 'Chaves so no pt_BR');

        $differ = [];
        foreach ($en as $key => $text) {
            if (is_string($text) && is_string($pt[$key]) && (trim($text) === '' xor trim($pt[$key]) === '')) {
                $differ[] = $key;
            }
        }
        $this->assertSame([], $differ, "Os :nomes diferem entre pt_BR e en:\n".implode("\n", $differ));
    }
}
