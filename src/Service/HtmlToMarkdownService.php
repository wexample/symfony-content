<?php

namespace Wexample\SymfonyContent\Service;

use Dom\Element;
use Dom\HTMLDocument;
use Dom\Node;
use Dom\Text;
use Dom\XPath;
use Wexample\SymfonyContent\Helper\HtmlNodeHelper;
use Wexample\SymfonyContent\Interface\HtmlToMarkdownRuleInterface;

/**
 * Html turned into the markdown a writing keeps in its body: what a text
 * written elsewhere — another editor, a former site — becomes, to be edited
 * as markdown from then on.
 *
 * What the markup means comes through: headings, paragraphs, emphasis,
 * links, images, lists, quotes, code, tables, questions and their answers
 * (`details`). How it was laid out does not: a block of layout — `div`,
 * `section`, columns — is read for what it holds, and what is hidden
 * (`aria-hidden`, `hidden`) or not text (scripts, styles, drawings, form
 * fields) is dropped, as are the comments an editor leaves its marks in.
 *
 * What is particular to where the html comes from is for the caller's
 * rules (HtmlToMarkdownRuleInterface), applied to the document before it is
 * written out.
 */
class HtmlToMarkdownService
{
    private const array DROPPED = [
        'canvas', 'head', 'input', 'link', 'meta', 'noscript', 'object',
        'script', 'select', 'style', 'svg', 'template', 'textarea',
    ];

    private const array INLINE = [
        'a', 'abbr', 'b', 'bdi', 'bdo', 'br', 'button', 'cite', 'code', 'data',
        'del', 'dfn', 'em', 'font', 'i', 'img', 'ins', 'kbd', 'label', 'mark',
        'q', 's', 'samp', 'small', 'span', 'strike', 'strong', 'sub', 'sup',
        'time', 'u', 'var', 'wbr',
    ];

    /** A hard line break, as CommonMark reads one whatever the editor does to trailing spaces. */
    private const string LINE_BREAK = "\\\n";

    /**
     * @param iterable<HtmlToMarkdownRuleInterface> $rules
     */
    public function convert(
        string $html,
        iterable $rules = []
    ): string {
        return $this->toMarkdown($this->parse($html), $rules);
    }

    /**
     * The html as a document, its comments gone: what a caller reads before
     * it is written out — a sentence to keep elsewhere, an image to find.
     */
    public function parse(string $html): HTMLDocument
    {
        $document = HTMLDocument::createFromString(
            '<!DOCTYPE html><html><body>'.$html.'</body></html>',
            LIBXML_NOERROR,
            'UTF-8'
        );

        HtmlNodeHelper::remove((new XPath($document))->query('//comment()'));

        return $document;
    }

    /**
     * @param iterable<HtmlToMarkdownRuleInterface> $rules
     */
    public function toMarkdown(
        HTMLDocument $document,
        iterable $rules = []
    ): string {
        foreach ($rules as $rule) {
            $rule->apply($document);
        }

        HtmlNodeHelper::remove($document->querySelectorAll('[aria-hidden="true"], [hidden]'));

        $markdown = implode("\n\n", $this->blocks($document->body));

        return trim((string) preg_replace("/\n{3,}/", "\n\n", $markdown));
    }

    /**
     * What a node holds, as markdown blocks: the text and inline elements
     * between two blocks gathered in a paragraph.
     *
     * @return list<string>
     */
    private function blocks(Node $parent): array
    {
        $blocks = [];
        $inline = '';

        foreach ($parent->childNodes as $child) {
            if ($this->isInline($child)) {
                $inline .= $this->inline($child);

                continue;
            }

            $this->addParagraph($blocks, $inline);
            $inline = '';

            if ($child instanceof Element) {
                array_push($blocks, ...$this->block($child));
            }
        }

        $this->addParagraph($blocks, $inline);

        return $blocks;
    }

    /**
     * @param list<string> $blocks
     */
    private function addParagraph(
        array &$blocks,
        string $inline
    ): void {
        $paragraph = $this->paragraph($inline);

        if ('' !== $paragraph) {
            $blocks[] = $paragraph;
        }
    }

