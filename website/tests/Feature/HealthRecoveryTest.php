<?php

namespace Tests\Feature;

use App\Support\SitemapUrlPolicy;
use Tests\TestCase;

class HealthRecoveryTest extends TestCase
{
    public function test_only_exact_canonical_catalogue_query_values_are_indexed(): void
    {
        config(['blog.categories'=>['hosting'=>[]]]);
        foreach (['','en/','tr/','fr/','ar/','ru/','az/'] as $prefix) {
            self::assertTrue(SitemapUrlPolicy::allowsQuery('/'.$prefix.'blog','cat=hosting'));
            self::assertTrue(SitemapUrlPolicy::allowsQuery('/'.$prefix.'ai/models','type=chat'));
            foreach (['cat=unknown','cat[]=hosting','cat=hosting&page=2','cat=hosting&cat=hosting'] as $q) {
                self::assertFalse(SitemapUrlPolicy::allowsQuery('/'.$prefix.'blog',$q));
            }
        }
        self::assertFalse(SitemapUrlPolicy::allowsQuery('/de/blog','cat=hosting'));
        self::assertFalse(SitemapUrlPolicy::allowsQuery('/az/account','cat=hosting'));
    }
}
