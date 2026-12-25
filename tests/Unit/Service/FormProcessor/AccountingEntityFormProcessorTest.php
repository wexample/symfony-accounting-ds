<?php

declare(strict_types=1);

namespace Wexample\SymfonyAccountingDs\Tests\Unit\Service\FormProcessor;

use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Wexample\SymfonyAccounting\Entity\Ledger;
use Wexample\SymfonyAccounting\Enum\LedgerPermission;
use Wexample\SymfonyAccountingDs\Service\FormProcessor\LedgerSettingsFormProcessor;
use Wexample\SymfonyAccountingDs\Service\FormProcessor\PartyFormProcessor;

/**
 * The forms of the books save for whoever holds the permission over the
 * ledger, and for nobody else — whatever address the submission came by.
 */
class AccountingEntityFormProcessorTest extends TestCase
{
    public function testTheSettingsOfALedgerOneDoesNotAdministerAreNotFound(): void
    {
        $ledger = $this->createStub(Ledger::class);
        $asked = [];
        $processor = $this->refusing(LedgerSettingsFormProcessor::class, $asked);

        try {
            // The form factory would fail first if the form were built before the check.
            $processor->handleSubmissionWithData(Request::create('/', 'POST'), $ledger);
            $this->fail('The ledger of another was let through.');
        } catch (NotFoundHttpException) {
        }

        $this->assertSame([[LedgerPermission::ADMINISTER->value, $ledger]], $asked);
    }

    public function testAnothersLedgerIsRefusedToACallMadeInCodeToo(): void
    {
        $ledger = $this->createStub(Ledger::class);
        $asked = [];
        $processor = $this->refusing(PartyFormProcessor::class, $asked);

        $this->expectException(NotFoundHttpException::class);

        $processor->submitValues($ledger, ['name' => 'Mallory']);
    }

    /**
     * @template T of LedgerSettingsFormProcessor|PartyFormProcessor
     *
     * @param class-string<T>                   $class
     * @param list<array{string, object}>       $asked what the voter was asked, in order
     *
     * @return T
     */
    private function refusing(string $class, array &$asked): object
    {
        $formFactory = $this->createMock(FormFactoryInterface::class);
        $formFactory->expects($this->never())->method($this->anything());
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->never())->method('flush');

        $checker = $this->createStub(AuthorizationCheckerInterface::class);
        $checker->method('isGranted')->willReturnCallback(function (mixed $attribute, mixed $subject) use (&$asked): bool {
            $asked[] = [$attribute, $subject];

            return false;
        });

        $processor = new $class($formFactory, new RequestStack(), $this->createStub(UrlGeneratorInterface::class));
        $processor->setEntityManager($entityManager);
        $processor->setAuthorizationChecker($checker);

        return $processor;
    }
}
