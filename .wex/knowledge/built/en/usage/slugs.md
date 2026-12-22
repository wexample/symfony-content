# Addresses (slugs)

What is read at an address of its own — an article, a section, a person's page — holds a slug: the words of its title as a url holds them, `piloter-ou-subir`, unique among its kind.

## The entity

```php
#[ORM\Entity(repositoryClass: ArticleRepository::class)]
class Article extends AbstractEntity implements SluggedEntityInterface
{
    use SluggedEntityTrait;

    public function __construct(string $title, string $slug)
    {
        parent::__construct();
        $this->title = $title;
        $this->slug = $slug;
    }
}
```

The slug is given by whoever creates the entity, and stays when the title changes: an address already shared keeps leading where it led. Changing it is a decision of its own (`setSlug()`), which leaves the old address to redirect.

## The repository

```php
class ArticleRepository extends AbstractRepository implements SluggedRepositoryInterface
{
    use SluggedRepositoryTrait;
}
```

`findOneBySlug($slug)`, and `findSlugsStartingWith($base)`, which is what `SlugService` asks.

## Making one

```php
$slug = $slugService->createUniqueSlug($articleRepository, 'Piloter ou subir ?'); // piloter-ou-subir
$article = $articleRepository->saveNewArticle('Piloter ou subir ?', $slug);
```

`createSlug($text)` gives the words alone — lowercase, without accents, cut to 200 characters; `createUniqueSlug($repository, $text)` adds `-2`, `-3` for a namesake. It reads the database: two entities of the same title created in one batch are flushed in between, or they get the same slug.