    /**
     * @return list<string>
     */
    private function block(Element $element): array
    {
        $tag = strtolower($element->localName);

        if (in_array($tag, self::DROPPED, true)) {
            return [];
        }

        return match ($tag) {
            'h1', 'h2', 'h3', 'h4', 'h5', 'h6' => $this->heading($element, (int) $tag[1]),
            'p' => $this->nonEmpty($this->paragraph($this->inlineChildren($element))),
            'hr' => ['---'],
            'pre' => [$this->fence($element)],
            'blockquote' => $this->quote($element),
            'ul', 'ol' => $this->nonEmpty($this->list($element, 'ol' === $tag)),
            'table' => $this->nonEmpty($this->table($element)),
            'figure' => $this->figure($element),
            'figcaption' => $this->nonEmpty($this->emphasis($this->paragraph($this->inlineChildren($element)), '*')),
            'summary' => $this->nonEmpty($this->emphasis(implode(' ', $this->blocks($element)), '**')),
            'iframe' => $this->nonEmpty($this->autolink((string) $element->getAttribute('src'))),
            default => $this->blocks($element),
        };
    }

    /**
     * @return list<string>
     */
    private function nonEmpty(string $block): array
    {
        return '' === $block ? [] : [$block];
    }

    /**
     * @return list<string>
     */
    private function heading(
        Element $element,
        int $level
    ): array {
        // A heading is strong already: the bold of its words says nothing more.
        $text = str_replace([self::LINE_BREAK, '**'], [' ', ''], $this->paragraph($this->inlineChildren($element)));
        $text = trim((string) preg_replace('/ {2,}/', ' ', $text));

        return '' === $text ? [] : [str_repeat('#', $level).' '.$text];
    }

    /**
     * Inline markdown as a paragraph: trimmed around its line breaks, and a
     * line that would open a block of its own — `# `, `- `, `1. `, `> ` —
     * kept a line of text.
     */
    private function paragraph(string $inline): string
    {
        $inline = (string) preg_replace('/ *(\\\\\n) */', '$1', $inline);
        $inline = (string) preg_replace('/^(\\\\\n)+|(\\\\\n)+$/', '', trim($inline, ' '));
        $inline = trim($inline, ' ');

        return implode("\n", array_map(
            static fn (string $line): string => (string) preg_replace(
                ['/^(#{1,6}(?: |$)|>|[-+] |(?:-{3,}|_{3,}|={3,})$)/', '/^(\d+)([.)]) /'],
                ['\\\\$1', '$1\\\\$2 '],
                $line
            ),
            explode("\n", $inline)
        ));
    }

    private function inlineChildren(Node $parent): string
    {
        $inline = '';

        foreach ($parent->childNodes as $child) {
            $inline .= $this->inline($child);
        }

        return $inline;
    }

    private function inline(Node $node): string
    {
        if ($node instanceof Text) {
            return $this->escape((string) preg_replace('/[ \t\n\r\f]+/', ' ', $node->data));
        }

        if (! $node instanceof Element) {
            return '';
        }

        $tag = strtolower($node->localName);

        if (in_array($tag, self::DROPPED, true)) {
            return '';
        }

        return match ($tag) {
            'br' => self::LINE_BREAK,
            'wbr' => '',
            'strong', 'b' => $this->emphasis($this->inlineChildren($node), '**'),
            'em', 'i' => $this->emphasis($this->inlineChildren($node), '*'),
            'del', 's', 'strike' => $this->emphasis($this->inlineChildren($node), '~~'),
            'code' => $this->codeSpan((string) $node->textContent),
            'a' => $this->link($node),
            'img' => $this->image($node),
            // A block met inside a line — a paragraph in a link — is read as
            // words of that line, kept apart from their neighbours.
            default => $this->isInline($node)
                ? $this->inlineChildren($node)
                : ' '.$this->inlineChildren($node).' ',
        };
    }

