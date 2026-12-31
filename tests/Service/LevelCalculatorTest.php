<?php

namespace App\Tests\Service;

use App\Entity\LevelSettings;
use App\Repository\LevelSettingsRepository;
use App\Service\LevelCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class LevelCalculatorTest extends TestCase
{
    private LevelCalculator $calculator;

    protected function setUp(): void
    {
        $settings = (new LevelSettings())->setBaseXp(100)->setIncrement(50);
        $repository = $this->createStub(LevelSettingsRepository::class);
        $repository->method('findOneBy')->willReturn($settings);

        $this->calculator = new LevelCalculator($repository);
    }

    #[DataProvider('paliersDeNiveau')]
    public function testLeNiveauDependDeLXp(int $xp, int $niveauAttendu): void
    {
        // Act
        $level = $this->calculator->calculLevel($xp);

        // Assert
        $this->assertSame($niveauAttendu, $level);
    }

    /** @return array<string, array{int, int}> */
    public static function paliersDeNiveau(): array
    {
        return [
            'debut du jeu' => [0, 1],
            'juste avant le niveau 2' => [99, 1],
            'pile au niveau 2' => [100, 2],
            'juste avant le niveau 3' => [249, 2],
            'pile au niveau 3' => [250, 3],
        ];
    }

    public function testLaProgressionDansLeNiveau(): void
    {
        // Act
        $progress = $this->calculator->calculProgress(175);

        // Assert
        $this->assertSame([
            'level' => 2,
            'xpTotal' => 175,
            'xpCurrentLevel' => 75,
            'xpNextLevel' => 150,
            'percent' => 50,
        ], $progress);
    }
}
