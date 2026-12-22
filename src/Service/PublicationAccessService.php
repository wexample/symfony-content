<?php

namespace Wexample\SymfonyContent\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Wexample\SymfonyContent\DependencyInjection\WexampleSymfonyContentExtension;
use Wexample\SymfonyContent\Interface\PublishableEntityInterface;

/**
 * Who reads a publishable entity: everybody once it is published, and before
 * that those who write it — the role named in configuration
 * (`publication.preview_role`). A page asks here rather than testing the date
 * itself, so that every page answers a draft the same way.
 */
class PublicationAccessService
{
    public function __construct(
        #[Autowire(param: WexampleSymfonyContentExtension::PARAMETER_PUBLICATION_PREVIEW_ROLE)]
        private readonly ?string $previewRole,
        // Without symfony/security-bundle nobody signs in: nobody previews.
        private readonly ?AuthorizationCheckerInterface $authorizationChecker = null,
    ) {
    }

    public function canView(PublishableEntityInterface $entity): bool
    {
        return $entity->isPublished() || $this->canPreview();
    }

    /** Whether the current visitor reads what is not published yet. */
    public function canPreview(): bool
    {
        return null !== $this->previewRole
            && null !== $this->authorizationChecker
            && $this->authorizationChecker->isGranted($this->previewRole);
    }

    /**
     * A draft does not exist for who may not read it: not found, never
     * forbidden — a refusal would tell that something waits at this address.
     *
     * @throws NotFoundHttpException
     */
    public function denyUnlessViewable(?PublishableEntityInterface $entity): void
    {
        if (null === $entity || ! $this->canView($entity)) {
            throw new NotFoundHttpException();
        }
    }
}
