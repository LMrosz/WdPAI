<?php

declare(strict_types=1);

namespace App\Controller;

use App\Database;
use App\Model\Permission;
use App\Repository\PostgresSiteTextRepository;
use App\Repository\SiteTextRepositoryInterface;
use App\Service\ContentEditor;
use App\Service\Locale;
use App\Service\SiteContent;

/**
 * Edycja tekstów serwisu w panelu administratora: nazwa winnicy, strona główna, „O winnicy” i stopka.
 * Formularz pracuje na wersji w języku interfejsu (jak formularz wina); angielską zmienia się po przełączeniu
 * języka. Do bazy trafiają tylko teksty różne od domyślnych z config/content*.php (ContentEditor::changes()).
 * Każda akcja wymaga uprawnienia ManageContent (bez sesji 401, inna rola 403), a zapisy tokenu CSRF.
 */
final class ContentController extends AppController
{
    private ?SiteTextRepositoryInterface $texts;

    private readonly ContentEditor $editor;

    /** Repozytorium można podać z zewnątrz (testy); bez niego powstaje przy pierwszym zapisie. */
    public function __construct(?SiteTextRepositoryInterface $texts = null)
    {
        $this->texts = $texts;
        $this->editor = new ContentEditor();
    }

    /** GET /admin/content – formularz wypełniony aktualnymi tekstami w języku interfejsu. */
    public function edit(): void
    {
        $this->requirePermission(Permission::ManageContent);

        $this->renderForm($this->editor->formValues(SiteContent::current()), []);
    }

    /** POST /admin/content – zapis zmian; błędy wracają do formularza (422), sukces kończy się przekierowaniem. */
    public function update(): void
    {
        $user = $this->requirePermission(Permission::ManageContent);
        $this->requireValidCsrf();

        $input = [];

        foreach (array_keys(ContentEditor::FIELDS) as $key) {
            $input[$key] = $this->postString(ContentEditor::fieldName($key));
        }

        [$values, $errors] = $this->editor->parse($input);

        if ($errors !== []) {
            http_response_code(422);
            $this->renderForm($input, $this->messages($errors));

            return;
        }

        $locale = Locale::current();
        $this->texts()->replaceLocale($locale, $this->editor->changes($values, SiteContent::defaults($locale)), $user->id);

        $this->flash('flash.content_saved');
        $this->redirect('/admin/content');
    }

    /** POST /admin/content/reset – przywraca teksty domyślne w języku interfejsu. */
    public function reset(): void
    {
        $user = $this->requirePermission(Permission::ManageContent);
        $this->requireValidCsrf();

        $this->texts()->replaceLocale(Locale::current(), [], $user->id);

        $this->flash('flash.content_reset');
        $this->redirect('/admin/content');
    }

    /**
     * Błędy z ContentEditor jako komunikaty z treści, pod nazwami pól formularza.
     *
     * @param array<string, array{key: string, params: array<string, scalar>}> $errors
     * @return array<string, string>
     */
    private function messages(array $errors): array
    {
        $messages = [];

        foreach ($errors as $key => $error) {
            $messages[ContentEditor::fieldName($key)] = $this->text($error['key'], $error['params']);
        }

        return $messages;
    }

    /**
     * @param array<string, string> $values klucz tekstu => wartość pola
     * @param array<string, string> $errors nazwa pola => komunikat
     */
    private function renderForm(array $values, array $errors): void
    {
        $sections = [];

        foreach (ContentEditor::FIELDS as $key => $field) {
            $sections[$field['section']][] = [
                'key' => $key,
                'type' => $field['type'],
                'items' => $field['items'] ?? null,
                'rules' => ContentEditor::rules($key),
                'value' => $values[$key] ?? '',
            ];
        }

        $this->render('admin-content', [
            'pageTitle' => $this->text('admin_content.page_title'),
            'activePage' => 'content',
            'sections' => $sections,
            'errors' => $errors,
            'lastChange' => $this->lastChange(),
        ], true);
    }

    /** @return array{at: \DateTimeImmutable, by: string|null}|null */
    private function lastChange(): ?array
    {
        try {
            return $this->texts()->lastChange(Locale::current());
        } catch (\Throwable $exception) {
            error_log('Content history unavailable: ' . $exception->getMessage());

            return null;
        }
    }

    private function texts(): SiteTextRepositoryInterface
    {
        return $this->texts ??= new PostgresSiteTextRepository(Database::shared());
    }
}
