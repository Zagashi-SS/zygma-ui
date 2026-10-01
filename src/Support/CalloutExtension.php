<?php

declare(strict_types=1);

namespace Zygma\Ui\Support;

use Illuminate\Support\Facades\Blade;
use League\CommonMark\Environment\EnvironmentBuilderInterface;
use League\CommonMark\Extension\CommonMark\Node\Block\BlockQuote;
use League\CommonMark\Extension\CommonMark\Renderer\Block\BlockQuoteRenderer;
use League\CommonMark\Extension\ExtensionInterface;
use League\CommonMark\Node\Block\Paragraph;
use League\CommonMark\Node\Inline\Newline;
use League\CommonMark\Node\Inline\Text;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;

/**
 * Hace que una cita que empieza con `[!TIPO]` salga como `<x-zygma-callout>`,
 * con la sintaxis de los avisos de GitHub más un título opcional:
 *
 *     > [!TIP] Cuándo usar cada una
 *     > El cuerpo del aviso.
 *
 * Tipos: NOTE, TIP, IMPORTANT, WARNING, CAUTION. Una cita sin marca sale
 * como cita.
 */
final class CalloutExtension implements ExtensionInterface, NodeRendererInterface
{
    public function register(EnvironmentBuilderInterface $environment): void
    {
        $environment->addRenderer(BlockQuote::class, $this, 10);
    }

    public function render(Node $node, ChildNodeRendererInterface $childRenderer): string
    {
        $marker = $node instanceof BlockQuote ? $this->takeMarker($node) : null;

        if ($marker === null) {
            return (string) (new BlockQuoteRenderer)->render($node, $childRenderer);
        }

        return Blade::render('<x-zygma-callout :tone="$tone" :title="$title">{!! $body !!}</x-zygma-callout>', [
            'tone' => $marker['tone'],
            'title' => $marker['title'],
            'body' => $childRenderer->renderNodes($node->children()),
        ]);
    }

    /**
     * Lee la marca de la primera línea y la quita del árbol, para que el
     * cuerpo no la repita. La primera línea puede venir en varios nodos de
     * texto: el corchete abre un enlace que no llega a cerrarse.
     *
     * @return array{tone: string, title: string|null}|null
     */
    private function takeMarker(BlockQuote $quote): ?array
    {
        $paragraph = $quote->firstChild();

        if (! $paragraph instanceof Paragraph) {
            return null;
        }

        $line = [];
        $text = '';

        foreach ($paragraph->children() as $inline) {
            if ($inline instanceof Newline) {
                $line[] = $inline;
                break;
            }

            if (! $inline instanceof Text) {
                return null;
            }

            $line[] = $inline;
            $text .= $inline->getLiteral();
        }

        if (preg_match('/^\[!(note|tip|important|warning|caution)\]\s*(.*)$/i', $text, $match) !== 1) {
            return null;
        }

        foreach ($line as $inline) {
            $inline->detach();
        }

        if ($paragraph->firstChild() === null) {
            $paragraph->detach();
        }

        return ['tone' => strtolower($match[1]), 'title' => trim($match[2]) === '' ? null : trim($match[2])];
    }
}
