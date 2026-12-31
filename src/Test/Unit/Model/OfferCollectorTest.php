<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerGroupPricePreview\Test\Unit\Model;

use FeWeDev\Base\Variables;
use Infrangible\CustomerGroupPricePreview\Model\Offer;
use Infrangible\CustomerGroupPricePreview\Model\OfferCollector;
use Infrangible\CustomerGroupPricePreview\Model\OfferFactory;
use Infrangible\CustomerGroupPricePreview\Model\Preview;
use Infrangible\CustomerGroupPricePreview\Model\ResourceModel\Previews;
use Magento\Framework\DataObject;
use Magento\Framework\DataObjectFactory;
use Magento\Framework\Event\ManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * Tests collecting the offers of the admin and of other modules.
 */
class OfferCollectorTest extends TestCase
{
    /**
     * The offers of the admin come first and replace the same ones of other modules. Invalid data is left out.
     *
     * @return void
     */
    public function testOffers(): void
    {
        $offerCollector = $this->getOfferCollector(
            [new Offer(2, 20, 'Own text')],
            [
                ['customer_group_id' => '2', 'product_id' => '20'],
                ['customer_group_id' => 3, 'product_id' => null, 'text' => ' Text ', 'visitor_group_ids' => ['1']],
                ['product_id' => 30],
                'invalid'
            ],
            ['rule', 5]
        );

        $this->assertEquals(
            [new Offer(2, 20, 'Own text'), new Offer(3, null, 'Text', [1])],
            $offerCollector->getOffers(1)
        );
        $this->assertSame([Preview::CACHE_TAG, 'rule'], $offerCollector->getCacheTags(1));
    }

    /**
     * Without other modules, there are only the offers of the admin.
     *
     * @return void
     */
    public function testWithoutOtherModules(): void
    {
        $offerCollector = $this->getOfferCollector([new Offer(2, 20)], [], []);

        $this->assertEquals([new Offer(2, 20)], $offerCollector->getOffers(1));
        $this->assertSame([Preview::CACHE_TAG], $offerCollector->getCacheTags(1));
    }

    /**
     * Returns the collector with the offers of the admin and an observer that adds data. The event is dispatched once.
     *
     * @param Offer[] $adminOffers
     * @param array $offers
     * @param array $cacheTags
     *
     * @phpstan-param array<int, mixed> $offers
     * @phpstan-param array<int, mixed> $cacheTags
     *
     * @return OfferCollector
     */
    private function getOfferCollector(array $adminOffers, array $offers, array $cacheTags): OfferCollector
    {
        $previews = $this->createStub(Previews::class);
        $previews->method('getOffers')->willReturn($adminOffers);

        $result = new DataObject();

        $dataObjectFactory = $this->createStub(DataObjectFactory::class);
        $dataObjectFactory->method('create')->willReturn($result);

        $eventManager = $this->createMock(ManagerInterface::class);
        $eventManager->expects($this->once())->method('dispatch')->willReturnCallback(
            static function () use ($result, $offers, $cacheTags): void {
                $result->setData('offers', $offers);
                $result->setData('cache_tags', $cacheTags);
            }
        );

        $offerFactory = $this->createStub(OfferFactory::class);
        $offerFactory->method('create')->willReturnCallback(static fn (array $data): Offer => new Offer(...$data));

        return new OfferCollector($previews, $eventManager, $dataObjectFactory, $offerFactory, new Variables());
    }
}
