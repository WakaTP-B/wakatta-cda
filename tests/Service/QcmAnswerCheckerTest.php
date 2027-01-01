<?php

namespace App\Tests\Service;

use App\Entity\Activity;
use App\Entity\Difficulty;
use App\Entity\Session;
use App\Entity\User;
use App\Entity\Vocabulary;
use App\Entity\XpRule;
use App\Enum\DifficultyLevel;
use App\Repository\ActivityRepository;
use App\Repository\DifficultyRepository;
use App\Repository\XpRuleRepository;
use App\Service\QcmAnswerChecker;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

class QcmAnswerCheckerTest extends TestCase
{
    private QcmAnswerChecker $checker;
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

        $this->checker = new QcmAnswerChecker(
            $this->createStub(EntityManagerInterface::class),
            $activityRepository,
            $difficultyRepository,
            $xpRuleRepository,
        );

        $this->vocabulary = (new Vocabulary())
            ->setHiragana('ねこ')
            ->setRomaji('neko')
            ->setFrench('chat');
    }

    public function testUneBonneReponseRapporteDeLXp(): void
    {
        // Act
        $result = $this->checker->checkAnswer(
            new User(),
            $this->vocabulary,
            DifficultyLevel::FACILE,
            'chat',
            new Session(),
        );

        // Assert
        $this->assertTrue($result['isCorrect']);
        $this->assertSame(5, $result['xpAmount']);
    }

    public function testUneMauvaiseReponseNeRapporteRien(): void
    {
        // Act
        $result = $this->checker->checkAnswer(
            new User(),
            $this->vocabulary,
            DifficultyLevel::FACILE,
            'chien',
            new Session(),
        );

        // Assert
        $this->assertFalse($result['isCorrect']);
        $this->assertSame(0, $result['xpAmount']);
        $this->assertSame('chat', $result['correctAnswer']);
    }

    public function testEnMoyenLaReponseAttendueEstEnHiragana(): void
    {
        // Act
        $result = $this->checker->checkAnswer(
            new User(),
            $this->vocabulary,
            DifficultyLevel::MOYEN,
            'ねこ',
            new Session(),
        );

        // Assert
        $this->assertTrue($result['isCorrect']);
        $this->assertSame('ねこ', $result['correctAnswer']);
    }
}