    private function isInline(Node $node): bool
    {
        return $node instanceof Text
            || ($node instanceof Element && in_array(strtolower($node->localName), self::INLINE, true));
    }

    /**
     * Its spaces outside the markers, which CommonMark reads as emphasis only
     * against the words; the same emphasis within it dropped, the whole is
     * already.
     */
    private function emphasis(
        string $content,
        string $marker
    ): string {
        if ('*' !== $marker) {
            $content = str_replace($marker, '', $content);
        }

        [$before, $text, $after] = $this->edges($content);

        if ('' === $text) {
            return $content;
        }

        if (! (str_starts_with($text, $marker) && str_ends_with($text, $marker))) {
            $text = $marker.$text.$marker;
        }

        return $before.$text.$after;
    }

    /**
     * The spaces opening and closing an inline content — a no-break space
     * among them —, apart from its words.
     *
     * @return array{string, string, string}
     */
    private function edges(string $content): array
    {
        preg_match('/^([ \x{A0}]*)(.*?)([ \x{A0}]*)$/su', $content, $match);

        return [$match[1], $match[2], $match[3]];
    }

    /**
     * The characters markdown would read as markup, as text: `*`, `` ` ``,
     * `~`, `\`, a `_` at the edge of a word, a `<` opening a tag, a `&`
     * opening an entity.
     */
    private function escape(string $text): string
    {
        return (string) preg_replace(
            ['/([\\\\`*~])/', '/(?<![\p{L}\p{N}])_|_(?![\p{L}\p{N}])/u', '/<(?=[a-zA-Z\/!?])/', '/&(?=#?\w+;)/'],
            ['\\\\$1', '\\\\_', '\\\\<', '\\\\&'],
            $text
        );
    }

    private function codeSpan(string $code): string
    {
        $code = (string) preg_replace('/[ \t\n\r\f]+/', ' ', $code);

        if ('' === trim($code)) {
            return '';
        }

        $fence = str_repeat('`', $this->longestRun($code, '`') + 1);
        $padding = str_starts_with($code, '`') || str_ends_with($code, '`') ? ' ' : '';

        return $fence.$padding.$code.$padding.$fence;
    }

    /** Its spaces outside the brackets, as the words around it hold them. */
    private function link(Element $element): string
    {
        [$before, $text, $after] = $this->edges($this->inlineChildren($element));
        $link = $this->linkOf($element, $text);

        return '' === $link ? $before : $before.$link.$after;
    }

    private function linkOf(
        Element $element,
        string $text
    ): string {
        $href = trim((string) $element->getAttribute('href'));

        if ('' === $href || str_starts_with(strtolower($href), 'javascript:') || str_starts_with($href, '#')) {
            return $text;
        }

        if ('' === $text) {
            return '';
        }

        if ($text === $this->escape($href) && preg_match('#^(https?:|mailto:)#i', $href)) {
            return $this->autolink($href);
        }

        return '['.$text.']('.$this->destination($href).$this->title($element).')';
    }

    private function image(Element $element): string
    {
        $src = trim((string) ($element->getAttribute('src') ?: $element->getAttribute('data-src')));

        if ('' === $src) {
            return '';
        }

        $alt = trim((string) preg_replace('/[ \t\n\r\f]+/', ' ', (string) $element->getAttribute('alt')));
        $alt = str_replace(['[', ']'], ['\\[', '\\]'], $alt);

        return '!['.$alt.']('.$this->destination($src).$this->title($element).')';
    }

    private function destination(string $url): string
    {
        return preg_match('/[\s()<>]/', $url) ? '<'.str_replace(['<', '>'], ['%3C', '%3E'], $url).'>' : $url;
    }

    private function title(Element $element): string
    {
        $title = trim((string) $element->getAttribute('title'));

        return '' === $title ? '' : ' "'.str_replace('"', '\\"', $title).'"';
    }

    private function autolink(string $url): string
    {
        $url = trim($url);

        return '' === $url || preg_match('/[\s<>]/', $url) ? '' : '<'.$url.'>';
    }

