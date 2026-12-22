# Publication

What the public reads from a date on — an article, a project, a tool. One date says it all, and nothing else is stored:

| `datePublished` | State (`PublicationState`) | Read by |
|---|---|---|
| none | `Draft` | those who write it |
| to come | `Scheduled` | those who write it, until its hour |
| reached | `Published` | everybody |

The state is read from the date each time it is asked, against Symfony's clock: what is scheduled comes out at its hour with no task to run, and a test moves the clock (`ClockSensitiveTrait::mockTime()`) to see it happen.

## The entity

```php
#[ORM\Entity(repositoryClass: ArticleRepository::class)]
#[ORM\Index(columns: ['date_published'])]
class Article extends AbstractEntity implements PublishableEntityInterface
{
    use PublishableEntityTrait;
}
```

`PublishableEntityTrait` holds `datePublished` and reads the state from it: `getPublicationState()`, `isPublished()`, both taking the moment asked about (now if omitted). `publish()` brings it out now — what is already out keeps its date —, `unpublish()` makes it a draft again, `setDatePublished()` schedules it. The index is the entity's to declare: a trait has no say on its table.

## The repository

```php
class ArticleRepository extends AbstractRepository
{
    use PublishableRepositoryTrait;
}
```

`findPublished(limit, offset)` (the latest first), `countPublished()`, and `onlyPublished($builder, $alias)` adding the condition to any query — a list by section, a search.

## Who reads a draft

A page asks `PublicationAccessService` rather than testing the date itself, so that every page answers a draft the same way:

```php
public function show(string $slug, ArticleRepository $repository, PublicationAccessService $access): Response
{
    $article = $repository->findOneBy(['slug' => $slug]);
    $access->denyUnlessViewable($article);
    // …
}
```

A draft is **not found** for who may not read it, never forbidden: a refusal would tell that something waits at this address. `canView($entity)` and `canPreview()` answer without throwing — a list showing its drafts to the writers alone.

Those who read before the public hold the role named in configuration; null, nobody does:

```yaml
wexample_symfony_content:
  publication:
    preview_role: ROLE_ADMIN   # the default
```

## What it leaves out

- a date it stops being read at: no use met yet;
- the date it was last changed (« updated on… »): that is the content's, not its publication's;
- the screens — a marker of the state, a field choosing draft / now / a date —, which are the design system side's.
