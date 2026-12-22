<?php

namespace Wexample\SymfonyContent\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Wexample\SymfonyContent\Service\PublicationAccessService;
use Wexample\SymfonyContent\Tests\Fixtures\App\Entity\Post;

class PublicationAccessServiceTest extends TestCase
{
    public function testEverybodyReadsWhatIsPublished(): void
    {
        $service = new PublicationAccessService('ROLE_ADMIN', $this->checker(granted: []));

        $this->assertTrue($service->canView((new Post('Out'))->publish()));
    }

    public function testADraftIsNotFoundForAVisitor(): void
    {
        $service = new PublicationAccessService('ROLE_ADMIN', $this->checker(granted: []));
        $draft = new Post('Draft');

        $this->assertFalse($service->canView($draft));
        $this->expectException(NotFoundHttpException::class);
        $service->denyUnlessViewable($draft);
    }

    public function testThePreviewRoleReadsADraft(): void
    {
        $service = new PublicationAccessService('ROLE_EDITOR', $this->checker(granted: ['ROLE_EDITOR']));
        $draft = new Post('Draft');

        $this->assertTrue($service->canView($draft));
        $service->denyUnlessViewable($draft);
    }

    public function testAnotherRoleDoesNot(): void
    {
        $service = new PublicationAccessService('ROLE_EDITOR', $this->checker(granted: ['ROLE_USER']));

        $this->assertFalse($service->canView(new Post('Draft')));
    }

    public function testWithoutAPreviewRoleNobodyPreviews(): void
    {
        $service = new PublicationAccessService(null, $this->checker(granted: ['ROLE_ADMIN']));

        $this->assertFalse($service->canPreview());
    }

    public function testWithoutSecurityNobodyPreviews(): void
    {
        $service = new PublicationAccessService('ROLE_ADMIN');

        $this->assertFalse($service->canView(new Post('Draft')));
        $this->assertTrue($service->canView((new Post('Out'))->publish()));
    }

    public function testWhatDoesNotExistIsNotFoundEither(): void
    {
        $this->expectException(NotFoundHttpException::class);

        (new PublicationAccessService('ROLE_ADMIN'))->denyUnlessViewable(null);
    }

    /**
     * @param string[] $granted
     */
    private function checker(array $granted): AuthorizationCheckerInterface
    {
        $checker = $this->createStub(AuthorizationCheckerInterface::class);
        $checker->method('isGranted')->willReturnCallback(
            static fn (mixed $attribute): bool => in_array($attribute, $granted, true)
        );

        return $checker;
    }
}
