<?php
declare(strict_types=1);
namespace App\Tests\Unit;
use App\Entity\Edition;
use App\Service\PenaliteService;
use App\Exception\RegleMetierException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;

final class ValidationMetierTest extends TestCase
{
    public function testIsbn10NormaliseEtConvertiEnIsbn13(): void
    {
        $edition=(new Edition())->setIsbn('0-306-40615-2');
        self::assertSame('9780306406157',$edition->getIsbn());
        self::assertCount(0,Validation::createValidator()->validate($edition->getIsbn(),new \Symfony\Component\Validator\Constraints\Isbn()));
    }
    public function testCalculMonetaireSansFlottants(): void
    {
        self::assertSame(1250,PenaliteService::centimes('12,50'));
        self::assertSame(201,PenaliteService::centimes('2.01'));
        self::assertSame(0,PenaliteService::centimes('0'));
        $this->expectException(RegleMetierException::class);
        PenaliteService::centimes('-1');
    }
}
