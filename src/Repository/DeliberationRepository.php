<?php

namespace Pixel\TownHallDeliberationBundle\Repository;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\QueryBuilder;
use Pixel\TownHallDeliberationBundle\Entity\Deliberation;
use Sulu\Component\SmartContent\Orm\DataProviderRepositoryInterface;
use Sulu\Component\SmartContent\Orm\DataProviderRepositoryTrait;

class DeliberationRepository extends EntityRepository implements DataProviderRepositoryInterface
{
    use DataProviderRepositoryTrait;

    public function __construct(EntityManagerInterface $em)
    {
        parent::__construct($em, new ClassMetadata(Deliberation::class));
    }

    /**
     * Délibérations actives dont la date est comprise dans la période donnée, de la plus récente à la plus ancienne.
     * Sans période, toutes les délibérations actives sont concernées.
     *
     * @return Deliberation[]
     */
    public function findActiveByPeriod(?\DateTimeImmutable $from = null, ?\DateTimeImmutable $to = null, int $limit = 0, int $offset = 0): array
    {
        $queryBuilder = $this->createActiveByPeriodQueryBuilder($from, $to)
            ->addSelect("pdf")
            ->leftJoin("deliberation.pdf", "pdf")
            ->orderBy("deliberation.date", "DESC")
            ->addOrderBy("deliberation.title", "ASC");

        if ($limit > 0) {
            $queryBuilder
                ->setFirstResult($offset)
                ->setMaxResults($limit);
        }

        return $queryBuilder->getQuery()->getResult();
    }

    public function countActiveByPeriod(?\DateTimeImmutable $from = null, ?\DateTimeImmutable $to = null): int
    {
        return (int) $this->createActiveByPeriodQueryBuilder($from, $to)
            ->select("COUNT(deliberation.id)")
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Années la plus ancienne et la plus récente parmi les délibérations actives.
     *
     * @return array{min: int, max: int}|null
     */
    public function findYearBounds(): ?array
    {
        $bounds = $this->createQueryBuilder("deliberation")
            ->select("MIN(deliberation.date) AS minDate", "MAX(deliberation.date) AS maxDate")
            ->where("deliberation.isActive = :isActive")
            ->setParameter("isActive", true)
            ->getQuery()
            ->getSingleResult();

        if (! $bounds['minDate']) {
            return null;
        }

        return [
            'min' => (int) substr((string) $bounds['minDate'], 0, 4),
            'max' => (int) substr((string) $bounds['maxDate'], 0, 4),
        ];
    }

    /**
     * @param string $alias
     * @param string $locale
     */
    public function appendJoins(QueryBuilder $queryBuilder, $alias, $locale): void
    {
    }

    private function createActiveByPeriodQueryBuilder(?\DateTimeImmutable $from, ?\DateTimeImmutable $to): QueryBuilder
    {
        $queryBuilder = $this->createQueryBuilder("deliberation")
            ->where("deliberation.isActive = :isActive")
            ->setParameter("isActive", true);

        if ($from) {
            $queryBuilder
                ->andWhere("deliberation.date >= :from")
                ->setParameter("from", $from);
        }

        if ($to) {
            $queryBuilder
                ->andWhere("deliberation.date <= :to")
                ->setParameter("to", $to);
        }

        return $queryBuilder;
    }
}
