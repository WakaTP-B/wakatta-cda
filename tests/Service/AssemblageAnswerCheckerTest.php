<?php

namespace App\Tests\Service;

use App\Entity\Activity;
use App\Entity\Difficulty;
use App\Entity\Hiragana;
use App\Entity\Session;
use App\Entity\User;
use App\Entity\Vocabulary;
use App\Entity\XpRule;
use App\Enum\DifficultyLevel;
use App\Repository\ActivityLogRepository;
use App\Repository\ActivityRepository;
use App\Repository\DifficultyRepository;
use App\Repository\HiraganaRepository;
use App\Repository\VocabularyRepository;
use App\Repository\XpRuleRepository;
use App\Service\AssemblageAnswerChecker;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

class AssemblageAnswerCheckerTest extends TestCase
{
    public function testUnNouveauMotRapporteLesXp(): void
    {
        // Arrange
        $vocabulary = (new Vocabulary())->setHiragana('ねこ');
        $checker = $this->createChecker($vocabulary, 0);

        // Act
        $result = $checker->checkAnswer(new User(), [10, 20], DifficultyLevel::FACILE, new Session());

        // Assert
        $this->assertSame('success', $result['result']);
        $this->assertSame(5, $result['xpAmount']);
        $this->assertSame($vocabulary, $result['vocabulary']);
    }

    public function testUnMotInconnuEstRefuse(): void
    {
        // Arrange
        $checker = $this->createChecker(null, 0);

        // Act
        $result = $checker->checkAnswer(new User(), [10, 20], DifficultyLevel::FACILE, new Session());

        // Assert
        $this->assertSame('failure', $result['result']);
        $this->assertSame(0, $result['xpAmount']);
        $this->assertNull($result['vocabulary']);
    }

    public function testUnMotDejaTrouveNeRapporteRien(): void
    {
        // Arrange
        $vocabulary = (new Vocabulary())->setHiragana('ねこ');
        $checker = $this->createChecker($vocabulary, 1);

        // Act
        $result = $checker->checkAnswer(new User(), [10, 20], DifficultyLevel::FACILE, new Session());

        // Assert
        $this->assertSame('already_found', $result['result']);
        $this->assertSame(0, $result['xpAmount']);
    }

    private function createChecker(?Vocabulary $motTrouve, int $nbDejaTrouve): AssemblageAnswerChecker
    {
        $activityRepository = $this->createStub(ActivityRepository::class);
        $activityRepository->method('findOneBy')->willReturn(new Activity());

        $difficultyRepository = $this->createStub(DifficultyRepository::class);
        $difficultyRepository->method('findOneBy')->willReturn(new Difficulty());

        $xpRuleRepository = $this->createStub(XpRuleRepository::class);
        $xpRuleRepository->method('findByActivityAndDifficulty')
            ->willReturn((new XpRule())->setXpSuccess(5)->setXpFailure(0));

        $vocabularyRepository = $this->createStub(VocabularyRepository::class);
        $vocabularyRepository->method('findVocabularyByHiraganaString')->willReturn($motTrouve);

        $hiraganaRepository = $this->createStub(HiraganaRepository::class);
        $hiraganaRepository->method('findByIdsPreservingOrder')->willReturn([
            (new Hiragana())->setCharacter('ね'),
            (new Hiragana())->setCharacter('こ'),
        ]);

        $activityLogRepository = $this->createStub(ActivityLogRepository::class);
        $activityLogRepository->method('countSuccessForVocabularyInSession')->willReturn($nbDejaTrouve);

        return new AssemblageAnswerChecker(
            $this->createStub(EntityManagerInterface::class),
            $activityRepository,
            $difficultyRepository,
            $xpRuleRepository,
            $vocabularyRepository,
            $hiraganaRepository,
            $activityLogRepository,
        );
    }
}
