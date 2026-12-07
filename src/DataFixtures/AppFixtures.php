<?php

namespace App\DataFixtures;

use App\Entity\Merchant;
use App\Entity\Product;
use App\Entity\Stock;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    public const MERCHANT_A_KEY = 'merchant-a-demo-key-001';
    public const MERCHANT_B_KEY = 'merchant-b-demo-key-002';

    public function load(ObjectManager $manager): void
    {
        $merchantA = new Merchant('Acme Retail', self::MERCHANT_A_KEY);
        $merchantB = new Merchant('Beta Supplies', self::MERCHANT_B_KEY);

        $manager->persist($merchantA);
        $manager->persist($merchantB);

        $tea = new Product($merchantA, 'SKU-TEA-001', 'Earl Grey Tea', '12.50', '10.00');
        $coffee = new Product($merchantA, 'SKU-COF-001', 'Arabica Coffee', '18.00', '15.50');
        $manager->persist($tea);
        $manager->persist($coffee);
        $manager->persist(new Stock($tea, 'DXB-01', 40));
        $manager->persist(new Stock($tea, 'AUH-01', 10));
        $manager->persist(new Stock($coffee, 'DXB-01', 25));

        $bolts = new Product($merchantB, 'SKU-BLT-100', 'Steel Bolts Pack', '5.00', '4.25');
        $manager->persist($bolts);
        $manager->persist(new Stock($bolts, 'DXB-02', 500));

        $manager->flush();
    }
}
