<?php

declare(strict_types=1);

namespace App\Model;

/** Uprawnienie do akcji w aplikacji; które role je mają, mówi Role::permissions(). */
enum Permission: string
{
    /** Dodawanie nowych win i edycja istniejących. */
    case ManageWines = 'manage_wines';

    /** Usuwanie win z katalogu (nieodwracalne, więc tylko dla administratorów). */
    case DeleteWines = 'delete_wines';

    /** Panel kont: lista użytkowników, blokowanie, usuwanie i nadawanie ról (poza własnym kontem). */
    case ManageUsers = 'manage_users';

    /** Edycja tekstów serwisu w panelu (/admin/content): nazwa winnicy, strona główna, „O winnicy”, stopka. */
    case ManageContent = 'manage_content';
}
