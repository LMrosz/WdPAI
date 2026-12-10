-- Laboratorium 14: treści w bazie w wielu językach.
-- Tabele tłumaczeń przechowują wersje językowe nazw i opisów win oraz degustacji. Wiersze w tabelach wines
-- i tastings są wersją podstawową (polską); kolumna tłumaczenia równa NULL oznacza „użyj wersji podstawowej”,
-- więc brak tłumaczenia pojedynczego pola nigdy nie zostawia pustego miejsca na stronie.
-- Kolumna users.locale zapamiętuje język konta, dzięki czemu zadanie CRON wysyła przypomnienia w języku klienta.

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS locale VARCHAR(5) NOT NULL DEFAULT 'pl';

ALTER TABLE users
    DROP CONSTRAINT IF EXISTS users_locale_check;
ALTER TABLE users
    ADD CONSTRAINT users_locale_check CHECK (locale ~ '^[a-z]{2}$');

CREATE TABLE IF NOT EXISTS wine_translations (
    wine_id   BIGINT       NOT NULL,
    locale    VARCHAR(5)   NOT NULL,
    name      VARCHAR(150) NULL,
    type      VARCHAR(60)  NULL,
    grape     VARCHAR(80)  NULL,
    award     VARCHAR(100) NULL,
    notes     TEXT         NULL,
    story     TEXT         NULL,
    aroma     TEXT         NULL,
    palate    TEXT         NULL,
    finish    TEXT         NULL,
    serving   VARCHAR(150) NULL,
    cellaring VARCHAR(200) NULL,
    -- potrawy w kolejności wyświetlania; NULL oznacza „użyj potraw z tabeli wine_pairings”
    pairings  VARCHAR(150)[] NULL,
    CONSTRAINT wine_translations_pkey        PRIMARY KEY (wine_id, locale),
    CONSTRAINT wine_translations_wine_fkey   FOREIGN KEY (wine_id) REFERENCES wines (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT wine_translations_locale_check CHECK (locale ~ '^[a-z]{2}$')
);

CREATE TABLE IF NOT EXISTS tasting_translations (
    tasting_id  BIGINT      NOT NULL,
    locale      VARCHAR(5)  NOT NULL,
    name        VARCHAR(100) NULL,
    badge       VARCHAR(40)  NULL,
    description TEXT         NULL,
    CONSTRAINT tasting_translations_pkey          PRIMARY KEY (tasting_id, locale),
    CONSTRAINT tasting_translations_tasting_fkey  FOREIGN KEY (tasting_id) REFERENCES tastings (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT tasting_translations_locale_check  CHECK (locale ~ '^[a-z]{2}$')
);

-- Angielskie wersje win demonstracyjnych
INSERT INTO wine_translations
    (wine_id, locale, name, type, award, notes, story, aroma, palate, finish, serving, cellaring, pairings)
VALUES
((SELECT id FROM wines WHERE name = 'Sepremento'), 'en', NULL, 'Dry red', 'The estate''s flagship wine',
 'A traditional wine tied directly to the Corvo Bianco estate. Made from the carvanere grape, with distinct notes of blackberries, cherries, plums and cinnamon.',
 'Sepremento is the wine that bears the name of the estate and reaches the cellar in small, hand-numbered batches. Carvanere, a rare grape of Toussaint, gives it depth and character, while long ageing in oak barrels lends a round, velvety structure.',
 'Ripe blackberries, cherry and plum with a touch of cinnamon.',
 'Juicy and full, with soft tannins and a note of warming spice.',
 'Long and warm, with a taste of dark fruit.',
 '16–18 °C, best after half an hour in a decanter',
 'Ages well for 8–10 years from the vintage.',
 ARRAY['Game and roast lamb', 'Mature hard cheeses', 'Braised meats in wine sauce']),
((SELECT id FROM wines WHERE name = 'Biały Wilk'), 'en', 'White Wolf', 'Dry white', NULL,
 'White Wolf. A fresh, crisp wine with a clean, dry finish.',
 'White Wolf is a wine for any time of day: fresh, crisp and clean. It is made from fruit picked early in the morning, and fermentation at a low temperature keeps its light, fruity character.',
 'Green apple, citrus and white flowers.',
 'Crisp and dry, with lively acidity and a mineral backdrop.',
 'Clean and refreshing, with a citrus note.',
 '8–10 °C',
 'Best young, within 2–3 years of the vintage.',
 ARRAY['Fish and seafood', 'Goat cheese salads', 'Light chicken dishes']),
((SELECT id FROM wines WHERE name = 'Rzeźnik z Blaviken'), 'en', 'Butcher of Blaviken', 'Dry red', NULL,
 'Butcher of Blaviken. A strong, dark wine with a decisive, dry character.',
 'Butcher of Blaviken is a dark, decisive wine for those who like a distinct character. Long maceration gives it an intense color and a powerful structure.',
 'Blackcurrant, leather and smoke, with a hint of pepper.',
 'Full and strong, with pronounced tannins and a dry character.',
 'Long, slightly peppery.',
 '17–19 °C',
 'Matures for 5–7 years from the vintage.',
 ARRAY['Grilled beef', 'Game', 'Mature cheeses']),
((SELECT id FROM wines WHERE name = 'Geralt z Rivii'), 'en', 'Geralt of Rivia', 'Dry red', NULL,
 'Geralt of Rivia. A mature red wine with a deep flavor and a long aftertaste.',
 'Geralt of Rivia is a mature red wine with a deep flavor. It ages for a long time, so it is balanced, and its aftertaste lingers long after the last sip.',
 'Cherry, dried plum, vanilla and oak notes.',
 'Deep and smooth, with well-integrated tannins.',
 'Very long, with notes of vanilla and spice.',
 '16–18 °C',
 'Matures for 6–8 years from the vintage.',
 ARRAY['Roast beef', 'Mushroom dishes', 'Long-aged cheeses']),
((SELECT id FROM wines WHERE name = 'Reserve Chardonnay'), 'en', NULL, 'Dry white', 'Gold medal',
 'Warm brioche, flint and lemon zest, with the salty purity of limestone soil.',
 'The grapes for Reserve Chardonnay grow on the limestone slopes of the vineyard. Part of the wine matures in barrels, which gives it a creamy texture while keeping its acidity and minerality.',
 'Warm brioche, flint and lemon zest.',
 'Creamy yet fresh, with a salty minerality.',
 'Long, clean, citrusy.',
 '10–12 °C',
 'Ages well for 4–6 years.',
 ARRAY['Lobster and scallops', 'Chicken in cream sauce', 'Soft brie-style cheeses']),
((SELECT id FROM wines WHERE name = 'Grand Cru Pinot Noir'), 'en', NULL, 'Dry red', '97 points',
 'Wild black cherry, truffle and a velvety finish after ageing in an oak barrel.',
 'Grand Cru Pinot Noir is made from the best grapes from the oldest vines. It matures in an oak barrel, which gives it a velvety finish and elegant complexity.',
 'Wild black cherry, truffle and forest floor.',
 'Silky and elegant, with delicate tannins.',
 'Long and velvety, with a touch of oak.',
 '15–17 °C',
 'Matures for 8–12 years from the vintage.',
 ARRAY['Duck with cherry sauce', 'Truffle risotto', 'Roasted mushrooms']),
((SELECT id FROM wines WHERE name = 'Late Harvest Riesling'), 'en', NULL, 'Sweet white', '94 points',
 'Candied bergamot, acacia honey and saffron, balanced by crystalline acidity.',
 'Late Harvest Riesling is made from fruit picked late, when it is very ripe and sweet. High acidity balances the sweetness, so the wine stays light.',
 'Candied bergamot, acacia honey and saffron.',
 'Sweet yet crisp, with crystalline acidity.',
 'Long and honeyed.',
 '6–8 °C',
 'Can age for 10 years or more.',
 ARRAY['Foie gras', 'Fruit tarts', 'Blue cheeses']),
((SELECT id FROM wines WHERE name = 'Rosé de Toussaint'), 'en', NULL, 'Dry rosé', NULL,
 'Strawberry, grapefruit and fresh herbs; a light wine for a warm afternoon in the garden.',
 'Rosé de Toussaint is a light wine for a warm afternoon in the garden. Brief contact of the must with the skins gives it a delicate pink color and a fresh character.',
 'Strawberry, grapefruit and fresh herbs.',
 'Light, crisp and dry.',
 'Short, fruity and clean.',
 '8–10 °C',
 'Best within 2 years of the vintage.',
 ARRAY['Seafood salads', 'Grilled vegetables', 'Light appetizers']),
((SELECT id FROM wines WHERE name = 'Cuvée Brut'), 'en', NULL, 'Sparkling brut', 'Silver medal',
 'Fine bubbles, green apple and a crisp bread crust from long ageing.',
 'Cuvée Brut rests on its lees for a long time, which gives it fine, lasting bubbles and the taste of freshly baked bread. It suits festive occasions well.',
 'Green apple, bread crust and notes of almond.',
 'Dry, with fine bubbles and lively acidity.',
 'Clean, crisp and long.',
 '6–8 °C, in a narrow glass',
 'Ages well for 3–5 years.',
 ARRAY['Oysters and seafood', 'Appetizers for celebrations', 'Fried fish']),
((SELECT id FROM wines WHERE name = 'Cellar Master Merlot'), 'en', NULL, 'Dry red', NULL,
 'Plum, blackcurrant and cocoa notes; soft tannins, good for longer ageing.',
 'Cellar Master Merlot is the wine the cellar master chose as the best for longer ageing. It is soft and round, yet has enough structure to mature for years.',
 'Plum, blackcurrant and cocoa.',
 'Round and juicy, with soft tannins.',
 'Medium length, chocolatey.',
 '16–18 °C',
 'Matures for 6–8 years from the vintage.',
 ARRAY['Roast pork', 'Pasta with meat sauce', 'Semi-hard cheeses'])
ON CONFLICT (wine_id, locale) DO NOTHING;

INSERT INTO tasting_translations (tasting_id, locale, name, badge, description)
VALUES
((SELECT id FROM tastings WHERE name = 'Degustacja klasyczna'), 'en', 'Classic tasting', 'To start',
 'Three wines from the current vintages, served with bread and local cheeses.'),
((SELECT id FROM tastings WHERE name = 'Degustacja Sepremento'), 'en', 'Sepremento tasting', 'Flagship',
 'A vertical tasting of the estate''s flagship wine with a short walk among the vines.'),
((SELECT id FROM tastings WHERE name = 'Kolacja w winnicy'), 'en', 'Dinner at the vineyard', NULL,
 'Dinner at a long table, where every course is paired with a wine from our cellar.')
ON CONFLICT (tasting_id, locale) DO NOTHING;
