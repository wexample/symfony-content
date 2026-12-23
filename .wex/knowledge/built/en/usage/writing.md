# Something written

An article, a journal entry, a note: whatever is a title over a body of text starts from `AbstractWritingEntity` — a title, a body in markdown, when it was written and when it was last changed. It maps no table of its own (`#[ORM\MappedSuperclass]`): its four columns — `title`, `body`, `date_created`, `date_modified` — are each child's, in the child's table.

```php
#[ORM\Entity(repositoryClass: JournalEntryRepository::class)]
#[ORM\Table(name: 'journal_entry')]
class JournalEntry extends AbstractWritingEntity
{
    // What this kind adds: what it is about, how it is filed.
    #[ORM\Column(length: 16, enumType: JournalEntryKind::class)]
    private JournalEntryKind $kind = JournalEntryKind::Thought;

    public function __construct(string $title)
    {
        parent::__construct();
        $this->setTitle($title);
    }
}
```

Its dates are its own. Written when it is made — Symfony's clock, which a test moves —, changed each time it is saved with a change (`#[ORM\PreUpdate]`). Neither is set by hand.

The body is markdown, rendered by the design system's `markdown_ds` filter. A kind that is published or read at an address of its own adds the traits for it, as any entity does: `PublishableEntityTrait` (see `usage/publication`), `SluggedEntityTrait` (see `usage/slugs`).

What belongs on the base is what every written thing has, and nothing more: an author, a summary, a cover are some kinds' and not others', and stay on them.
