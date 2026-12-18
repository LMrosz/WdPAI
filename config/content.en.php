<?php

declare(strict_types=1);

/*
 * English texts of the interface. The file mirrors the structure of config/content.php (Polish, the default
 * language): SiteContent loads the Polish catalog first and replaces every key that is present here, so a
 * missing key falls back to Polish instead of showing a bare key. Lists are replaced as a whole.
 * Data stored in the database (wine names, descriptions, tasting offers) stays in the language it was entered in.
 */
return [
    'site' => [
        'locale' => 'en',
        'tagline' => 'A winery in the Duchy of Toussaint',
    ],

    'nav' => [
        'label' => 'Main navigation',
        'menu' => 'Menu',
        'skip' => 'Skip to main content',
        'home' => 'Home',
        'wines' => 'Our wines',
        'tastings' => 'Tastings',
        'about' => 'About the winery',
        'login' => 'Log in',
        'account' => 'My account',
        'admin' => 'Users',
        'logout' => 'Log out',
    ],

    'theme' => [
        'toggle' => 'Theme',
        'mode_system' => 'system',
        'mode_light' => 'light',
        'mode_dark' => 'dark',
        'switch_to' => 'Change theme to',
    ],

    'home' => [
        'page_title' => '{site.name} — home',
        'eyebrow' => 'Toussaint • wine estate',
        'title' => 'Welcome to {site.name} — good wine, no rush',
        'intro' => 'An estate among the vineyards of Toussaint with its own cellar, fireside tastings '
            . 'and a view of the valley where even a witcher puts his sword down. '
            . 'Book a visit and try the wines of our vintages.',
        'cta' => 'Log in to book a tasting',
        'stats' => [
            ['value' => '12 ha', 'label' => 'Estate vineyards'],
            ['value' => '3 varieties', 'label' => 'Grapes in cultivation'],
            ['value' => '6 vintages', 'label' => 'Currently in the cellar'],
            ['value' => '4.8 / 5', 'label' => 'Guest rating'],
        ],
    ],

    'wines' => [
        'page_title' => 'Our wines — {site.name}',
        'eyebrow' => 'Limited cellar allocations',
        'title' => 'Our wines',
        'intro' => 'The bottles are made in small batches, numbered by hand and allocated to the guests '
            . 'of the estate. Below are the current vintages from the {site.name} cellar.',
        'price_label' => 'Price per bottle',
        'empty' => 'There are no wines on offer right now.',
        'empty_filtered' => 'There are no wines in this category right now.',
        'filter_label' => 'Filter wines by type',
        'search_label' => 'Search the catalog',
        'search_placeholder' => 'Name, grape or type of wine',
        'filters' => [
            'all' => 'All',
            'red' => 'Red',
            'white' => 'White',
            'rose' => 'Rosé',
            'sparkling' => 'Sparkling',
        ],
        'form' => [
            'create_page_title' => 'New wine — {site.name}',
            'edit_page_title' => 'Edit wine — {site.name}',
            'create_title' => 'Add a wine to the catalog',
            'edit_title' => 'Edit wine',
            'required_note' => 'Fields marked with an asterisk (*) are required.',
            'add_link' => 'Add wine',
            'edit_link' => 'Edit wine',
            'delete' => 'Delete wine',
            'delete_warning' => 'The wine will disappear from the catalog together with its list of dishes. This cannot be undone.',
            'delete_confirm' => 'Yes, delete the wine',
            'create' => 'Add wine',
            'save' => 'Save changes',
            'cancel' => 'Cancel and go back',
            'group_basics' => 'Basic details',
            'group_description' => 'Description',
            'group_tasting' => 'Tasting and serving',
            'group_pairings' => 'Food pairings',
            'group_photo' => 'Photo',
            'name' => 'Wine name',
            'category' => 'Category',
            'type' => 'Type',
            'type_hint' => 'E.g. Dry red.',
            'grape' => 'Grape',
            'vintage' => 'Vintage',
            'vintage_hint' => 'A year from 1900 to 2100; leave empty if the wine has no vintage.',
            'abv' => 'Alcohol content (%)',
            'abv_hint' => 'From 0 to 25, e.g. 13.5.',
            'price' => 'Price per bottle (PLN)',
            'price_hint' => 'E.g. 165 or 72.50.',
            'award' => 'Award',
            'notes' => 'Short description',
            'story' => 'About the wine',
            'aroma' => 'Aroma',
            'palate' => 'Palate',
            'finish' => 'Finish',
            'serving' => 'Serving temperature',
            'cellaring' => 'Cellaring',
            'pairings' => 'What to serve it with',
            'pairings_hint' => 'One dish per line.',
            'pairings_error' => 'Enter at most {max} dishes, each up to {length} characters.',
            'duplicate' => 'A wine with this name and vintage is already in the catalog.',
            'photo' => 'Bottle photo',
            'photo_hint' => 'A JPG or PNG file, up to {max} MB. Without a photo we show an illustration of a bottle.',
            'photo_current' => 'Current photo',
            'photo_remove' => 'Remove the photo (the bottle illustration comes back)',
            'photo_errors' => [
                'too_large' => 'The photo is too large. Choose a file up to {max} MB.',
                'invalid_type' => 'This is not a JPG or PNG photo. Choose another file.',
                'invalid_extension' => 'The file name must end in .jpg, .jpeg or .png and match its content.',
                'invalid_image' => 'The photo could not be read or its dimensions are too large. Choose another file.',
                'upload_failed' => 'The photo could not be uploaded. Please try again.',
            ],
        ],
        'detail' => [
            'page_title' => '{wine} — {site.name}',
            'breadcrumb_label' => 'Breadcrumb',
            'story_title' => 'About the wine',
            'tasting_title' => 'Tasting notes',
            'aroma' => 'Aroma',
            'palate' => 'Palate',
            'finish' => 'Finish',
            'pairings_title' => 'What to serve it with',
            'facts_title' => 'Wine card',
            'type' => 'Type',
            'grape' => 'Grape',
            'vintage' => 'Vintage',
            'abv' => 'Alcohol',
            'serving' => 'Serving temperature',
            'cellaring' => 'Cellaring',
            'related_title' => 'See also',
        ],
    ],

    'tastings' => [
        'page_title' => 'Tastings — {site.name}',
        'eyebrow' => 'A visit to the estate',
        'title' => 'Tastings',
        'intro' => 'Try wines straight from the {site.name} cellar. Every visit takes place in a small group, '
            . 'glass in hand, with a story about the winery.',
        'steps_title' => 'How it works',
        'steps' => [
            'Choose a type of tasting and a convenient date.',
            'Log in and book seats for your group.',
            'Come to the estate — the cellar master takes care of the rest.',
        ],
        'duration_label' => 'Duration',
        'group_label' => 'up to {count} people',
        'price_per_person' => '{price} / person',
        'wines_label' => 'In the tasting',
        'sessions_label' => 'Upcoming dates',
        'sessions_empty' => 'New dates will appear soon.',
        'seats_free' => 'Free seats: {free} of {total}',
        'seats_none' => 'No free seats',
        'cta_title' => 'Book a visit',
        'cta_text' => 'Booking requires a guest account. Log in to choose a date and the number of people.',
        'cta' => 'Log in to book a tasting',
    ],

    'about' => [
        'page_title' => 'About the winery — {site.name}',
        'eyebrow' => 'About the estate',
        'title' => 'About {site.name}',
        'intro' => '{site.name} is a wine estate in western Toussaint — '
            . 'a place where the calm of a vineyard meets history and a good table.',
        'history_title' => 'History',
        'history' => [
            'For years the estate fell into disrepair, until it came into the hands of Geralt of Rivia, who received it '
            . 'as a gift from Duchess Anna Henrietta together with the key and the title deed.',
            'The manor, the garden and the cellars were restored step by step. Today {site.name} combines '
            . 'the traditional winemaking of Toussaint with hospitality: tastings, dinners at a long table '
            . 'and stories about the people who lived here.',
        ],
        'facts_title' => 'At a glance',
        'facts' => [
            ['label' => 'Location', 'value' => 'Western Toussaint'],
            ['label' => 'Owner', 'value' => 'Geralt of Rivia'],
            ['label' => 'Steward', 'value' => 'Barnabas-Basil Foulty, majordomo'],
            ['label' => 'Flagship wine', 'value' => 'Sepremento (Carvanere grape)'],
        ],
        'estate_title' => 'The estate today',
        'estate_intro' => 'The restored estate has everything needed for a visit and for daily work:',
        'features' => [
            'A restored manor with a guest room for evening dinners',
            'A workshop with an anvil and a grinder, plus racks for weapons and armor',
            'A garden where rare herbs grow',
            'A stable for the horses of guests and hosts',
            'Cellars and a hidden workshop under the manor',
        ],
        'cta_title' => 'Visit us',
        'cta_wines' => 'See our wines',
        'cta_tastings' => 'See the tastings',
    ],

    'login' => [
        'page_title' => 'Log in — {site.name}',
        'title' => 'Log in to {site.name}',
        'intro' => 'Log in as a guest, cellar master or winery owner.',
        'legend' => 'Login details',
        'email' => 'E-mail address',
        'password' => 'Password',
        'submit' => 'Log in',
        // These three messages are shared by a new and an already registered address: the page does not reveal whether the account existed.
        'registered' => 'Registration received. If this is a new address, the account is ready and you can log in.',
        'mail_sent' => 'We have sent a message to the e-mail address you provided.',
        'mail_failed' => 'We could not send a message to the address you provided. If this is a new address, the account works anyway and you can log in.',
        'logged_out' => 'You have been logged out. See you at the winery!',
        'invalid_credentials' => 'Incorrect e-mail or password.',
        'account_blocked' => 'This account has been blocked by an administrator. Please contact the winery.',
        'too_many_attempts' => 'Too many failed login attempts. Try again in {minutes} min.',
        'no_account' => 'Don’t have an account?',
        'register_link' => 'Sign up',
        'back' => 'Back to the home page',
    ],

    'register' => [
        'page_title' => 'Sign up — {site.name}',
        'title' => 'Create an account at {site.name}',
        'intro' => 'A guest account lets you book tastings and come back to your favorite wines.',
        'legend' => 'Account details',
        'email' => 'E-mail address',
        'password' => 'Password',
        'password_hint' => 'At least {min} characters, including a letter, a digit and a special character.',
        'password_confirmation' => 'Repeat the password',
        'submit' => 'Create account',
        'too_many_attempts' => 'Too many sign-up attempts from this address. Try again in {minutes} min.',
        'have_account' => 'Already have an account?',
        'login_link' => 'Log in',
        'back' => 'Back to the home page',
    ],

    'mail' => [
        'signature' => 'See you at the winery, the {site.name} team',
        'welcome' => [
            'subject' => 'Welcome to {site.name}',
            'greeting' => 'Welcome, {name}!',
            'text' => 'Your account has been created. You can now book tastings and come back to your favorite wines.',
            'button' => 'See the tastings',
        ],
        // Sent to an address that already has an account when someone tries to register it again.
        'account_exists' => [
            'subject' => 'Registration attempt at {site.name}',
            'greeting' => 'Hello,',
            'text' => 'Someone tried to create an account at {site.name} with this e-mail address, but the account already exists. If it was you, simply log in to your account.',
            'ignore_hint' => 'If it was not you, ignore this message: nothing has changed and your password stays the same.',
            'button' => 'Log in',
        ],
        'reminder' => [
            'subject' => 'Reminder: {tasting}, {date}',
            'greeting' => 'Hi, {name}!',
            'text' => 'This is a reminder about the tasting “{tasting}”, which takes place on {date}. Seats booked: {seats}, total amount of the booking: {total}.',
            'cancel_hint' => 'If your plans have changed, cancel the booking in your account so that others can take the seats.',
            'button' => 'My bookings',
        ],
    ],

    'account' => [
        'page_title' => 'My account — {site.name}',
        'title' => 'My account',
        'intro' => 'The details of the logged-in account and the permissions your role gives you.',
        'data_title' => 'Account details',
        'email' => 'E-mail address',
        'name' => 'Name',
        'role' => 'Role',
        'since' => 'Account since',
        'permissions_title' => 'What you can do',
        'add_wine' => 'Add wine',
        'admin_panel' => 'Manage users',
    ],

    'roles' => [
        'GUEST' => 'Guest',
        'CELLAR_MASTER' => 'Cellar master',
        'ADMIN' => 'Administrator',
        'WINERY_OWNER' => 'Winery owner',
    ],

    'permissions' => [
        'base' => 'Browsing wines and tastings',
        'manage_wines' => 'Adding and editing wines',
        'delete_wines' => 'Removing wines from the catalog',
        'manage_users' => 'Blocking and deleting user accounts',
        'manage_admins' => 'Granting and revoking the administrator role and managing administrators',
    ],

    // The /admin/users panel. The rows of the list are built by public/js/users.js, so the whole section is sent to the
    // browser in the #js-messages block (layout) and the JavaScript code contains no texts.
    'admin' => [
        'page_title' => 'Users — {site.name}',
        'title' => 'Users',
        'intro' => 'Block an account so that the user cannot log in, or delete it permanently. The winery owner can also grant the administrator role.',
        'list_label' => 'List of accounts',
        'loading' => 'Loading users…',
        'no_javascript' => 'The users panel requires JavaScript to be enabled.',
        'empty' => 'There are no accounts yet.',
        'summary' => 'Number of accounts: {count}.',
        'error_load' => 'The list of users could not be loaded.',
        'error_network' => 'No connection to the server. Check your internet connection and try again.',
        'error_unknown' => 'Something went wrong. Please try again in a moment.',
        'retry' => 'Try again',
        'since' => 'Account since {date}',
        'you' => 'This is you',
        'blocked' => 'Blocked',
        'role_label' => 'Role of the account {email}',
        'block' => 'Block',
        'unblock' => 'Unblock',
        'delete' => 'Delete',
        'block_label' => 'Block the account {email}',
        'unblock_label' => 'Unblock the account {email}',
        'delete_label' => 'Delete the account {email}',
        'delete_question' => 'Delete the account {email} permanently? Its bookings will disappear with it.',
        'delete_confirm' => 'Yes, delete',
        'delete_cancel' => 'Cancel',
        'done_blocked' => 'The account {email} has been blocked.',
        'done_unblocked' => 'The account {email} has been unblocked.',
        'done_deleted' => 'The account {email} has been deleted.',
        'done_role' => 'The account {email} now has the role: {role}.',
    ],

    // Bookings on /tastings (public/js/reservations.js); the section is sent to the browser in #js-messages.
    'reservations' => [
        'seats_label' => 'Number of people',
        'book' => 'Book',
        'book_label' => 'Book the date {date}',
        'mine' => 'Your booking: {seats} pers., total {total}',
        'cancel' => 'Cancel booking',
        'cancel_label' => 'Cancel the booking for {date}',
        'cancel_question' => 'Cancel the booking for {date}? Someone else may take the freed seats right away.',
        'cancel_confirm' => 'Yes, cancel',
        'cancel_keep' => 'No, keep it',
        'invalid_seats' => 'Enter a number of people from 1 to {max}.',
        'done_booked' => 'Booking confirmed: {date}, number of people: {seats}, total {total}.',
        'done_cancelled' => 'The booking for {date} has been cancelled.',
        'error_load' => 'The dates could not be refreshed.',
        'error_network' => 'No connection to the server. Check your internet connection and try again.',
        'error_unknown' => 'Something went wrong. Please try again in a moment.',
    ],

    // API error messages (JSON): the key is the "reason" from the {"error": {...}} response.
    'api_errors' => [
        'bad_request' => 'The request is invalid.',
        'unauthorized' => 'Your session has expired or the account is blocked. Please log in again.',
        'forbidden' => 'Your role does not allow this action or the page has expired. Refresh it and try again.',
        'not_found' => 'There is no such address.',
        'user_not_found' => 'This account no longer exists. Refresh the list.',
        'invalid_body' => 'The data in the request is invalid.',
        'self_action' => 'You cannot do this with your own account.',
        'owner_protected' => 'The winery owner’s account is protected.',
        'admin_protected' => 'Only the winery owner manages administrator accounts.',
        'owner_only' => 'Only the winery owner grants roles.',
        'role_not_assignable' => 'This role cannot be granted.',
        'conflict' => 'This request conflicts with the current state. Refresh the page and try again.',
        'invalid_seats' => 'Enter a number of people from 1 to 12.',
        'session_not_found' => 'There is no such date.',
        'session_past' => 'This date has already passed.',
        'group_too_large' => 'The number of people exceeds the group limit for this tasting.',
        'not_enough_seats' => 'There are no longer that many free seats on this date. The dates have been refreshed.',
        'already_booked' => 'You already have a booking for this date.',
        'reservation_not_found' => 'There is no such booking.',
        'server_error' => 'An error occurred on our side. Please try again in a moment.',
    ],

    'lang' => [
        'label' => 'Language',
    ],

    'format' => [
        'date_time' => '{month} {day}, {year}, {time}',
        'months' => [
            1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April', 5 => 'May', 6 => 'June',
            7 => 'July', 8 => 'August', 9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
        ],
        'decimal_separator' => '.',
        'thousands_separator' => ',',
        // amount layout: {amount} number, {symbol} currency sign from the database, {code} ISO code; a currency-specific pattern wins
        'money' => [
            'default' => '{symbol}{amount}',
            'PLN' => 'PLN {amount}',
        ],
        'minutes' => '{count} min',
        'hours_one' => '{count} hour',
        'hours_few' => '{count} hours',
        'hours_many' => '{count} hours',
        'hours_fraction' => '{count} hours',
    ],

    // Price currency choice (header) and a note about the conversion; the rates live in the currencies table.
    'currency' => [
        'label' => 'Currency',
        'note' => 'Amounts in {code} are converted from Polish złoty at a demo rate: 1 {code} = PLN {rate}. A booking keeps the rate from the moment it is made.',
    ],

    'forms' => [
        'error_summary' => 'Correct the highlighted fields:',
        'show_password' => 'Show password',
    ],

    // Texts for JavaScript (public/js): the layout passes them in <script type="application/json">,
    // together with the "forms" and "validation" sections, so the JS code contains no texts.
    'js' => [
        'counter' => '{count} / {max} characters',
        'saving' => 'Saving…',
        'search_status' => 'Showing {shown} of {total} wines.',
        'search_empty' => 'No wine matches the search “{query}”.',
    ],

    'flash' => [
        'wine_created' => 'The wine has been added to the catalog.',
        'wine_updated' => 'The changes to the wine have been saved.',
        'wine_deleted' => 'The wine has been removed from the catalog.',
    ],

    'footer' => [
        'rights' => '© {year} {site.name}. All rights reserved.',
        'powered' => 'Powered by the {site.platform} platform.',
    ],

    'validation' => [
        'required' => 'This field is required.',
        'email' => 'Enter a valid e-mail address.',
        'min_length' => 'Enter at least {min} characters.',
        'max_length' => 'Enter at most {max} characters.',
        'matches' => 'The values in both fields must be the same.',
        'letter_and_digit' => 'Use at least one letter and one digit.',
        'special_character' => 'Add at least one special character, e.g. ! # ? or @.',
        'in_list' => 'Choose one of the available options.',
        'integer_between' => 'Enter a whole number from {min} to {max}.',
        'decimal_between' => 'Enter a number from {min} to {max}; separate the fractional part with a decimal point.',
        'max_bytes' => 'The text is too long (the limit is {max} bytes; accented characters take 2 each).',
    ],

    'errors' => [
        'bad_request' => [
            'page_title' => 'Invalid request — {site.name}',
            'title' => '400',
            'text' => 'We do not understand this request. Check the address and try again.',
            'back' => 'Back to the home page',
            // an extra first link, when we know where the user can return to a correct version of the page (key = path)
            'return' => [
                '/wines' => 'See all wines',
            ],
        ],
        'unauthorized' => [
            'page_title' => 'Login required — {site.name}',
            'title' => '401',
            'text' => 'This page is available only after logging in.',
            'back' => 'Log in',
        ],
        'forbidden' => [
            'page_title' => 'Access denied — {site.name}',
            'title' => '403',
            'text' => 'Your role does not allow this action or the form has expired. Go back to the home page and try again.',
            'back' => 'Back to the home page',
        ],
        'not_found' => [
            'page_title' => 'Page not found — {site.name}',
            'title' => '404',
            'text' => 'This page does not exist.',
            'back' => 'Back to the home page',
        ],
        'server_error' => [
            'page_title' => 'Something went wrong — {site.name}',
            'title' => '500',
            'text' => 'An error occurred on our side. Please try again in a moment.',
            'back' => 'Back to the home page',
        ],
    ],
];
