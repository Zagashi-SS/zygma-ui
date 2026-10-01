<?php

declare(strict_types=1);

namespace Zygma\Ui\Support;

use Illuminate\Support\Facades\Blade;
use League\CommonMark\Environment\EnvironmentBuilderInterface;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Extension\CommonMark\Node\Block\IndentedCode;
use League\CommonMark\Extension\ExtensionInterface;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;

/**
 * Hace que cada bloque de código de un markdown salga como `<x-zygma-code>`,
 * con su lenguaje y su color:
 *
 *     str($markdown)->markdown([], [new CodeExtension])
 *
 * El lenguaje es la primera palabra tras las tres comillas; un bloque sin él,
 * o sangrado, sale como texto.
 */
final class CodeExtension implements ExtensionInterface, NodeRendererInterface
{
    public function register(EnvironmentBuilderInterface $environment): void
    {
        $environment->addRenderer(FencedCode::class, $this, 10);
        $environment->addRenderer(IndentedCode::class, $this, 10);
    }

    public function render(Node $node, ChildNodeRendererInterface $childRenderer): string
    {
        $language = $node instanceof FencedCode ? ($node->getInfoWords()[0] ?? null) : null;
        $code = $node instanceof FencedCode || $node instanceof IndentedCode ? $node->getLiteral() : '';

        return Blade::render('<x-zygma-code :code="$code" :lang="$lang" />', [
            'code' => rtrim($code, "\n"),
            'lang' => $language,
        ]);
    }
}
