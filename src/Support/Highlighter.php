<?php

declare(strict_types=1);

namespace Zygma\Ui\Support;

/**
 * Colorea código en el servidor, sin dependencias: devuelve el fuente
 * escapado con cada pieza envuelta en `<span class="zygma-code-t-{tipo}">`.
 *
 * PHP sale del tokenizador nativo (`token_get_all`), que es el mismo que usa
 * el intérprete y no se equivoca. El resto va por reglas: una expresión por
 * tipo de pieza, probadas en orden en cada posición. No es un analizador, es
 * lo justo para que un bloque de una lección se lea: comentarios, cadenas,
 * números, palabras reservadas, llamadas y nombres.
 *
 * Los tipos son siete y los pinta la hoja con los tokens `--ui-code-*` del
 * tema: keyword, string, comment, number, variable, function, type.
 */
final class Highlighter
{
    /** Alias que se escriben tras las tres comillas → lenguaje que se colorea. */
    private const ALIASES = [
        'php' => 'php',
        'js' => 'javascript', 'javascript' => 'javascript', 'mjs' => 'javascript', 'jsx' => 'javascript',
        'ts' => 'javascript', 'typescript' => 'javascript', 'tsx' => 'javascript',
        'bash' => 'bash', 'sh' => 'bash', 'shell' => 'bash', 'zsh' => 'bash', 'console' => 'bash',
        'sql' => 'sql', 'pgsql' => 'sql', 'mysql' => 'sql',
        'css' => 'css',
        'json' => 'json',
        'yaml' => 'yaml', 'yml' => 'yaml',
        'html' => 'markup', 'xml' => 'markup', 'blade' => 'markup', 'astro' => 'markup', 'vue' => 'markup', 'svg' => 'markup',
    ];

    /** El nombre que se enseña en la cabecera del bloque. */
    private const LABELS = [
        'php' => 'PHP', 'javascript' => 'JavaScript', 'js' => 'JavaScript', 'jsx' => 'JSX', 'mjs' => 'JavaScript',
        'typescript' => 'TypeScript', 'ts' => 'TypeScript', 'tsx' => 'TSX',
        'bash' => 'Bash', 'sh' => 'Shell', 'shell' => 'Shell', 'zsh' => 'Zsh', 'console' => 'Terminal',
        'sql' => 'SQL', 'pgsql' => 'PostgreSQL', 'mysql' => 'MySQL', 'yml' => 'YAML',
        'css' => 'CSS', 'json' => 'JSON', 'yaml' => 'YAML', 'html' => 'HTML', 'xml' => 'XML', 'blade' => 'Blade',
        'astro' => 'Astro', 'vue' => 'Vue', 'svg' => 'SVG', 'text' => 'Text',
    ];

    private const PHP_KEYWORDS = [
        'abstract', 'and', 'array', 'as', 'break', 'callable', 'case', 'catch', 'class', 'clone', 'const', 'continue',
        'declare', 'default', 'do', 'echo', 'else', 'elseif', 'empty', 'enum', 'extends', 'final', 'finally', 'fn', 'for',
        'foreach', 'function', 'global', 'goto', 'if', 'implements', 'include', 'include_once', 'instanceof', 'insteadof',
        'interface', 'isset', 'list', 'match', 'namespace', 'new', 'or', 'print', 'private', 'protected', 'public',
        'readonly', 'require', 'require_once', 'return', 'static', 'switch', 'throw', 'trait', 'try', 'unset', 'use', 'var',
        'while', 'xor', 'yield', 'true', 'false', 'null', 'self', 'parent', 'int', 'string', 'bool', 'float', 'void',
        'mixed', 'never', 'object', 'iterable',
    ];

    /**
     * El lenguaje que se colorea para lo escrito tras las comillas; `text`
     * si no se conoce, que sale escapado y sin color.
     */
    public static function language(?string $alias): string
    {
        return self::ALIASES[strtolower(trim((string) $alias))] ?? 'text';
    }

