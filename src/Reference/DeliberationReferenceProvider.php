<?php

declare(strict_types=1);

namespace Pixel\TownHallDeliberationBundle\Reference;

use Pixel\TownHallDeliberationBundle\Entity\Deliberation;
use Sulu\Bundle\MediaBundle\Entity\MediaInterface;
use Sulu\Bundle\ReferenceBundle\Application\Collector\ReferenceCollector;
use Sulu\Bundle\ReferenceBundle\Domain\Repository\ReferenceRepositoryInterface;

class DeliberationReferenceProvider
{
    public function __construct(
        private ReferenceRepositoryInterface $referenceRepository,
    ) {
    }

    public function updateReferences(Deliberation $deliberation, string $locale, string $context): void
    {
        $referenceCollector = new ReferenceCollector(
            $this->referenceRepository,
            Deliberation::RESOURCE_KEY,
            (string) $deliberation->getId(),
            $locale,
            mb_substr((string) $deliberation->getTitle(), 0, 191),
            $context,
            [
                'id' => (string) $deliberation->getId(),
            ],
        );

        if ($pdf = $deliberation->getPdf()) {
            $referenceCollector->addReference(
                MediaInterface::RESOURCE_KEY,
                (string) $pdf->getId(),
                'pdf',
            );
        }

        $referenceCollector->persistReferences();
        $this->referenceRepository->flush();
    }
}
