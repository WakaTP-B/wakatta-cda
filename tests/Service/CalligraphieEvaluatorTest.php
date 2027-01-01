<?php

namespace App\Tests\Service;

use App\Entity\Activity;
use App\Entity\User;
use App\Repository\ActivityRepository;
use App\Service\CalligraphieEvaluator;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CalligraphieEvaluatorTest extends TestCase
{
    // Chaque résultat donne l'XP prévus par le barème
    #[DataProvider('bareme')]
    public function testBareme(string $resultat, int $xpAttendu): void
    {
        // Arrange
        $activityRepository = $this->createStub(ActivityRepository::class);
        $activityRepository->method('findOneBy')->willReturn(new Activity());
        $evaluator = new CalligraphieEvaluator(
            $this->createStub(EntityManagerInterface::class),
            $activityRepository,
        );

        // Act
        $xp = $evaluator->evaluate(new User(), $resultat);

        // Assert
        $this->assertSame($xpAttendu, $xp);
    }

    /** @return array<string, array{string, int}> */
    public static function bareme(): array
    {
        return [
            'rate' => ['rate', 0],
            'moyen' => ['moyen', 2],
            'reussi' => ['reussi', 4],
            'resultat inconnu' => ['triche', 0],
        ];
    }
}
