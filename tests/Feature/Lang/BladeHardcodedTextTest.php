<?php

declare(strict_types=1);

namespace Ptah\Tests\Feature\Lang;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Auditoria de idioma (1.68.0): o texto que a pessoa le numa tela do pacote
 * vem de `ptah::ui` — nunca fixo no Blade. A 1.67.x ainda tinha "Nenhum item
 * encontrado." no forge-list, "Actions"/"Buscar..." no forge-table, o e-mail
 * do 2FA inteiro em portugues e a ajuda do editor de config meio a meio: com
 * PTAH_LOCALE=en a pessoa lia portugues (e o contrario).
 *
 * Heuristica (a mesma do scanner da auditoria): tira comentarios, @php,
 * <script>/<style>/<svg>, ecos {{ }}/{!! !!}, diretivas e os blocos de
 * codigo de exemplo (<pre>, <code>, <kbd>); o que sobra entre tags e nos
 * atributos visiveis (placeholder, title, aria-label, alt, label e os
 * literais de :title/:aria-label/x-text) e texto fixo. So falha quando o
 * texto tem uma palavra comum de pt ou en (ou um acento): tokens tecnicos
 * (`supplier_id`, `bx bx-home`, `ON`, CSS, SQL) e marcas passam.
 */
class BladeHardcodedTextTest extends TestCase
{
    /**
     * Arquivos fora da auditoria, com o motivo.
     *
     * @var array<string, string>
     */
    private const EXCLUDED_FILES = [
        // Pagina de exemplo para desenvolvedores; a rota so existe em APP_ENV local.
        'forge-demo.blade.php' => 'demo de componentes, nao e tela do produto',
        // Fragmentos de JS do Alpine incluidos DENTRO de um atributo (x-data / x-init):
        // nao ha texto de tela neles; os textos que usam vem de mpCfg.words (ptah::ui).
        'drag-panel.blade.php' => 'objeto Alpine incluido em x-data',
        'float.blade.php' => 'expressao Alpine incluida em x-init',
        'menu-personal-data.blade.php' => 'objeto Alpine incluido em x-data (textos em mpCfg.words)',
    ];

    /**
     * Textos que sao iguais nos dois idiomas (marcas, siglas, nomes de
     * formato e termos tecnicos que o produto usa como estao).
     */
    private const ALLOWED = [
        'Excel', 'PDF', 'CSV', 'URL', 'JOIN', 'DISTINCT', 'ON', 'CSS', 'Label', 'Placeholder',
        'Model', 'Config', 'CRUD Config', 'ptah &bull; crud engine', 'MASTER', '👑 MASTER', 'Admin',
        'Status', 'ID', 'OpenAI', 'Anthropic (Claude)', 'Google Gemini', 'Groq', 'Mistral',
        'Locale (colsRendererLocale)', 'CSS Inline (colsCellStyle)', 'Ctrl+Enter', 'Ctrl+B', 'Active',
    ];

    /** Palavras comuns de pt e en: um texto com uma delas e frase, nao token. */
    private const WORDS = [
        // pt
        'de', 'do', 'da', 'dos', 'das', 'em', 'no', 'na', 'para', 'com', 'ou', 'um', 'uma', 'por', 'que',
        'não', 'sim', 'nenhum', 'nenhuma', 'todos', 'todas', 'salvar', 'cancelar', 'buscar', 'editar',
        'excluir', 'novo', 'nova', 'exemplo', 'exemplos', 'campo', 'valor', 'tabela', 'colunas', 'tipo',
        'operador', 'vazio', 'gera', 'dica', 'regras', 'formato', 'nome', 'usuário', 'objeto', 'empresa',
        'fechar', 'voltar', 'entrar', 'senha', 'sair', 'item', 'itens', 'encontrado', 'registro',
        'registros', 'direitos', 'reservados', 'execute', 'gerar', 'olá', 'código', 'sintaxe', 'ver',
        'detalhes', 'ativo', 'inativo', 'texto', 'foto', 'gravar', 'desativado', 'esquerda', 'direita',
        'mostrar', 'minutos', 'hora', 'segundos', 'tamanho', 'entrada', 'somente', 'inteiros',
        // en
        'the', 'and', 'or', 'of', 'to', 'for', 'with', 'yes', 'not', 'found', 'search', 'save', 'cancel',
        'edit', 'delete', 'new', 'example', 'field', 'value', 'table', 'columns', 'type', 'empty', 'name',
        'user', 'actions', 'toggle', 'expand', 'collapse', 'menu', 'sidebar', 'all', 'rights', 'reserved',
        'select', 'items', 'records', 'run', 'generate', 'close', 'back', 'sign', 'password', 'company',
        'document', 'number', 'hello', 'code', 'syntax', 'view', 'details', 'active', 'text', 'photo',
        'preview', 'app', 'default', 'role', 'object', 'breadcrumb', 'loading', 'error', 'success',
    ];

    #[Test]
    public function package_views_have_no_hardcoded_visible_text(): void
    {
        $root = dirname(__DIR__, 3).'/resources/views';
        $found = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        $scanned = 0;
        foreach ($files as $file) {
            $name = $file->getFilename();
            if (! str_ends_with($name, '.blade.php') || isset(self::EXCLUDED_FILES[$name])) {
                continue;
            }
            $scanned++;
            $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
            foreach (self::visibleText((string) file_get_contents($file->getPathname())) as [$line, $text]) {
                if (self::isPhrase($text)) {
                    $found[] = "{$rel}:{$line}  {$text}";
                }
            }
        }

        $this->assertGreaterThan(80, $scanned);
        $this->assertSame([], $found, "Texto fixo visivel (use __('ptah::ui.…')):\n".implode("\n", $found));
    }