    /** El rótulo de la cabecera: el alias tal como se escribió, con su nombre propio. */
    public static function label(?string $alias): string
    {
        $alias = strtolower(trim((string) $alias));

        return self::LABELS[$alias] ?? self::LABELS[self::language($alias)] ?? 'Text';
    }

    public static function highlight(string $code, ?string $alias): string
    {
        return match (self::language($alias)) {
            'php' => self::php($code),
            'text' => e($code),
            default => self::byRules($code, self::rules(self::language($alias))),
        };
    }

    /**
     * PHP por su propio tokenizador. Un fragmento sin `<?php` se envuelve en
     * uno para tokenizarlo y la etiqueta se quita al pintar.
     */
    private static function php(string $code): string
    {
        $wrapped = ! str_contains($code, '<?php') && ! str_contains($code, '<?=');
        $tokens = token_get_all($wrapped ? "<?php\n".$code : $code);
        $html = '';

        foreach ($tokens as $index => $token) {
            if (! is_array($token)) {
                $html .= e($token);

                continue;
            }

            [$id, $text] = $token;

            if ($wrapped && $index === 0 && $id === T_OPEN_TAG) {
                continue;
            }

            $html .= self::span(self::phpType($id, $text, $tokens, $index), $text);
        }

        return $html;
    }

    /**
     * @param  array<int, array{0: int, 1: string, 2: int}|string>  $tokens
     */
    private static function phpType(int $id, string $text, array $tokens, int $index): ?string
    {
        return match (true) {
            $id === T_COMMENT, $id === T_DOC_COMMENT => 'comment',
            $id === T_CONSTANT_ENCAPSED_STRING, $id === T_ENCAPSED_AND_WHITESPACE => 'string',
            $id === T_LNUMBER, $id === T_DNUMBER => 'number',
            $id === T_VARIABLE => 'variable',
            $id === T_OPEN_TAG, $id === T_CLOSE_TAG => 'keyword',
            in_array(strtolower($text), self::PHP_KEYWORDS, true) => 'keyword',
            in_array($id, [T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_NAME_RELATIVE], true)
                && self::nextSignificant($tokens, $index) === '(' => 'function',
            in_array($id, [T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_NAME_RELATIVE], true),
            $id === T_STRING && ctype_upper($text[0]) => 'type',
            default => null,
        };
    }

    /**
     * @param  array<int, array{0: int, 1: string, 2: int}|string>  $tokens
     */
    private static function nextSignificant(array $tokens, int $index): ?string
    {
        for ($i = $index + 1, $count = count($tokens); $i < $count; $i++) {
            $token = $tokens[$i];

            if (is_array($token) && $token[0] === T_WHITESPACE) {
                continue;
            }

            return is_array($token) ? $token[1] : $token;
        }

        return null;
    }

