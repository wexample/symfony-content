<?php

namespace Wexample\SymfonyContent\Helper;

use Dom\Element;
use Dom\Node;

/**
 * The moves an HtmlToMarkdownRuleInterface makes on a document: a node taken
 * out, a wrapper dropped for what it holds, an element made another, a box
 * made an alert.
 */
final class HtmlNodeHelper
{
    /**
     * The alerts markdown knows, as GitHub draws them: `> [!NOTE]`.
     */
    final public const string ALERT_NOTE = 'NOTE';

    final public const string ALERT_TIP = 'TIP';

    final public const string ALERT_IMPORTANT = 'IMPORTANT';

    final public const string ALERT_WARNING = 'WARNING';

    final public const string ALERT_CAUTION = 'CAUTION';

    /**
     * @param iterable<Node> $nodes
     */
    public static function remove(iterable $nodes): void
    {
        foreach (self::snapshot($nodes) as $node) {
            $node->parentNode?->removeChild($node);
        }
    }

    /**
     * The element gone, what it held left in its place.
     */
    public static function unwrap(Element $element): void
    {
        $element->replaceWith(...self::snapshot($element->childNodes));
    }

    /**
     * The same content and attributes under another tag: a `div` made a
     * `p`, a `span` made a `strong`.
     */
    public static function rename(
        Element $element,
        string $tagName
    ): Element {
        $renamed = $element->ownerDocument->createElement($tagName);

        foreach (self::snapshot($element->attributes) as $attribute) {
            $renamed->setAttribute($attribute->name, $attribute->value);
        }

        $renamed->append(...self::snapshot($element->childNodes));
        $element->replaceWith($renamed);

        return $renamed;
    }

    /**
     * The element as a markdown alert — `> [!NOTE] Its title` — holding
     * what it held: a quote opening on the alert's line.
     *
     * @param string $type one of the ALERT_ constants
     */
    public static function alert(
        Element $element,
        string $type,
        ?string $title = null
    ): Element {
        $document = $element->ownerDocument;
        $quote = $document->createElement('blockquote');
        $marker = $document->createElement('p');
        $marker->textContent = trim('[!'.$type.'] '.($title ?? ''));

        $quote->append($marker, ...self::snapshot($element->childNodes));
        $element->replaceWith($quote);

        return $quote;
    }

    /**
     * What a reader reads of a node: its text, its spaces collapsed.
     */
    public static function text(Node $node): string
    {
        return trim((string) preg_replace('/[ \t\n\r\f]+/', ' ', (string) $node->textContent));
    }

    /**
     * A list of nodes that moving them will not change under the loop.
     *
     * @template T
     *
     * @param iterable<T> $nodes
     *
     * @return list<T>
     */
    private static function snapshot(iterable $nodes): array
    {
        $list = [];

        foreach ($nodes as $node) {
            $list[] = $node;
        }

        return $list;
    }
}
