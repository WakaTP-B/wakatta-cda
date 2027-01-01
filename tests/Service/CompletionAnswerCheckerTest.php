<?php

namespace App\Tests\Service;

use App\Entity\Activity;
use App\Entity\Difficulty;
use App\Entity\Hiragana;
use App\Entity\Session;
use App\Entity\User;
use App\Entity\Vocabulary;
use App\Entity\VocabularyHiragana;
use App\Entity\XpRule;
use App\Enum\DifficultyLevel;
use App\Repository\ActivityRepository;
use App\Repository\DifficultyRepository;
use App\Repository\XpRuleRepository;
use App\Service\CompletionAnswerChecker;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

class CompletionAnswerCheckerTest extends TestCase
{
    private CompletionAnswerChecker $checker;
    private Vocabulary $vocabulary;

    protected function setUp(): void
    {
        $activityRepository = $this->createStub(ActivityRepository::class);
        $activityRepository->method('findOneBy')->willReturn(new Activity());

        $difficultyRepository = $this->createStub(DifficultyRepository::class);
        $difficultyRepository->method('findOneBy')->willReturn(new Difficulty());

        $xpRuleRepository = $this->createStub(XpRuleRepository::class);
        $xpRuleRepository->method('findByActivityAndDifficulty')
            ->willReturn((new XpRule())->setXpSuccess(5)->setXpFailure(0));

        $this->checker = new CompletionAnswerChecker(
            $this->createStub(EntityManagerInterface::class),
            $activityRepository,
            $difficultyRepository,
            $xpRuleRepository,
        );

        // ねこ : ね -> id:10, こ -> id:20
        $this->vocabulary = (new Vocabulary())->setHiragana('ねこ')->setRomaji('neko');
        $this->vocabulary->addVocabularyHiragana($this->part(10, 1));
        $this->vocabulary->addVocabularyHiragana($this->part(20, 2));
    }

    public function testLaBonneSequenceRapporteLesXp(): void
    {
        // Act
        $result = $this->checker->checkAnswer(
            new User(), $this->vocabulary, DifficultyLevel::FACILE, [10, 20], new Session(),
        );

        // Assert
        $this->assertTrue($result['isCorrect']);
        $this->assertSame(5, $result['xpAmount']);
    }

    public function testLesBonsHiraganasDansLeMauvaisOrdreSontRefuses(): void
    {
        // Act
        $result = $this->checker->checkAnswer(
            new User(), $this->vocabulary, DifficultyLevel::FACILE, [20, 10], new Session(),
        );

        // Assert
        $this->assertFalse($result['isCorrect']);
        $this->assertSame(0, $result['xpAmount']);
        $this->assertSame('ねこ', $result['correctWord']);
    }

    private function part(int $hiraganaId, int $position): VocabularyHiragana
    {
        $hiragana = $this->createStub(Hiragana::class);
        $hiragana->method('getId')->willReturn($hiraganaId);

        return (new VocabularyHiragana())
            ->setHiragana($hiragana)
            ->setPosition($position);
    }
}
