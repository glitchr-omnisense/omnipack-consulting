<?php

namespace Base\Consulting\Tests;

use Base\Admin\AdminBundle;
use Base\Database\Repository\Repositories;
use Base\Testing\PackageKernel;
use Base\Testing\WithoutPackages;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

/**
 * omnipack/consulting 3.0 requires no Doctrine package: Doctrine's namespaces made absent from the process
 * (Base\Testing\WithoutPackages), the bundle on the core alone and omnibridge/eloquent on SQLite
 * (Base\Testing\PackageKernel). Its entities are discovered, omnibridge:schema:create makes their tables, an offering
 * is written and read back through its repository, and the quote request's form lists it (SelectType, no EntityType).
 */
final class WithoutDoctrineTest extends TestCase
{
    /**
     * @runInSeparateProcess
     *
     * @preserveGlobalState disabled
     */
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testTheBundleRunsWithoutDoctrine(): void
    {
        if (!class_exists(PackageKernel::class) || !class_exists('Omnibridge\\Eloquent\\Omnibase\\EloquentPersistence') || !\extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('Needs omnisense/omnibase 7.2, omnibridge/eloquent and pdo_sqlite.');
        }
        ini_set('memory_limit', '1G');
        WithoutPackages::install(WithoutPackages::DOCTRINE);
        self::assertFalse(class_exists(\Doctrine\ORM\EntityManager::class));

        $kernel = new PackageKernel([AdminBundle::class, \Base\Consulting\ConsultingBundle::class], ['consulting' => ['recipient' => 'contact@example.org']], name: 'consulting-without-doctrine');
        $kernel->clean();
        ob_start(); // omnibase's cache warmers say what they warm
        try {
            $kernel->createSchema();
        } finally {
            ob_end_clean();
        }
        $container = $kernel->getContainer();
        self::assertSame('eloquent', $container->getParameter('base.persistence'));
        $pdo = $container->get('omnibridge.eloquent.connection')->getPdo();
        $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table'")->fetchAll(\PDO::FETCH_COLUMN);
        $unitOfWork = $container->get(\Base\Contract\UnitOfWork::class);
        $repositories = $container->get(Repositories::class);
        foreach (['consulting_offering', 'consulting_quote_request'] as $table) {
            self::assertContains($table, $tables, $table.' made by omnibridge:schema:create');
        }

        $offering = new \Base\Consulting\Entity\Offering('Teachers\' workshop');
        $offering->setSlug('workshop');
        $hidden = new \Base\Consulting\Entity\Offering('Not quotable');
        $hidden->setSlug('hidden');
        $hidden->setQuotable(false);
        $unitOfWork->persist($offering);
        $unitOfWork->persist($hidden);
        $unitOfWork->flush();
        $unitOfWork->clear();
        $read = $repositories->of(\Base\Consulting\Entity\Offering::class)->findOneBy(['slug' => 'workshop']);
        self::assertSame('Teachers\' workshop', $read?->getTitle());

        // The form's guard keeps its traces in the session: a request with one, as a page has.
        $request = \Symfony\Component\HttpFoundation\Request::create('/devis');
        $request->setSession(new \Symfony\Component\HttpFoundation\Session\Session(new \Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage()));
        $container->get('test.service_container')->get('request_stack')->push($request);
        $form = $container->get('test.service_container')->get('form.factory')->create(\Base\Consulting\Form\Type\QuoteRequestType::class, null, ['csrf_protection' => false]);
        // SelectType's view lists the records it found as label => identifier.
        $labels = array_keys($form->get('offering')->createView()->vars['choices'] ?? []);
        self::assertSame(\Base\Field\Type\SelectType::class, $form->get('offering')->getConfig()->getType()->getInnerType()::class);
        self::assertContains('Teachers\' workshop', array_values($labels), 'the quotable offering is listed');
        self::assertNotContains('Not quotable', array_values($labels));

        self::assertSame([], array_values(array_filter(get_declared_classes(), static fn (string $class): bool => str_starts_with($class, 'Doctrine\\ORM\\') || str_starts_with($class, 'Symfony\\Bridge\\Doctrine\\'))));
        $kernel->shutdown();
        $kernel->clean();
    }
}
