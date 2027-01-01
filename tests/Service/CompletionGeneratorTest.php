<?php

namespace App\Tests\Service;

use App\Entity\Hiragana;
use App\Entity\Vocabulary;
use App\Entity\VocabularyHiragana;
use App\Enum\DifficultyLevel;
use App\Repository\HiraganaGroupRepository;
use App\Repository\HiraganaRepository;
use App\Repository\VocabularyRepository;
use App\Service\CompletionGenerator;
use PHPUnit\Framework\TestCase;

class CompletionGeneratorTest extends TestCase
{
    // En facile : romaji affiché, hiragana du mot dans l'ordre, 4 distracteurs au hasard
    public function testFacile(): void
    {
        // Arrange
        $generator = $this->createGenerator($this->word());

        // Act
        $question = $generator->generateQuestion(DifficultyLevel::FACILE);

        // Assert
        $this->assertNotNull($question);
        $this->assertTrue($question->showRomaji);
        $this->assertSame([10, 20], $this->ids($question->blanks));
        $this->assertEqualsCanonicalizing([10, 20, 31, 32, 33, 34], $this->ids($question->choices));
    }

    // En difficile : romaji caché, 4 distracteurs
    public function testDifficile(): void
    {
        // Arrange
        $generator = $this->createGenerator($this->word());

        // Act
        $question = $generator->generateQuestion(DifficultyLevel::DIFFICILE);

        // Assert
        $this->assertNotNull($question);
        $this->assertFalse($question->showRomaji);
        $this->assertEqualsCanonicalizing([10, 20, 41, 42, 43, 44], $this->ids($question->choices));
    }

    // Sans mot disponible, aucune question n'est générée
    public function testAucunMot(): void
    {
        // Arrange
        $generator = $this->createGenerator(null);

        // Act
        $question = $generator->generateQuestion(DifficultyLevel::FACILE);

        // Assert
        $this->assertNull($question);
    }

    // Crée le générateur avec de faux repositories
    private function createGenerator(?Vocabulary $motTire): CompletionGenerator
    {
        $vocabularyRepository = $this->createStub(VocabularyRepository::class);
        $vocabularyRepository->method('findVocabularyByDifficulty')->willReturn($motTire);

        // Distracteurs au hasard : id 31 à 34
        $hiraganaRepository = $this->createStub(HiraganaRepository::class);
        $hiraganaRepository->method('findRandomExcluding')
            ->willReturn(array_map($this->hiragana(...), [31, 32, 33, 34]));

        // Distracteurs ressemblants : ids 41 à 44, plus le 20 qui fait partie du mot
        $groupRepository = $this->createStub(HiraganaGroupRepository::class);
        $groupRepository->method('findVisuallySimilar')
            ->willReturn(array_map($this->hiragana(...), [20, 41, 42, 43, 44]));

        return new CompletionGenerator($vocabularyRepository, $hiraganaRepository, $groupRepository);
    }

    // Crée le mot ねこ (ids 10 et 20), avec ses parties ajoutées dans le désordre
    private function word(): Vocabulary
    {
        $word = (new Vocabulary())->setHiragana('ねこ');
        $word->addVocabularyHiragana((new VocabularyHiragana())->setHiragana($this->hiragana(20))->setPosition(2));
        $word->addVocabularyHiragana((new VocabularyHiragana())->setHiragana($this->hiragana(10))->setPosition(1));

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
