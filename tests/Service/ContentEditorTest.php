<?php

declare(strict_types=1);

namespace Tests\Service;

use App\Service\ContentEditor;
use PHPUnit\Framework\TestCase;
use Tests\Support\ContentFactory;

final class ContentEditorTest extends TestCase
{
    private ContentEditor $editor;

    protected function setUp(): void
    {
        $this->editor = new ContentEditor();
    }

    /** Formularz wypełniony tekstami domyślnymi przechodzi walidację i nie zawiera żadnych zmian. */
    public function testUnchangedDefaultsGiveNoChanges(): void
    {
        $defaults = ContentFactory::for('pl');
        [$values, $errors] = $this->editor->parse($this->editor->formValues($defaults));

        $this->assertSame([], $errors);
        $this->assertSame([], $this->editor->changes($values, $defaults));
    }

    public function testOnlyChangedFieldsAreReturned(): void
    {
        $defaults = ContentFactory::for('pl');
        $input = $this->editor->formValues($defaults);
        $input['home.title'] = 'Nowy tytuł';
        $input['about.features'] = "Dwór\n\n  Ogród  \n";

        [$values, $errors] = $this->editor->parse($input);

        $this->assertSame([], $errors);
        $this->assertSame(
            ['home.title' => 'Nowy tytuł', 'about.features' => ['Dwór', 'Ogród']],
            $this->editor->changes($values, $defaults),
        );
    }

    public function testPairsAreParsedFromLabelAndValue(): void
    {
        $input = $this->editor->formValues(ContentFactory::for('pl'));
        $input['home.stats'] = "Hektary | 20 ha\r\nRoczniki|7";

        [$values] = $this->editor->parse($input);

        $this->assertSame([['label' => 'Hektary', 'value' => '20 ha'], ['label' => 'Roczniki', 'value' => '7']], $values['home.stats']);
    }

    public function testPairWithoutSeparatorIsRejectedWithLineNumber(): void
    {
        $input = $this->editor->formValues(ContentFactory::for('pl'));
        $input['about.facts'] = "Położenie | Toussaint\nSam tekst bez wartości";

        [, $errors] = $this->editor->parse($input);

        $this->assertSame(['key' => 'admin_content.errors.pair_format', 'params' => ['line' => 2]], $errors['about.facts']);
    }

    public function testTooManyItemsAndTooLongItemAreRejected(): void
    {
        $input = $this->editor->formValues(ContentFactory::for('pl'));
        $input['about.features'] = implode("\n", array_fill(0, 11, 'Cecha'));
        $input['home.stats'] = 'Etykieta | ' . str_repeat('x', 61);

        [, $errors] = $this->editor->parse($input);

        $this->assertSame('admin_content.errors.too_many_items', $errors['about.features']['key']);
        $this->assertSame('admin_content.errors.item_too_long', $errors['home.stats']['key']);
    }

    public function testEmptyAndTooLongTextUseValidatorMessages(): void
    {
        $input = $this->editor->formValues(ContentFactory::for('pl'));
        $input['site.name'] = '   ';
        $input['home.title'] = str_repeat('a', 151);

        [, $errors] = $this->editor->parse($input);

        $this->assertSame('validation.required', $errors['site.name']['key']);
        $this->assertSame('validation.max_length', $errors['home.title']['key']);
    }

    public function testFieldNamesHaveNoDots(): void
    {
        foreach (array_keys(ContentEditor::FIELDS) as $key) {
            $this->assertStringNotContainsString('.', ContentEditor::fieldName($key));
        }
    }

    public function testEveryEditableKeyExistsInTheDefaultTextsAndHasLabelsInBothLanguages(): void
    {
        foreach (['pl', 'en'] as $locale) {
            $content = ContentFactory::for($locale);

            foreach (array_keys(ContentEditor::FIELDS) as $key) {
                $this->assertNotNull($content->get($key), $key);
                $this->assertNotNull($content->get('admin_content.fields.' . ContentEditor::fieldName($key)), $locale . ': ' . $key);
            }
        }
    }
}
