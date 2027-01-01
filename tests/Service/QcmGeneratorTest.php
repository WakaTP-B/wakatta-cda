<?php

namespace App\Tests\Service;

use App\Entity\Vocabulary;
use App\Enum\DifficultyLevel;
use App\Repository\VocabularyRepository;
use App\Service\QcmGenerator;
use PHPUnit\Framework\TestCase;

class QcmGeneratorTest extends TestCase
{
    // En facile, les choix sont en français
    public function testChoixFacile(): void
    {
        // Arrange
        $generator = $this->createGenerator($this->word('ねこ', 'chat'));

        // Act
        $question = $generator->generateQuestion(DifficultyLevel::FACILE);

        // Assert
        $this->assertNotNull($question);
        $this->assertSame('chat', $question->correctAnswer);
        $this->assertEqualsCanonicalizing(['chat', 'chien', 'oiseau', 'poisson'], $question->choices);
    }

    // En moyen, les choix sont en hiragana
    public function testChoixMoyen(): void
    {
        // Arrange
        $generator = $this->createGenerator($this->word('ねこ', 'chat'));

        // Act
        $question = $generator->generateQuestion(DifficultyLevel::MOYEN);

        // Assert
        $this->assertNotNull($question);
        $this->assertSame('ねこ', $question->correctAnswer);
        $this->assertEqualsCanonicalizing(['ねこ', 'いぬ', 'とり', 'さかな'], $question->choices);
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

    // Crée le générateur avec un faux repository qui renvoie le mot donné et 3 mauvais choix
    private function createGenerator(?Vocabulary $motTire): QcmGenerator
    {
        $repository = $this->createStub(VocabularyRepository::class);
        $repository->method('findVocabularyByDifficulty')->willReturn($motTire);
        $repository->method('findDistractors')->willReturn([
            $this->word('いぬ', 'chien'),
            $this->word('とり', 'oiseau'),
            $this->word('さかな', 'poisson'),
        ]);

        return new QcmGenerator($repository);
    }

    // Crée un mot de vocabulaire
    private function word(string $hiragana, string $french): Vocabulary
    {
        return (new Vocabulary())->setHiragana($hiragana)->setFrench($french);
    }
}
