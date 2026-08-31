<?php

declare(strict_types=1);

namespace Pixel\TownHallDeliberationBundle\Reference;

use Pixel\TownHallDeliberationBundle\Entity\Deliberation;
use Pixel\TownHallDeliberationBundle\Repository\DeliberationRepository;
use Sulu\Bundle\ReferenceBundle\Application\Refresh\ReferenceRefresherInterface;
use Sulu\Component\Webspace\Manager\WebspaceManagerInterface;

class DeliberationReferenceRefresher implements ReferenceRefresherInterface
{
    public function __construct(
        private DeliberationReferenceProvider $deliberationReferenceProvider,
        private DeliberationRepository $deliberationRepository,
        private WebspaceManagerInterface $webspaceManager,
        private string $suluContext,
    ) {
    }

    public static function getResourceKey(): string
    {
        return Deliberation::RESOURCE_KEY;
    }

    public function refresh(): \Generator
    {
        $locales = $this->webspaceManager->getAllLocales();
        $deliberations = $this->deliberationRepository->findAll();

        foreach ($deliberations as $deliberation) {
            foreach ($locales as $locale) {
                $this->deliberationReferenceProvider->updateReferences($deliberation, $locale, $this->suluContext);
            }

            yield $deliberation;
        }
    }
}
