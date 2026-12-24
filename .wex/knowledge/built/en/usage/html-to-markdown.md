# From html to markdown

A text written elsewhere — another editor, a former site — comes into a body as markdown, to be edited as markdown from then on. `HtmlToMarkdownService` writes it out:

```php
$body = $htmlToMarkdown->convert($html);
```

What the markup means comes through: headings, paragraphs, bold, italics, struck text, inline code, links, images (a figure's caption as the image's title), nested and numbered lists, quotes, fenced code with its language (`language-php`), pipe tables, a question and its answer (`details`, the `summary` in bold). How it was laid out does not: `div`, `section`, columns are read for what they hold; the comments an editor leaves its marks in (`<!-- wp:paragraph -->`), what is hidden (`aria-hidden="true"`, `hidden`), scripts, styles, drawings and form fields are dropped. A character markdown would read as markup stays text (`\*`, `\#` at the start of a line), and a heading carries no bold — it is bold already.

## What is the source's own

A block of an editor, a class of a theme: what only one source holds is the caller's, written as rules (`HtmlToMarkdownRuleInterface`) applied to the document, in order, before it is written out. `HtmlNodeHelper` has the moves a rule makes — `remove()`, `unwrap()`, `rename()`, `text()` — and `alert()`, which makes a box a markdown alert:

```php
final class FormerSiteRule implements HtmlToMarkdownRuleInterface
{
    public function apply(HTMLDocument $document): void
    {
        HtmlNodeHelper::remove($document->querySelectorAll('.cta-section'));

        foreach ($document->querySelectorAll('.info-box') as $box) {
            $title = $box->querySelector('h4');
            $title?->remove();
            HtmlNodeHelper::alert($box, HtmlNodeHelper::ALERT_NOTE, $title?->textContent);
        }
    }
}

$body = $htmlToMarkdown->convert($html, [$formerSiteRule]);
```

```markdown
> [!NOTE] Vos quick wins
> Un conseil.
```

What a caller reads before the text is written — a sentence to keep elsewhere, an image to find — it reads on the document: `parse()` gives it, `toMarkdown()` writes it out once read.

```php
$document = $htmlToMarkdown->parse($html);
$slogan = HtmlNodeHelper::text($document->querySelector('.slogan'));
$body = $htmlToMarkdown->toMarkdown($document, [$formerSiteRule]);
```

Rendering the alerts is the markdown renderer's business, not this package's.
