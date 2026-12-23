<?php

namespace Wexample\SymfonyContent\Tests\Unit;

use Dom\HTMLDocument;
use PHPUnit\Framework\TestCase;
use Wexample\SymfonyContent\Helper\HtmlNodeHelper;
use Wexample\SymfonyContent\Interface\HtmlToMarkdownRuleInterface;
use Wexample\SymfonyContent\Service\HtmlToMarkdownService;

class HtmlToMarkdownServiceTest extends TestCase
{
    private function convert(
        string $html,
        HtmlToMarkdownRuleInterface ...$rules
    ): string {
        return (new HtmlToMarkdownService())->convert($html, $rules);
    }

    public function testTheTextAndItsEmphasisComeThrough(): void
    {
        $this->assertSame(
            "## Piloter ou subir ?\n\nUn texte **fort** et *nuancé*, ~~barré~~, `du code`.",
            $this->convert('<h2>Piloter <strong>ou</strong> subir ?</h2><p>Un texte <strong>fort</strong> et <em>nuancé</em>, <del>barré</del>, <code>du code</code>.</p>')
        );
    }

    public function testEmphasisKeepsItsSpacesOutsideAndIsNotDoubled(): void
    {
        $this->assertSame(
            'Avant **le gras** après, **❓ Une question**',
            $this->convert('<p>Avant<strong> le gras </strong>après, <strong><strong>❓</strong> Une question</strong></p>')
        );
    }

    public function testTheCommentsOfAnEditorAndWhatIsHiddenAreDropped(): void
    {
        $this->assertSame(
            'Visible',
            $this->convert('<!-- wp:paragraph --><p>Visible</p><!-- /wp:paragraph --><div aria-hidden="true">Spacer</div><script>alert(1)</script><p hidden>Hidden</p>')
        );
    }

    public function testLayoutIsReadForWhatItHolds(): void
    {
        $this->assertSame(
            "Gauche\n\nDroite",
            $this->convert('<div class="columns"><div class="column"><p>Gauche</p></div><section><p>Droite</p></section></div>')
        );
    }

    public function testLinksAndImages(): void
    {
        $this->assertSame(
            "[Le site](https://example.com \"Titre\") <https://example.com>, ancre\n\n![Un graphique](/media/1 \"Source : enquête\")",
            $this->convert('<p><a href="https://example.com" title="Titre">Le site</a> <a href="https://example.com">https://example.com</a>, <a href="#top">ancre</a></p><figure><img src="/media/1" alt="Un graphique"><figcaption>Source : enquête</figcaption></figure>')
        );
    }

    public function testTheSpacesOfALinkStayOutsideIt(): void
    {
        $this->assertSame('par [un espace](https://example.com) avec', $this->convert('<p>par<a href="https://example.com"> un espace </a>avec</p>'));
        $this->assertSame("par\u{A0}[un espace](https://example.com)", $this->convert('<p>par<a href="https://example.com">&nbsp;un espace</a></p>'));
    }

    public function testAnAddressHoldingASpaceIsBracketed(): void
    {
        $this->assertSame('[Fichier](<https://example.com/a file.pdf>)', $this->convert('<p><a href="https://example.com/a file.pdf">Fichier</a></p>'));
    }

    public function testListsNestAndKeepTheirNumbers(): void
    {
        $this->assertSame(
            "- Un\n  - Un point un\n- Deux\\\n  suite\n\n3. Trois\n4. Quatre",
            $this->convert('<ul><li>Un<ul><li>Un point un</li></ul></li><li>Deux<br>suite</li></ul><ol start="3"><li>Trois</li><li><p>Quatre</p></li></ol>')
        );
    }

    public function testQuotesAndCode(): void
    {
        $this->assertSame(
            "> Une citation\n>\n> sur deux paragraphes\n\n````php\necho '```';\n````",
            $this->convert("<blockquote><p>Une citation</p><p>sur deux paragraphes</p></blockquote><pre><code class=\"language-php\">echo '```';</code></pre>")
        );
    }

    public function testATableComesOutAPipeTable(): void
    {
        $this->assertSame(
            "| Action | Gain |\n| --- | --- |\n| Cache | 1 \\| 2 s |\n| WebP |  |",
            $this->convert('<table><thead><tr><th>Action</th><th>Gain</th></tr></thead><tbody><tr><td>Cache</td><td>1 | 2 s</td></tr><tr><td>WebP</td></tr></tbody></table>')
        );
    }

    public function testAQuestionAndItsAnswer(): void
    {
        $this->assertSame(
            "**Est-ce possible ?**\n\nOui.",
            $this->convert('<details><summary><strong>Est-ce possible ?</strong></summary><p>Oui.</p></details>')
        );
    }

    public function testWhatMarkdownWouldReadAsMarkupStaysText(): void
    {
        $this->assertSame(
            "Un \\*astérisque\\*, \\_souligné\\_, snake_case, \\<balise> et 2 < 3, \\&nbsp; R&D\n\n\\# pas un titre\n\n2024\\. Une année",
            $this->convert('<p>Un *astérisque*, _souligné_, snake_case, &lt;balise&gt; et 2 &lt; 3, &amp;nbsp; R&amp;D</p><p># pas un titre</p><p>2024. Une année</p>')
        );
    }

    public function testTheRulesOfTheCallerApplyFirst(): void
    {
        $rule = new class () implements HtmlToMarkdownRuleInterface {
            public function apply(HTMLDocument $document): void
            {
                HtmlNodeHelper::remove($document->querySelectorAll('.cta'));

                foreach ($document->querySelectorAll('.info-box') as $box) {
                    $title = $box->querySelector('h4');
                    $text = HtmlNodeHelper::text($title);
                    $title->remove();
                    HtmlNodeHelper::alert($box, HtmlNodeHelper::ALERT_NOTE, $text);
                }

                foreach ($document->querySelectorAll('span.highlight') as $span) {
                    HtmlNodeHelper::rename($span, 'em');
                }
            }
        };

        $this->assertSame(
            "> [!NOTE] Vos quick wins\n> Un *conseil*.\n>\n> - Un outil",
            $this->convert('<section class="cta">Prenez RDV</section><div class="info-box"><h4>Vos quick wins</h4><p>Un <span class="highlight">conseil</span>.</p><ul><li>Un outil</li></ul></div>', $rule)
        );
    }

    public function testTheDocumentIsReadBeforeItIsWritten(): void
    {
        $service = new HtmlToMarkdownService();
        $document = $service->parse('<div class="slogan"><h3>Une accroche</h3></div><p>Le texte</p>');
        $slogan = $document->querySelector('.slogan');

        $this->assertSame('Une accroche', HtmlNodeHelper::text($slogan));
        HtmlNodeHelper::unwrap($slogan);
        $this->assertSame("### Une accroche\n\nLe texte", $service->toMarkdown($document));
    }
}
