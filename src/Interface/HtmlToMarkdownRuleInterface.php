<?php

namespace Wexample\SymfonyContent\Interface;

use Dom\HTMLDocument;

/**
 * What is particular to where an html comes from — a block of an editor, a
 * class of a theme —, turned into html HtmlToMarkdownService writes out: an
 * encart removed, a box made an alert, the address of an image replaced.
 * Applied to the whole document, in the order given, before it is written.
 *
 * HtmlNodeHelper holds the moves a rule makes.
 */
interface HtmlToMarkdownRuleInterface
{
    public function apply(HTMLDocument $document): void;
}
