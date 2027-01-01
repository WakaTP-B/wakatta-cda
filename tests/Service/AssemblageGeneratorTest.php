<?php

namespace App\Tests\Service;

use App\Entity\Hiragana;
use App\Entity\Vocabulary;
use App\Entity\VocabularyHiragana;
use App\Enum\DifficultyLevel;
use App\Repository\HiraganaGroupRepository;
use App\Repository\HiraganaRepository;
use App\Repository\VocabularyRepository;
use App\Service\AssemblageGenerator;
use Doctrine\Common\Collections\ArrayCollection;
use PHPUnit\Framework\TestCase;

class AssemblageGeneratorTest extends TestCase
{
    // En facile : romaji affiché, chaque hiragana une seule fois, aucun distracteur
    public function testFacile(): void
    {
        // Arrange
        $generator = $this->createGenerator($this->words(), []);

        // Act
        $grid = $generator->generateGrid(DifficultyLevel::FACILE);

        // Assert
        $this->assertNotNull($grid);
        $this->assertTrue($grid->showRomaji);
        $this->assertEqualsCanonicalizing([10, 20, 30, 40, 50], $this->ids($grid->tiles));
    }

    // En moyen : romaji caché, 4 distracteurs au hasard
    public function testMoyen(): void
    {
        // Arrange
        $generator = $this->createGenerator($this->words(), [61, 62, 63, 64]);

        // Act
        $grid = $generator->generateGrid(DifficultyLevel::MOYEN);

        // Assert
        $this->assertNotNull($grid);
        $this->assertFalse($grid->showRomaji);
        $this->assertEqualsCanonicalizing([10, 20, 30, 40, 50, 61, 62, 63, 64], $this->ids($grid->tiles));
    }

    // En difficile : 8 distracteurs qui ressemblent aux hiragana des mots
    public function testDifficile(): void
    {
        // Arrange
        $generator = $this->createGenerator($this->words(), []);

        // Act
        $grid = $generator->generateGrid(DifficultyLevel::DIFFICILE);

        // Assert
        $this->assertNotNull($grid);
        $this->assertEqualsCanonicalizing(
            [10, 20, 30, 40, 50, 71, 72, 73, 74, 75, 76, 77, 78],
            $this->ids($grid->tiles),
        );
    }

    // Avec moins de 5 mots, aucune grille n'est générée
    public function testPasAssezDeMots(): void
    {
        // Arrange
        $quatreMots = array_slice($this->words(), 0, 4);
        $generator = $this->createGenerator($quatreMots, []);

        // Act
        $grid = $generator->generateGrid(DifficultyLevel::FACILE);

        // Assert
        $this->assertNull($grid);
    }

    /**
     * Crée le générateur avec de faux repositories.
     *
     * @param Vocabulary[] $words
     * @param int[]        $idsDistracteurs
     */
    private function createGenerator(array $words, array $idsDistracteurs): AssemblageGenerator
    {
        $vocabularyRepository = $this->createStub(VocabularyRepository::class);
        $vocabularyRepository->method('findAllVocabularyByHiraganaLength')->willReturn($words);
        $vocabularyRepository->method('findVocabularyComposableFrom')->willReturn($words);

        // Distracteurs au hasard
        $hiraganaRepository = $this->createStub(HiraganaRepository::class);
        $hiraganaRepository->method('findRandomExcluding')
            ->willReturn(array_map($this->hiragana(...), $idsDistracteurs));

        // Distracteurs ressemblants : ids 71 à 78, plus le 10 qui fait partie des mots
        $groupRepository = $this->createStub(HiraganaGroupRepository::class);
        $groupRepository->method('findVisuallySimilar')
            ->willReturn(array_map($this->hiragana(...), [10, 71, 72, 73, 74, 75, 76, 77, 78]));

        return new AssemblageGenerator($vocabularyRepository, $hiraganaRepository, $groupRepository);
    }

    /**
     * Crée 5 mots qui partagent des hiragana.
     *
     * @return Vocabulary[]
     */
    private function words(): array
    {
        return [
            $this->word(1, [10, 20]),
            $this->word(2, [10, 30]),
            $this->word(3, [20, 30]),
            $this->word(4, [30, 40]),
            $this->word(5, [40, 50]),
        ];
    }

    /**
     * Crée un faux mot avec son id et les ids de ses hiragana.
     *
     * @param int[] $hiraganaIds
     */
    private function word(int $id, array $hiraganaIds): Vocabulary
    {
        $parts = array_map(
            fn (int $hiraganaId) => (new VocabularyHiragana())->setHiragana($this->hiragana($hiraganaId)),
            $hiraganaIds,
        );

        $word = $this->createStub(Vocabulary::class);
        $word->method('getId')->willReturn($id);
        $word->method('getVocabularyHiraganas')->willReturn(new ArrayCollection($parts));

        return $word;
    }

    // Crée un faux hiragana avec l'id donné
    private function hiragana(int $id): Hiragana
    {
        $hiragana = $this->createStub(Hiragana::class);
        $hiragana->method('getId')->willReturn($id);

        return $hiragana;
    }

    /**
     * Récupère les ids d'une liste de hiragana.
     *
     * @param Hiragana[] $hiraganas
     *
     * @return array<int|null>
     */
    private function ids(array $hiraganas): array
    {
        return array_map(fn (Hiragana $h) => $h->getId(), $hiraganas);
    }
}