    private function fence(Element $element): string
    {
        $code = rtrim((string) $element->textContent, "\n");
        $classes = $element->getAttribute('class').' '.$element->querySelector('code')?->getAttribute('class');
        $language = preg_match('/\b(?:language|lang)-([\w+#-]+)/', $classes, $match) ? $match[1] : '';
        $fence = str_repeat('`', max(3, $this->longestRun($code, '`') + 1));

        return $fence.$language."\n".$code."\n".$fence;
    }

    /**
     * Its blocks behind `> `, an alert's line (`[!NOTE]`) held to what follows
     * it as GitHub reads one.
     *
     * @return list<string>
     */
    private function quote(Element $element): array
    {
        $blocks = $this->blocks($element);

        if ([] === $blocks) {
            return [];
        }

        $quoted = isset($blocks[1]) && preg_match('/^\[![A-Z]+\]/', $blocks[0])
            ? $blocks[0]."\n".implode("\n\n", array_slice($blocks, 1))
            : implode("\n\n", $blocks);

        return [implode("\n", array_map(
            static fn (string $line): string => '' === $line ? '>' : '> '.$line,
            explode("\n", $quoted)
        ))];
    }

    private function list(
        Element $element,
        bool $ordered
    ): string {
        $number = max(0, (int) ($element->getAttribute('start') ?: 1));
        $items = [];

        foreach ($element->children as $child) {
            $blocks = $this->blocks($child);

            if ([] === $blocks) {
                continue;
            }

            $marker = $ordered ? ($number++).'.' : '-';
            $indent = str_repeat(' ', strlen($marker) + 1);
            $body = $blocks[0];

            foreach (array_slice($blocks, 1) as $block) {
                // A list nested under a line of the item follows it closely.
                $body .= (preg_match('/^(-|\d+\.) /', $block) ? "\n" : "\n\n").$block;
            }

            $items[] = $marker.' '.str_replace("\n", "\n".$indent, $body);
        }

        return implode("\n", array_map(
            static fn (string $item): string => (string) preg_replace('/^ +$/m', '', $item),
            $items
        ));
    }

    private function table(Element $element): string
    {
        $rows = [];

        foreach ($element->querySelectorAll('tr') as $row) {
            if ($row->closest('table') !== $element) {
                continue;
            }

            $cells = [];

            foreach ($row->children as $cell) {
                if (in_array(strtolower($cell->localName), ['td', 'th'], true)) {
                    $text = str_replace([self::LINE_BREAK, "\n"], ' ', $this->paragraph($this->inlineChildren($cell)));
                    $cells[] = str_replace('|', '\\|', $text);
                }
            }

            if ([] !== $cells) {
                $rows[] = $cells;
            }
        }

        if ([] === $rows) {
            return '';
        }

        $width = max(array_map(count(...), $rows));
        $line = static fn (array $cells): string => '| '.implode(' | ', array_pad($cells, $width, '')).' |';
        $lines = [$line($rows[0]), $line(array_fill(0, $width, '---'))];

        foreach (array_slice($rows, 1) as $cells) {
            $lines[] = $line($cells);
        }

        return implode("\n", $lines);
    }

    /**
     * A figure of one image and its caption: the image, the caption as its
     * title. Anything else: what it holds, the caption in italics.
     *
     * @return list<string>
     */
    private function figure(Element $element): array
    {
        $images = $element->querySelectorAll('img');
        $caption = $element->querySelector('figcaption');

        if (1 === $images->length && null !== $caption && ! $images->item(0)->hasAttribute('title')) {
            $images->item(0)->setAttribute('title', HtmlNodeHelper::text($caption));
            $caption->remove();
        }

        return $this->blocks($element);
    }

    private function longestRun(
        string $text,
        string $character
    ): int {
        preg_match_all('/'.preg_quote($character, '/').'+/', $text, $matches);

        return max([0, ...array_map(strlen(...), $matches[0])]);
    }
}