    /**
     * Las reglas de cada lenguaje, en el orden en que se prueban: lo que
     * encierra texto (comentarios, cadenas) va primero, para que una palabra
     * reservada dentro de una cadena siga siendo cadena.
     *
     * @return list<array{0: string, 1: string}> [tipo, expresión sin delimitadores]
     */
    private static function rules(string $language): array
    {
        $string = ['string', '"(?:[^"\\\\\n]|\\\\.)*"|\'(?:[^\'\\\\\n]|\\\\.)*\''];
        $number = ['number', '\b\d+(?:\.\d+)?\b'];

        return match ($language) {
            'javascript' => [
                ['comment', '\/\/[^\n]*|\/\*[\s\S]*?\*\/'],
                ['string', '`(?:[^`\\\\]|\\\\.)*`'],
                $string,
                $number,
                ['keyword', '\b(?:const|let|var|function|return|if|else|for|while|do|switch|case|break|continue|new|class|extends|import|export|from|default|async|await|try|catch|finally|throw|typeof|instanceof|in|of|this|null|undefined|true|false|interface|type|implements|public|private|protected|readonly|enum|as)\b'],
                ['function', '\b[A-Za-z_$][\w$]*(?=\s*\()'],
                ['type', '\b[A-Z][\w$]*\b'],
            ],
            'bash' => [
                ['comment', '(?<![^\s])#[^\n]*'],
                $string,
                ['variable', '\$\{[^}\n]*\}|\$[A-Za-z_]\w*|\$[0-9@#?*]'],
                ['keyword', '\b(?:if|then|elif|else|fi|for|while|until|do|done|case|esac|function|return|in|export|local|sudo)\b'],
                ['type', '(?<![\w-])--?[A-Za-z][\w-]*'],
                ['function', '(?:^|(?<=[\n;|&]))\s*[A-Za-z_][\w.:-]*'],
                $number,
            ],
            'sql' => [
                ['comment', '--[^\n]*|\/\*[\s\S]*?\*\/'],
                ['string', '\'(?:[^\']|\'\')*\''],
                $number,
                ['keyword', '(?i)\b(?:select|from|where|and|or|not|insert|into|values|update|set|delete|create|table|index|on|join|left|right|inner|outer|group|by|order|having|limit|offset|as|distinct|null|is|in|exists|primary|key|foreign|references|alter|add|drop|unique|default|case|when|then|else|end|union|all|with|returning|begin|commit|rollback)\b'],
                ['function', '\b[A-Za-z_]\w*(?=\s*\()'],
            ],
            'css' => [
                ['comment', '\/\*[\s\S]*?\*\/'],
                $string,
                ['keyword', '@[\w-]+|!important'],
                ['variable', '--[\w-]+'],
                ['type', '[\w-]+(?=\s*:(?!:))'],
                ['number', '#[0-9A-Fa-f]{3,8}\b|\b\d+(?:\.\d+)?(?:px|rem|em|%|vh|vw|dvh|ch|s|ms|deg|fr)?\b'],
                ['function', '\b[\w-]+(?=\()'],
            ],
            'json' => [
                ['type', '"(?:[^"\\\\\n]|\\\\.)*"(?=\s*:)'],
                ['string', '"(?:[^"\\\\\n]|\\\\.)*"'],
                ['number', '-?\b\d+(?:\.\d+)?(?:[eE][+-]?\d+)?\b'],
                ['keyword', '\b(?:true|false|null)\b'],
            ],
            'yaml' => [
                ['comment', '#[^\n]*'],
                ['type', '(?m)^[ \t-]*[\w.\/-]+(?=\s*:)'],
                $string,
                ['keyword', '\b(?:true|false|null|yes|no|on|off)\b'],
                $number,
            ],
            'markup' => [
                ['comment', '<!--[\s\S]*?-->|\{\{--[\s\S]*?--\}\}'],
                ['variable', '\{\{[\s\S]*?\}\}|\{!![\s\S]*?!!\}'],
                ['function', '@[A-Za-z]\w*'],
                ['keyword', '<\/?[A-Za-z][\w:.-]*|\/?>'],
                ['type', '(?<=\s)[:@A-Za-z_][\w:.@-]*(?==)'],
                $string,
            ],
            default => [],
        };
    }

    /**
     * Recorre el fuente probando las reglas en cada posición. Lo que ninguna
     * reconoce se escapa tal cual, así que el texto nunca se pierde.
     *
     * @param  list<array{0: string, 1: string}>  $rules
     */
    private static function byRules(string $code, array $rules): string
    {
        if ($rules === []) {
            return e($code);
        }

        $pattern = '/'.implode('|', array_map(
            fn (array $rule, int $index): string => '(?<t'.$index.'>'.$rule[1].')',
            $rules,
            array_keys($rules),
        )).'/u';

        $html = '';
        $offset = 0;

        preg_match_all($pattern, $code, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL);

        foreach ($matches as $match) {
            [$text, $start] = $match[0];

            if ($text === '' || $start < $offset) {
                continue;
            }

            $html .= e(substr($code, $offset, $start - $offset));

            foreach ($rules as $index => $rule) {
                if (($match['t'.$index][0] ?? null) !== null) {
                    $html .= self::span($rule[0], $text);
                    break;
                }
            }

            $offset = $start + strlen($text);
        }

        return $html.e(substr($code, $offset));
    }

    private static function span(?string $type, string $text): string
    {
        return $type === null ? e($text) : '<span class="zygma-code-t-'.$type.'">'.e($text).'</span>';
    }
}
