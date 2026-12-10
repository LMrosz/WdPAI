<?php

declare(strict_types=1);

namespace Tests\Service;

use App\Service\SiteContent;
use PHPUnit\Framework\TestCase;

final class SiteContentTest extends TestCase
{
    private function content(): SiteContent
    {
        return new SiteContent([
            'site' => ['name' => 'Corvo Bianco'],
            'home' => ['title' => 'Witamy w {site.name}', 'stats' => [['value' => '12 ha']]],
            'greeting' => 'Cześć, {name}!',
        ]);
    }

    public function testNestedKeyIsReadWithDots(): void
    {
        $this->assertSame('Corvo Bianco', $this->content()->get('site.name'));
        $this->assertSame([['value' => '12 ha']], $this->content()->get('home.stats'));
    }

    public function testMissingKeyGivesNullFromGetAndKeyItselfFromText(): void
    {
        $this->assertNull($this->content()->get('home.nope'));
        $this->assertSame('home.nope', $this->content()->text('home.nope'));
    }

    public function testPlaceholdersComeFromCatalogAndFromReplacements(): void
    {
        $this->assertSame('Witamy w Corvo Bianco', $this->content()->text('home.title'));
        $this->assertSame('Cześć, Anna!', $this->content()->text('greeting', ['name' => 'Anna']));
    }

    public function testUnknownPlaceholderStaysVisible(): void
    {
        $this->assertSame('Cześć, {name}!', $this->content()->text('greeting'));
    }

    public function testMergeReplacesTextsAndKeepsMissingOnesFromBase(): void
    {
        $merged = SiteContent::merge(
            ['a' => ['x' => 'pl-x', 'y' => 'pl-y'], 'b' => 'pl-b'],
            ['a' => ['x' => 'en-x']],
        );

        $this->assertSame(['a' => ['x' => 'en-x', 'y' => 'pl-y'], 'b' => 'pl-b'], $merged);
    }

    public function testMergeReplacesListsAsAWhole(): void
    {
        $merged = SiteContent::merge(['steps' => ['jeden', 'dwa', 'trzy']], ['steps' => ['one', 'two']]);

        $this->assertSame(['one', 'two'], $merged['steps']);
    }

    public function testFromFileRejectsMissingFile(): void
    {
        $this->expectException(\RuntimeException::class);

        SiteContent::fromFile(__DIR__ . '/no-such-file.php');
    }
}