    #[Test]
    public function the_heuristic_catches_the_old_hardcoded_texts(): void
    {
        $old = <<<'BLADE'
            <li class="py-6">Nenhum item encontrado.</li>
            <th class="px-4">Actions</th>
            <input placeholder="Buscar..." />
            <button :title="sidebarCollapsed ? 'Expand menu' : 'Collapse menu'">x</button>
            <p>&copy; {{ date('Y') }} {{ config('app.name') }}. Todos os direitos reservados.</p>
            <pre><code>// Verificar permissão de leitura</code></pre>
            <span class="tag">supplier_id</span>
            BLADE;

        $hits = array_values(array_filter(self::visibleText($old), fn (array $t) => self::isPhrase($t[1])));
        $texts = array_column($hits, 1);

        $this->assertContains('Nenhum item encontrado.', $texts);
        $this->assertContains('Actions', $texts);
        $this->assertContains('Buscar...', $texts);
        $this->assertContains('Expand menu', $texts);
        $this->assertContains('Collapse menu', $texts);
        $this->assertNotEmpty(array_filter($texts, fn (string $t) => str_contains($t, 'Todos os direitos')));
        // Exemplo de codigo e token tecnico ficam de fora.
        $this->assertEmpty(array_filter($texts, fn (string $t) => str_contains($t, 'Verificar') || $t === 'supplier_id'));
    }

    /** @return list<array{int, string}> [linha, texto] */
    private static function visibleText(string $s): array
    {
        $blank = static fn (array $m): string => (string) preg_replace('/[^\n]/', ' ', $m[0]);
        $s = (string) preg_replace_callback('/\{\{--.*?--\}\}/s', $blank, $s);
        $s = (string) preg_replace_callback('/<!--.*?-->/s', $blank, $s);
        $s = (string) preg_replace_callback('/@php\b.*?@endphp/s', $blank, $s);
        $s = (string) preg_replace_callback('/<\?php.*?\?>/s', $blank, $s);
        foreach (['script', 'style', 'svg', 'pre', 'code', 'kbd'] as $tag) {
            $s = (string) preg_replace_callback("/<{$tag}\\b.*?<\\/{$tag}>/si", $blank, $s);
        }
        $s = (string) preg_replace_callback('/\{\{.*?\}\}|\{!!.*?!!\}/s', $blank, $s);
        $s = (string) preg_replace_callback('/@\w+(\s*\((?:[^()]|\((?:[^()]|\([^()]*\))*\))*\))?/', $blank, $s);

        $out = [];
        $attr = '/(:|x-bind:)?\b(placeholder|title|aria-label|alt|label|x-text)\s*=\s*"([^"]*)"/';
        if (preg_match_all($attr, $s, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            foreach ($m as $hit) {
                $line = substr_count($s, "\n", 0, $hit[0][1]) + 1;
                if ($hit[1][0] !== '' || $hit[2][0] === 'x-text') {
                    if (preg_match_all("/'([^']*)'/", $hit[3][0], $q)) {
                        foreach ($q[1] as $literal) {
                            $out[] = [$line, trim($literal)];
                        }
                    }

                    continue;
                }
                $out[] = [$line, trim($hit[3][0])];
            }
        }

        $text = (string) preg_replace_callback('/<[a-zA-Z\/](?:[^<>"\']|"[^"]*"|\'[^\']*\')*>/s', $blank, $s);
        foreach (explode("\n", $text) as $i => $row) {
            $row = trim($row);
            if ($row !== '') {
                $out[] = [$i + 1, (string) preg_replace('/\s+/', ' ', $row)];
            }
        }

        return $out;
    }

    private static function isPhrase(string $text): bool
    {
        if ($text === '' || in_array($text, self::ALLOWED, true) || str_starts_with($text, 'ptah::')) {
            return false;
        }
        // Codigo de exemplo (namespaces PHP) e tokens tecnicos: `bx bx-home`,
        // `font-bold text-blue-600`, `suppliers.name:supplier_name`, uma URL.
        if (str_contains($text, '\\')) {
            return false;
        }
        $tokens = preg_split('/\s+/', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $technical = static fn (string $t): bool => (bool) preg_match('/^[a-z0-9_\-.:\/#;%()&,\'"=]+$/', $t);
        if (count(array_filter($tokens, $technical)) === count($tokens)
            && (count($tokens) === 1 || preg_grep('/[-_.:\/#;%(&]/', $tokens) !== [])) {
            return false;
        }
        if (preg_match('/[áàâãéêíóôõúçÁÀÂÃÉÊÍÓÔÕÚÇ]/u', $text)) {
            return true;
        }
        $words = [];
        foreach ($tokens as $token) {
            $word = mb_strtolower(trim($token, " \t\"'()[],.:;!?…*"));
            if (preg_match('/^\p{L}+$/u', $word)) {
                $words[] = $word;
            }
        }

        return array_intersect($words, self::WORDS) !== [];
    }
}
