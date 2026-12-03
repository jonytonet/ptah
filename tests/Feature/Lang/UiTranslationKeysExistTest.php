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
 */
class UiTranslationKeysExistTest extends TestCase
{
    #[Test]
    public function every_ptah_ui_key_used_in_src_exists_in_en_and_pt_br(): void
    {
        $root = dirname(__DIR__, 3);
        $used = [];

        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root.'/src', \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $code = (string) file_get_contents($file->getPathname());
            if (preg_match_all('/ptah::ui\.([a-z0-9_]+)/', $code, $m)) {
                foreach ($m[1] as $key) {
                    // Chave dinamica: o literal termina em "_" e a variavel vem depois.
                    if (! str_ends_with($key, '_')) {
                        $used[$key][] = substr($file->getPathname(), strlen($root) + 1);
                    }
                }
            }
        }

        $this->assertNotEmpty($used);

        $missing = [];
        foreach (['en', 'pt_BR'] as $locale) {
            $lang = require $root."/resources/lang/{$locale}/ui.php";
            foreach ($used as $key => $where) {
                if (! array_key_exists($key, $lang)) {
                    $missing[] = "{$locale}: {$key} (".$where[0].')';
                }
            }
        }

        $this->assertSame([], $missing, "Chaves usadas e inexistentes:\n".implode("\n", $missing));
    }
}
