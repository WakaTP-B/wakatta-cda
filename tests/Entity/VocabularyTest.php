<?php

namespace App\Tests\Entity;

use App\Entity\Hiragana;
use App\Entity\Vocabulary;
use App\Entity\VocabularyHiragana;
use PHPUnit\Framework\TestCase;

class VocabularyTest extends TestCase
{
    public function testLeMotEstReconstitueDansLOrdreDesPositions(): void
    {
        $vocabulary = (new Vocabulary())->setHiragana('ねこ');

        // Parts ajoutées volontairement dans le désordre
        $vocabulary->addVocabularyHiragana($this->part('こ', 2));
        $vocabulary->addVocabularyHiragana($this->part('ね', 1));

        $this->assertSame('ねこ', $vocabulary->getHiraganaFromParts());
    }

    private function part(string $character, int $position): VocabularyHiragana
    {
        $hiragana = (new Hiragana())->setCharacter($character);

        return (new VocabularyHiragana())
            ->setHiragana($hiragana)
            ->setPosition($position);
    }
}
