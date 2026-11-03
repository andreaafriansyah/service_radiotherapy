-- =====================================================================
-- Adopsi mapping terminologi GIZI & DIET dari FT-216867-Satu_Sehat_-_Bridging_Smart_claim
-- Prasyarat use case SATUSEHAT NutritionOrder (oralDiet.type, nutrient, food-type).
--
-- Isi:
--   1. satusehat_food_type_mapping      -> ValueSet/food-type      (SNOMED CT)
--   2. satusehat_diet_type_mapping      -> ValueSet/diet-type      (SNOMED CT)
--   3. satusehat_nutrient_code_mapping  -> ValueSet/nutrient-code  (SNOMED CT)
--   4. mst_paket_item / mst_menu_item   -> normalisasi mst_menu.paket_item (serialize)
--   5. satusehat_paket_item_map         -> nama item paket  -> food_type + nutrient_code
--   6. satusehat_diet_map               -> mst_diet.mdid    -> diet_type
--
-- CATATAN PENTING:
--   * CREATE TABLE/INDEX sudah IF NOT EXISTS -> aman dijalankan ulang.
--   * INSERT seed SNOMED TIDAK punya guard ON CONFLICT (mengikuti sumber FT-216867).
--     JANGAN jalankan file ini dua kali, dan JANGAN jalankan bersamaan dengan
--     update_sql FT-216867 di database yang sama -> seed akan terduplikasi.
--   * Setelah SQL ini dijalankan, isi master item lewat menu:
--     Konsul Gizi > Setup > Migrasi Paket Item Menu
-- =====================================================================

CREATE TABLE IF NOT EXISTS satusehat_food_type_mapping (
    id SERIAL PRIMARY KEY,

    local_name VARCHAR(255) NOT NULL,
    local_category VARCHAR(100),

    fhir_valueset_url VARCHAR(255) NOT NULL DEFAULT 'http://hl7.org/fhir/ValueSet/food-type',
    coding_system VARCHAR(255) NOT NULL DEFAULT 'http://snomed.info/sct',
    code VARCHAR(50) NOT NULL,
    display VARCHAR(255) NOT NULL,

    description TEXT,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,

    create_id INTEGER,
    create_time TIMESTAMP WITHOUT TIME ZONE NOT NULL DEFAULT NOW(),
    modify_id INTEGER,
    modify_time TIMESTAMP WITHOUT TIME ZONE NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_satusehat_food_type_mapping_local_name
ON satusehat_food_type_mapping (LOWER(local_name));

CREATE INDEX IF NOT EXISTS idx_satusehat_food_type_mapping_category
ON satusehat_food_type_mapping (local_category);

CREATE INDEX IF NOT EXISTS idx_satusehat_food_type_mapping_code
ON satusehat_food_type_mapping (code);

CREATE INDEX IF NOT EXISTS idx_satusehat_food_type_mapping_active
ON satusehat_food_type_mapping (is_active);

INSERT INTO satusehat_food_type_mapping
(local_name, local_category, code, display, description)
VALUES
('Susu sapi', 'susu dan produk susu', '3718001', 'Cow''s milk', 'Susu sapi'),
('Insulin bovine', 'produk hewani', '4700006', 'Bovine insulin', 'Insulin dari bovine/sapi'),
('Tulang ikan', 'ikan dan seafood', '7661006', 'Fish bone', 'Tulang ikan'),
('Protein kedelai', 'protein nabati', '7791007', 'Soy protein', 'Protein kedelai'),
('Agar-agar', 'bahan makanan', '10249006', 'Agar', 'Agar-agar'),
('Protein susu', 'susu dan produk susu', '10827009', 'Milk protein', 'Protein susu'),
('Kacang', 'kacang dan biji', '13577000', 'Nut', 'Kacang umum'),
('Ikan olahan', 'ikan dan seafood', '14263006', 'Prepared fish', 'Ikan siap makan/olahan'),
('Sayuran', 'sayuran', '22836000', 'Vegetable', 'Sayuran umum'),
('Sereal', 'sereal dan karbohidrat', '23182003', 'Cereal', 'Sereal umum'),
('Rempah / bumbu', 'bumbu', '24515005', 'Spice', 'Rempah atau bumbu'),
('Susu skim', 'susu dan produk susu', '25743006', 'Skimmed milk', 'Susu skim / rendah lemak'),
('Daging putih', 'daging', '28230009', 'White meat', 'Daging putih'),
('Daging', 'daging', '28647000', 'Meat', 'Daging umum'),
('Minyak kelapa', 'minyak', '28942008', 'Coconut oil', 'Minyak kelapa'),
('Partikel makanan', 'makanan umum', '39102003', 'Food particle', 'Partikel makanan'),
('Minyak zaitun', 'minyak', '41834005', 'Olive oil', 'Minyak zaitun'),
('Aditif pakan hewan', 'pakan hewan', '43708003', 'Animal feed additive', 'Aditif pakan hewan'),
('Makanan laut', 'ikan dan seafood', '44027008', 'Seafood', 'Seafood / makanan laut'),
('Asam dokosaheksaenoat', 'lemak dan minyak', '44632005', '4,7,10,13,16,19-Docosahexaenoic acid', 'DHA / asam lemak'),
('Susu cokelat', 'susu dan produk susu', '46329000', 'Chocolate milk', 'Susu cokelat'),
('Kompleks protein kedelai-besi', 'protein nabati', '50479000', 'Soya protein-iron complex', 'Kompleks protein kedelai dan zat besi'),
('Kasein', 'susu dan produk susu', '50593009', 'Casein', 'Kasein'),
('Mustard', 'bumbu', '51905005', 'Mustard', 'Mustard'),
('Kolostrum / susu pertama', 'susu dan produk susu', '53875002', 'First milk', 'Susu pertama / kolostrum'),
('Minyak safflower', 'minyak', '54041009', 'Safflower oil', 'Minyak safflower'),
('Buah beri', 'buah', '63045006', 'Berry', 'Berry'),
('Tepung', 'sereal dan karbohidrat', '63766005', 'Flour', 'Tepung'),
('Beras / nasi', 'sereal dan karbohidrat', '67324005', 'Rice', 'Beras atau nasi'),
('Susu', 'susu dan produk susu', '70813002', 'Milk', 'Susu umum'),
('Buah', 'buah', '72511004', 'Fruit', 'Buah umum'),
('Pati makanan', 'sereal dan karbohidrat', '74242007', 'Food starch', 'Pati makanan'),
('Hormon pertumbuhan bovine', 'produk hewani', '75476008', 'Bovine growth hormone', 'Hormon pertumbuhan bovine'),
('Tulang unggas', 'daging', '77722008', 'Poultry bone', 'Tulang unggas'),
('Mustard hitam', 'bumbu', '80743002', 'Mustard black', 'Mustard hitam'),
('Minyak biji kapas', 'minyak', '82450006', 'Cottonseed oil', 'Minyak biji kapas'),
('Pakan hewan', 'pakan hewan', '82566005', 'Animal feed', 'Pakan hewan'),
('Hormon pertumbuhan bovine rekombinan', 'produk hewani', '83235009', 'Bovine growth hormone recombinant', 'Hormon pertumbuhan bovine rekombinan'),
('Susu kambing', 'susu dan produk susu', '83595008', 'Goat''s milk', 'Susu kambing'),
('Tepung pati', 'sereal dan karbohidrat', '85668006', 'Starch powder', 'Tepung pati'),
('Minyak wijen', 'minyak', '89707004', 'Sesame oil', 'Minyak wijen'),
('Gluten', 'sereal dan karbohidrat', '89811004', 'Gluten', 'Gluten'),
('Mustard putih', 'bumbu', '90677004', 'Mustard white', 'Mustard putih'),
('Cochineal', 'pewarna makanan', '91606004', 'Cochineal', 'Pewarna cochineal'),
('Sometribove', 'produk hewani', '96364008', 'Sometribove', 'Sometribove'),
('Buah citrus / jeruk', 'buah', '102259006', 'Citrus fruit', 'Buah citrus seperti jeruk/lemon'),
('Selai kacang', 'kacang dan biji', '102260001', 'Peanut butter', 'Peanut butter / selai kacang'),
('Stroberi', 'buah', '102261002', 'Strawberries', 'Stroberi'),
('Cokelat', 'makanan manis', '102262009', 'Chocolate', 'Cokelat'),
('Telur', 'protein hewani', '102263004', 'Eggs (edible)', 'Telur konsumsi'),
('Keju', 'susu dan produk susu', '102264005', 'Cheese', 'Keju'),
('Stimulan pertumbuhan', 'produk hewani', '102270004', 'Growth stimulant', 'Stimulan pertumbuhan'),
('Efrotomycin', 'produk hewani', '102271000', 'Efrotomycin', 'Efrotomycin'),
('Laktalbumin', 'susu dan produk susu', '102697003', 'Lactalbumin', 'Lactalbumin'),
('Alpha-laktalbumin', 'susu dan produk susu', '102698008', 'alpha-Lactalbumin', 'Alpha-lactalbumin'),
('Beta-laktalbumin', 'susu dan produk susu', '102699000', 'beta-Lactalbumin', 'Beta-lactalbumin'),

('Bombay mix', 'makanan ringan', '226017009', 'Bombay mix', 'Makanan ringan Bombay mix'),
('Kembang kol keju', 'sayuran', '226021002', 'Cauliflower cheese', 'Kembang kol dengan keju'),
('Pastry keju', 'roti kue dan pastry', '226022009', 'Cheese pastry', 'Pastry keju'),
('Cheesecake', 'roti kue dan pastry', '226023004', 'Cheesecake', 'Cheesecake / kue keju'),
('Biskuit digestive cokelat', 'biskuit dan cracker', '226024005', 'Chocolate digestive biscuit', 'Biskuit digestive cokelat'),
('Lasagna', 'makanan olahan', '226037008', 'Lasagne', 'Lasagna'),
('Mint', 'bumbu', '226041007', 'Mint', 'Daun mint'),
('Biskuit digestive polos', 'biskuit dan cracker', '226046002', 'Plain digestive biscuit', 'Biskuit digestive polos'),
('Asam jawa', 'bumbu', '226061001', 'Tamarind', 'Tamarind / asam jawa'),
('Trail mix', 'kacang dan biji', '226062008', 'Trail mix', 'Campuran kacang dan buah kering'),
('Lemak makanan', 'lemak dan minyak', '226358006', 'Fat - dietary', 'Lemak dietary'),
('Minyak ikan', 'lemak dan minyak', '226359003', 'Fish oil', 'Minyak ikan'),
('Asam eikosapentaenoat', 'lemak dan minyak', '226367006', 'Eicosapentaenoic acid', 'EPA / asam lemak'),
('DHA', 'lemak dan minyak', '226368001', 'DHA - Docosahexaenoic acid', 'DHA / docosahexaenoic acid'),

('Jus apel', 'minuman dan jus', '226491003', 'Apple juice', 'Jus apel'),
('Jus anggur', 'minuman dan jus', '226492005', 'Grape juice', 'Jus anggur'),
('Jus grapefruit', 'minuman dan jus', '226493000', 'Grapefruit juice', 'Jus grapefruit'),
('Jus lemon', 'minuman dan jus', '226495007', 'Lemon juice', 'Jus lemon'),
('Jus jeruk', 'minuman dan jus', '226496008', 'Orange juice', 'Jus jeruk'),
('Jus nanas', 'minuman dan jus', '226497004', 'Pineapple juice', 'Jus nanas'),
('Jus tomat', 'minuman dan jus', '226498009', 'Tomato juice', 'Jus tomat'),

('Makanan berpati', 'sereal dan karbohidrat', '226529007', 'Starchy food', 'Makanan berpati'),
('Sereal bayi', 'sereal dan karbohidrat', '226530002', 'Baby cereal', 'Sereal bayi'),
('Rusk', 'biskuit dan cracker', '226531003', 'Rusk', 'Rusk'),
('Rusk berperisa', 'biskuit dan cracker', '226532005', 'Flavored rusk', 'Rusk berperisa'),
('Rusk rendah gula', 'biskuit dan cracker', '226533000', 'Low sugar rusk', 'Rusk rendah gula'),
('Rusk polos', 'biskuit dan cracker', '226534006', 'Plain rusk', 'Rusk polos'),
('Rusk gandum utuh', 'biskuit dan cracker', '226535007', 'Wholemeal rusk', 'Rusk gandum utuh'),
('Sereal bayi berbasis beras', 'sereal dan karbohidrat', '226536008', 'Rice-based baby cereal', 'Sereal bayi berbasis beras'),
('Sereal bayi campuran', 'sereal dan karbohidrat', '226537004', 'Mixed cereal-based baby cereal', 'Sereal bayi berbasis campuran sereal'),
('Sereal bayi berbasis gandum', 'sereal dan karbohidrat', '226538009', 'Wheat-based baby cereal', 'Sereal bayi berbasis gandum'),

('Biskuit dan/atau cracker', 'biskuit dan cracker', '226539001', 'Cookie and/or cracker', 'Biskuit dan/atau cracker'),
('Biskuit cokelat', 'biskuit dan cracker', '226540004', 'Chocolate biscuit', 'Biskuit cokelat'),
('Biskuit cokelat lapis penuh', 'biskuit dan cracker', '226541000', 'Full coated chocolate biscuit', 'Biskuit cokelat lapis penuh'),
('Biskuit cokelat setengah lapis', 'biskuit dan cracker', '226542007', 'Half-coated chocolate biscuit', 'Biskuit cokelat setengah lapis'),
('Cracker', 'biskuit dan cracker', '226543002', 'Cracker', 'Cracker'),
('Cream cracker', 'biskuit dan cracker', '226544008', 'Cream cracker', 'Cream cracker'),
('Cracker gandum utuh', 'biskuit dan cracker', '226546005', 'Wholemeal cracker', 'Cracker gandum utuh'),
('Crispbread', 'biskuit dan cracker', '226547001', 'Crispbread', 'Crispbread'),
('Biskuit digestive', 'biskuit dan cracker', '226548006', 'Digestive biscuit', 'Biskuit digestive'),
('Biskuit jahe', 'biskuit dan cracker', '226549003', 'Gingernut biscuit', 'Biskuit jahe'),
('Biskuit rumahan', 'biskuit dan cracker', '226550003', 'Home-made biscuit', 'Biskuit rumahan'),
('Matzo', 'biskuit dan cracker', '226551004', 'Matzo', 'Matzo'),
('Oatcake', 'biskuit dan cracker', '226552006', 'Oatcake', 'Oatcake'),
('Biskuit sandwich', 'biskuit dan cracker', '226553001', 'Sandwich biscuit', 'Biskuit sandwich'),
('Biskuit agak manis', 'biskuit dan cracker', '226554007', 'Semi-sweet biscuit', 'Biskuit semi manis'),
('Biskuit manis pendek', 'biskuit dan cracker', '226555008', 'Short-sweet biscuit', 'Short-sweet biscuit'),
('Biskuit shortbread', 'biskuit dan cracker', '226556009', 'Shortbread biscuit', 'Shortbread biscuit'),
('Biskuit wafer', 'biskuit dan cracker', '226557000', 'Wafer biscuit', 'Biskuit wafer'),
('Biskuit air', 'biskuit dan cracker', '226558005', 'Water biscuit', 'Water biscuit'),

('Roti', 'roti kue dan pastry', '226559002', 'Bread', 'Roti'),
('Roti cokelat / brown bread', 'roti kue dan pastry', '226560007', 'Brown bread', 'Brown bread'),
('Roti roll cokelat / brown bread roll', 'roti kue dan pastry', '226561006', 'Brown bread roll', 'Brown bread roll'),
('Tepung roti', 'roti kue dan pastry', '226562004', 'Breadcrumbs', 'Breadcrumbs / tepung roti'),
('Chapati', 'roti kue dan pastry', '226563009', 'Chapati', 'Chapati'),
('Chapati putih', 'roti kue dan pastry', '226564003', 'White chapati', 'White chapati'),
('Chapati putih dengan lemak', 'roti kue dan pastry', '226565002', 'White chapati made with fat', 'White chapati made with fat'),
('Chapati putih tanpa lemak', 'roti kue dan pastry', '226566001', 'White chapati made without fat', 'White chapati made without fat'),
('Chapati gandum utuh', 'roti kue dan pastry', '226567005', 'Wholemeal chapati', 'Wholemeal chapati'),
('Chapati gandum utuh dengan lemak', 'roti kue dan pastry', '226568000', 'Wholemeal chapati made with fat', 'Wholemeal chapati made with fat'),
('Chapati gandum utuh tanpa lemak', 'roti kue dan pastry', '226569008', 'Wholemeal chapati made without fat', 'Wholemeal chapati made without fat'),
('Roti kismis', 'roti kue dan pastry', '226570009', 'Currant bread', 'Roti currant/kismis'),
('Roti granary', 'roti kue dan pastry', '226571008', 'Granary bread', 'Granary bread'),
('Roti roll granary', 'roti kue dan pastry', '226572001', 'Granary bread roll', 'Granary bread roll'),
('Roti malt', 'roti kue dan pastry', '226574000', 'Malt bread', 'Roti malt'),
('Roti naan', 'roti kue dan pastry', '226575004', 'Naan bread', 'Roti naan'),
('Papadum', 'roti kue dan pastry', '226576003', 'Papadum', 'Papadum'),
('Papadum goreng', 'roti kue dan pastry', '226577007', 'Fried papadum', 'Papadum goreng'),
('Papadum panggang', 'roti kue dan pastry', '226578002', 'Grilled papadum', 'Papadum panggang'),
('Paratha', 'roti kue dan pastry', '226579005', 'Paratha', 'Paratha'),
('Roti pita', 'roti kue dan pastry', '226580008', 'Pitta bread', 'Pitta bread'),
('Roti pita putih', 'roti kue dan pastry', '226581007', 'White pitta bread', 'White pitta bread'),
('Roti pita gandum utuh', 'roti kue dan pastry', '226582000', 'Wholemeal pitta bread', 'Wholemeal pitta bread'),
('Roti susu', 'roti kue dan pastry', '226583005', 'Milk bread', 'Roti susu'),
('Roti rye', 'roti kue dan pastry', '226584004', 'Rye bread', 'Roti rye'),
('Roti soda', 'roti kue dan pastry', '226585003', 'Soda bread', 'Roti soda'),
('Tortilla', 'roti kue dan pastry', '226587006', 'Tortilla', 'Tortilla'),
('Roti wheatgerm', 'roti kue dan pastry', '226589009', 'Wheatgerm bread', 'Wheatgerm bread'),
('Roti putih', 'roti kue dan pastry', '226590000', 'White bread', 'Roti putih'),
('Roti putih goreng', 'roti kue dan pastry', '226592008', 'Fried white bread', 'Roti putih goreng'),
('Roti putih India Barat', 'roti kue dan pastry', '226593003', 'West Indian white bread', 'West Indian white bread'),
('Roti roll putih', 'roti kue dan pastry', '226595005', 'White bread roll', 'White bread roll'),
('Roti gandum utuh', 'roti kue dan pastry', '226596006', 'Wholemeal bread', 'Wholemeal bread'),
('Roti roll gandum utuh', 'roti kue dan pastry', '226597002', 'Wholemeal bread roll', 'Wholemeal bread roll'),

('Sereal sarapan', 'sereal dan karbohidrat', '226598007', 'Breakfast cereal', 'Sereal sarapan'),
('Bran flakes', 'sereal dan karbohidrat', '226601002', 'Bran flakes', 'Bran flakes'),
('Cornflakes', 'sereal dan karbohidrat', '226604005', 'Cornflakes', 'Cornflakes'),
('Cornflakes kacang renyah', 'sereal dan karbohidrat', '226605006', 'Crunchy nut cornflakes', 'Crunchy nut cornflakes'),
('Muesli', 'sereal dan karbohidrat', '226611009', 'Muesli', 'Muesli'),
('Muesli gaya Swiss', 'sereal dan karbohidrat', '226612002', 'Muesli Swiss style', 'Muesli Swiss style'),
('Muesli dengan tambahan buah', 'sereal dan karbohidrat', '226613007', 'Muesli with extra fruit', 'Muesli with extra fruit'),
('Muesli tanpa gula tambahan', 'sereal dan karbohidrat', '226614001', 'Muesli with no added sugar', 'Muesli with no added sugar'),
('Bran oat dan gandum', 'sereal dan karbohidrat', '226616004', 'Oat and wheat bran', 'Oat and wheat bran'),
('Bubur oat / porridge', 'sereal dan karbohidrat', '226617008', 'Porridge', 'Porridge'),
('Porridge dibuat dengan susu', 'sereal dan karbohidrat', '226618003', 'Porridge made with milk', 'Porridge made with milk'),
('Porridge dibuat dengan susu semi-skim', 'sereal dan karbohidrat', '226619006', 'Porridge made with semi-skimmed milk', 'Porridge made with semi-skimmed milk'),
('Porridge dibuat dengan susu skim', 'sereal dan karbohidrat', '226620000', 'Porridge made with skimmed milk', 'Porridge made with skimmed milk'),
('Porridge dibuat dengan susu full cream', 'sereal dan karbohidrat', '226621001', 'Porridge made with whole milk', 'Porridge made with whole milk'),
('Porridge dibuat dengan air', 'sereal dan karbohidrat', '226622008', 'Porridge made with water', 'Porridge made with water'),

('Kue', 'roti kue dan pastry', '226639005', 'Cake', 'Kue'),
('Roti all bran', 'roti kue dan pastry', '226640007', 'All bran loaf', 'All bran loaf'),
('Kue Battenburg', 'roti kue dan pastry', '226641006', 'Battenburg cake', 'Battenburg cake'),
('Cheesecake Welsh', 'roti kue dan pastry', '226642004', 'Welsh cheesecake', 'Welsh cheesecake'),
('Kue ceri', 'roti kue dan pastry', '226643009', 'Cherry cake', 'Kue ceri'),
('Kue Cina', 'roti kue dan pastry', '226644003', 'Chinese cake', 'Chinese cake'),
('Kue tepung beras ketan Cina', 'roti kue dan pastry', '226645002', 'Chinese glutinous rice flour cake', 'Chinese glutinous rice flour cake'),
('Kue cokelat', 'roti kue dan pastry', '226647005', 'Chocolate cake', 'Kue cokelat'),
('Kue cokelat dengan butter icing', 'roti kue dan pastry', '226648000', 'Chocolate cake with butter icing', 'Chocolate cake with butter icing'),
('Kue kelapa', 'roti kue dan pastry', '226649008', 'Coconut cake', 'Kue kelapa'),
('Kue crispie', 'roti kue dan pastry', '226650008', 'Crispie cake', 'Crispie cake'),
('Kue icing dekoratif', 'roti kue dan pastry', '226651007', 'Fancy iced cake', 'Fancy iced cake'),
('Kue buah', 'roti kue dan pastry', '226652000', 'Fruit cake', 'Kue buah'),
('Kue buah polos', 'roti kue dan pastry', '226653005', 'Plain fruit cake', 'Plain fruit cake'),
('Kue buah kaya', 'roti kue dan pastry', '226654004', 'Rich fruit cake', 'Rich fruit cake'),
('Kue buah dengan icing', 'roti kue dan pastry', '226655003', 'Iced fruit cake', 'Iced fruit cake'),
('Kue buah gandum utuh', 'roti kue dan pastry', '226656002', 'Wholemeal fruit cake', 'Wholemeal fruit cake'),
('Gateau', 'roti kue dan pastry', '226657006', 'Gateau', 'Gateau'),
('Roti jahe / gingerbread', 'roti kue dan pastry', '226658001', 'Gingerbread', 'Gingerbread'),
('Lardy cake', 'roti kue dan pastry', '226659009', 'Lardy cake', 'Lardy cake'),
('Kue Madeira', 'roti kue dan pastry', '226660004', 'Madeira cake', 'Madeira cake'),
('Rock cake', 'roti kue dan pastry', '226661000', 'Rock cake', 'Rock cake'),
('Sevyiann', 'roti kue dan pastry', '226662007', 'Sevyiann', 'Sevyiann'),
('Kue spons', 'roti kue dan pastry', '226663002', 'Sponge cake', 'Sponge cake'),
('Kue spons tanpa lemak', 'roti kue dan pastry', '226664008', 'Fatless sponge cake', 'Fatless sponge cake'),
('Kue spons beku', 'roti kue dan pastry', '226665009', 'Frozen sponge cake', 'Frozen sponge cake'),
('Kue spons isi selai', 'roti kue dan pastry', '226666005', 'Jam-filled sponge cake', 'Jam-filled sponge cake'),
('Kue spons isi krim segar', 'roti kue dan pastry', '226667001', 'Fresh cream-filled sponge cake', 'Fresh cream-filled sponge cake'),
('Kue spons dengan butter icing', 'roti kue dan pastry', '226668006', 'Sponge cake with butter icing', 'Sponge cake with butter icing'),
('Kue spons dari cake mix', 'roti kue dan pastry', '226669003', 'Sponge cake made with cake mix', 'Sponge cake made with cake mix'),
('Swiss roll', 'roti kue dan pastry', '226670002', 'Swiss roll', 'Swiss roll'),
('Swiss roll isi cokelat', 'roti kue dan pastry', '226671003', 'Chocolate filled swiss roll', 'Chocolate filled swiss roll'),
('Swiss roll isi selai', 'roti kue dan pastry', '226672005', 'Jam filled swiss roll', 'Jam filled swiss roll'),
('Swiss roll individual', 'roti kue dan pastry', '226673000', 'Individual swiss roll', 'Individual swiss roll'),
('Welsh cake', 'roti kue dan pastry', '226674006', 'Welsh cake', 'Welsh cake'),
('Kue dan pastry individual', 'roti kue dan pastry', '226675007', 'Individual cakes and pastries', 'Individual cakes and pastries'),
('Pastry Asia', 'roti kue dan pastry', '226676008', 'Asian pastry', 'Asian pastry'),
('Brandy snap', 'roti kue dan pastry', '226677004', 'Brandy snap', 'Brandy snap'),
('Burfi', 'roti kue dan pastry', '226678009', 'Burfi', 'Burfi'),
('Roti Chelsea bun', 'roti kue dan pastry', '226679001', 'Chelsea bun', 'Chelsea bun'),
('Choux bun', 'roti kue dan pastry', '226680003', 'Choux bun', 'Choux bun'),
('Cream horn', 'roti kue dan pastry', '226681004', 'Cream horn', 'Cream horn'),
('Crumpet', 'roti kue dan pastry', '226682006', 'Crumpet', 'Crumpet'),

('Buah kacang dan biji', 'buah kacang dan biji', '227415002', 'Fruit nuts and seeds', 'Buah, kacang, dan biji-bijian'),

('Buah segar', 'buah segar', '227416001', 'Fresh fruit', 'Buah segar'),
('Bilberry', 'buah segar', '227417005', 'Bilberry', 'Bilberry'),
('Blackberry', 'buah segar', '227418000', 'Blackberries', 'Blackberries'),
('Blackcurrant', 'buah segar', '227419008', 'Blackcurrant', 'Blackcurrant'),
('Clementine', 'buah segar', '227420002', 'Clementine', 'Clementine'),
('Cranberry', 'buah segar', '227421003', 'Cranberries', 'Cranberries'),
('Damson', 'buah segar', '227422005', 'Damson', 'Damson'),
('Kurma', 'buah segar', '227423000', 'Dates', 'Dates / kurma'),
('Elderberry', 'buah segar', '227424006', 'Elderberries', 'Elderberries'),
('Buah ara / fig', 'buah segar', '227425007', 'Figs', 'Figs / buah ara'),
('Salad buah segar', 'buah segar', '227426008', 'Fresh fruit salad', 'Salad buah segar'),
('Gooseberry', 'buah segar', '227427004', 'Gooseberries', 'Gooseberries'),
('Greengage', 'buah segar', '227428009', 'Greengage', 'Greengage'),
('Jambu biji', 'buah segar', '227429001', 'Guava', 'Guava / jambu biji'),
('Jeruk nipis', 'buah segar', '227430006', 'Lime', 'Lime / jeruk nipis'),
('Kumquat', 'buah segar', '227431005', 'Kumquat', 'Kumquat'),
('Loganberry', 'buah segar', '227432003', 'Loganberries', 'Loganberries'),
('Leci', 'buah segar', '227433008', 'Lychee', 'Lychee / leci'),
('Mulberry', 'buah segar', '227434002', 'Mulberries', 'Mulberries'),
('Nectarine', 'buah segar', '227435001', 'Nectarine', 'Nectarine'),
('Zaitun', 'buah segar', '227436000', 'Olives', 'Olives / zaitun'),
('Ortanique', 'buah segar', '227437009', 'Ortanique', 'Ortanique'),
('Markisa', 'buah segar', '227438004', 'Passion fruit', 'Passion fruit / markisa'),
('Pepaya', 'buah segar', '227439007', 'Pawpaw', 'Pawpaw / pepaya'),
('Plum', 'buah segar', '227440009', 'Plum - dietary', 'Plum'),
('Delima', 'buah segar', '227441008', 'Pomegranate', 'Pomegranate / delima'),
('Pomelo / jeruk bali', 'buah segar', '227442001', 'Pomelo', 'Pomelo / jeruk bali'),
('Quince', 'buah segar', '227443006', 'Quince', 'Quince'),
('Raspberry', 'buah segar', '227444000', 'Raspberries', 'Raspberries'),
('Redcurrant', 'buah segar', '227445004', 'Redcurrant', 'Redcurrant'),
('Satsuma', 'buah segar', '227446003', 'Satsuma', 'Satsuma'),
('Sharon fruit', 'buah segar', '227447007', 'Sharon fruit', 'Sharon fruit'),
('Whitecurrant', 'buah segar', '227448002', 'Whitecurrant', 'Whitecurrant'),

('Buah kering', 'buah kering', '227449005', 'Dried fruit', 'Buah kering'),
('Pisang kering', 'buah kering', '227450005', 'Dried banana', 'Dried banana'),
('Apel kering', 'buah kering', '227451009', 'Dried apple', 'Dried apple'),
('Aprikot kering', 'buah kering', '227452002', 'Dried apricot', 'Dried apricot'),
('Currants', 'buah kering', '227453007', 'Currants', 'Currants'),
('Kurma kering', 'buah kering', '227454001', 'Dried date', 'Dried date'),
('Buah ara kering', 'buah kering', '227455000', 'Dried fig', 'Dried fig'),
('Campuran buah kering', 'buah kering', '227456004', 'Dried mixed fruit', 'Dried mixed fruit'),
('Kulit buah campur kering', 'buah kering', '227457008', 'Dried mixed peel', 'Dried mixed peel'),
('Persik kering', 'buah kering', '227458003', 'Dried peach', 'Dried peach'),
('Pir kering', 'buah kering', '227459006', 'Dried pear', 'Dried pear'),
('Nanas kering', 'buah kering', '227460001', 'Dried pineapple', 'Dried pineapple'),
('Manisan ceri', 'buah kering', '227461002', 'Glace cherry', 'Glace cherry'),
('Prune', 'buah kering', '227462009', 'Prunes', 'Prunes'),
('Kismis', 'buah kering', '227463004', 'Raisin', 'Raisin / kismis'),
('Sultana', 'buah kering', '227464005', 'Sultanas', 'Sultanas'),

('Buah kaleng', 'buah kaleng', '227465006', 'Canned fruit', 'Buah kaleng'),
('Apel kaleng', 'buah kaleng', '227466007', 'Tinned apple', 'Tinned apple'),
('Aprikot kaleng', 'buah kaleng', '227467003', 'Tinned apricot', 'Tinned apricot'),
('Blackcurrant kaleng', 'buah kaleng', '227468008', 'Tinned blackcurrants', 'Tinned blackcurrants'),
('Ceri kaleng', 'buah kaleng', '227469000', 'Tinned cherries', 'Tinned cherries'),
('Buah ara kaleng', 'buah kaleng', '227470004', 'Tinned figs', 'Tinned figs'),
('Koktail buah kaleng', 'buah kaleng', '227471000', 'Tinned fruit cocktail', 'Tinned fruit cocktail'),
('Gooseberry kaleng', 'buah kaleng', '227472007', 'Tinned gooseberries', 'Tinned gooseberries'),
('Grapefruit kaleng', 'buah kaleng', '227473002', 'Tinned grapefruit', 'Tinned grapefruit'),
('Jambu kaleng', 'buah kaleng', '227474008', 'Tinned guava', 'Tinned guava'),
('Kumquat kaleng', 'buah kaleng', '227475009', 'Tinned kumquat', 'Tinned kumquat'),
('Loganberry kaleng', 'buah kaleng', '227476005', 'Tinned loganberries', 'Tinned loganberries'),
('Leci kaleng', 'buah kaleng', '227477001', 'Tinned lychees', 'Tinned lychees'),
('Jeruk mandarin kaleng', 'buah kaleng', '227478006', 'Tinned mandarin oranges', 'Tinned mandarin oranges'),
('Mangga kaleng', 'buah kaleng', '227479003', 'Tinned mango', 'Tinned mango'),
('Pepaya kaleng', 'buah kaleng', '227480000', 'Tinned paw-paw', 'Tinned paw-paw'),
('Persik kaleng', 'buah kaleng', '227481001', 'Tinned peaches', 'Tinned peaches'),
('Pir kaleng', 'buah kaleng', '227482008', 'Tinned pears', 'Tinned pears'),
('Nanas kaleng', 'buah kaleng', '227483003', 'Tinned pineapple', 'Tinned pineapple'),
('Plum kaleng', 'buah kaleng', '227484009', 'Tinned plums', 'Tinned plums'),
('Prune kaleng', 'buah kaleng', '227485005', 'Tinned prunes', 'Tinned prunes'),
('Raspberry kaleng', 'buah kaleng', '227486006', 'Tinned raspberries', 'Tinned raspberries'),
('Rhubarb kaleng', 'buah kaleng', '227487002', 'Tinned rhubarb', 'Tinned rhubarb'),
('Stroberi kaleng', 'buah kaleng', '227488007', 'Tinned strawberries', 'Tinned strawberries'),
('Isian pie buah kaleng', 'buah kaleng', '227489004', 'Tinned fruit pie filling', 'Tinned fruit pie filling / isian pie buah kaleng');

CREATE TABLE IF NOT EXISTS satusehat_diet_type_mapping (
    id SERIAL PRIMARY KEY,

    local_name VARCHAR(255) NOT NULL,
    local_category VARCHAR(100),

    fhir_valueset_url VARCHAR(255) NOT NULL DEFAULT 'http://hl7.org/fhir/ValueSet/diet-type',
    coding_system VARCHAR(255) NOT NULL DEFAULT 'http://snomed.info/sct',
    code VARCHAR(50) NOT NULL,
    display VARCHAR(255) NOT NULL,

    description TEXT,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,

    create_id INTEGER,
    create_time TIMESTAMP WITHOUT TIME ZONE NOT NULL DEFAULT NOW(),
    modify_id INTEGER,
    modify_time TIMESTAMP WITHOUT TIME ZONE NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_satusehat_diet_type_mapping_local_name
ON satusehat_diet_type_mapping (LOWER(local_name));

CREATE INDEX IF NOT EXISTS idx_satusehat_diet_type_mapping_category
ON satusehat_diet_type_mapping (local_category);

CREATE INDEX IF NOT EXISTS idx_satusehat_diet_type_mapping_code
ON satusehat_diet_type_mapping (code);

CREATE INDEX IF NOT EXISTS idx_satusehat_diet_type_mapping_active
ON satusehat_diet_type_mapping (is_active);

INSERT INTO satusehat_diet_type_mapping
(local_name, local_category, code, display, description)
VALUES
('Pemberian makanan lewat selang dengan spuit', 'pemberian makanan lewat selang', '38903004', 'Tube feeding by syringe method', 'Pemberian makanan lewat tube/selang menggunakan metode syringe/spuit'),

('Pemberian makanan lewat selang dengan pompa Barron', 'pemberian makanan lewat selang', '50712000', 'Tube feeding by Barron pump', 'Pemberian makanan lewat tube/selang menggunakan Barron pump'),

('Pemberian makanan lewat selang dengan metode tetes', 'pemberian makanan lewat selang', '56948003', 'Tube feeding by drip method', 'Pemberian makanan lewat tube/selang menggunakan metode drip/tetes'),

('Pemberian makanan pasien lewat selang', 'pemberian makanan lewat selang', '61420007', 'Tube feeding of patient', 'Pemberian makanan pasien melalui tube/selang'),

('Diet profilaksis', 'diet pencegahan', '182954008', 'Dietary prophylaxis', 'Diet untuk pencegahan/profilaksis'),

('Diet rendah karbohidrat', 'diet rendah karbohidrat', '182955009', 'Low carbohydrate diet - prophylaxis', 'Diet rendah karbohidrat untuk profilaksis'),

('Diet rendah kalori', 'diet rendah kalori', '182956005', 'Low calorie diet - prophylaxis', 'Diet rendah kalori untuk profilaksis'),

('Diet rendah garam', 'diet rendah garam', '182957001', 'Low salt diet - prophylaxis', 'Diet rendah garam untuk profilaksis'),

('Diet tanpa garam', 'diet tanpa garam', '182958006', 'Salt free diet - prophylaxis', 'Diet tanpa garam untuk profilaksis'),

('Diet rendah protein', 'diet rendah protein', '182959003', 'Low protein diet - prophylaxis', 'Diet rendah protein untuk profilaksis'),

('Diet lemak tak jenuh', 'diet lemak', '182960008', 'Unsaturated fat diet - prophylaxis', 'Diet dengan lemak tidak jenuh untuk profilaksis'),

('Pemberian makanan enteral lewat selang', 'pemberian makanan enteral', '183028005', 'Enteral tube feeding', 'Pemberian nutrisi enteral melalui tube/selang'),

('Pemberian diet khusus', 'diet khusus', '223456000', 'Provision of a special diet', 'Pemberian diet khusus'),

('Pemberian makanan melalui PEG', 'pemberian makanan enteral', '225373002', 'PEG - Percutaneous endoscopic gastrostomy feeding', 'Pemberian makanan melalui Percutaneous Endoscopic Gastrostomy'),

('Pemberian makanan melalui jejunostomi', 'pemberian makanan enteral', '225374008', 'Jejunostomy feeding', 'Pemberian makanan melalui jejunostomi'),

('Pemberian makanan enteral lewat selang', 'pemberian makanan enteral', '229912004', 'Enteral tube feeding', 'Pemberian makanan enteral melalui tube/selang'),

('Pemberian makanan melalui selang oral', 'pemberian makanan lewat selang', '229913009', 'Oral tube feeding', 'Pemberian makanan melalui oral tube'),

('Pemberian makanan melalui NGT', 'pemberian makanan lewat selang', '229914003', 'Nasogastric tube feeding', 'Pemberian makanan melalui nasogastric tube/NGT'),

('Pemberian makanan nasoduodenal', 'pemberian makanan lewat selang', '229915002', 'Nasoduodenal feeding', 'Pemberian makanan melalui nasoduodenal tube'),

('Pemberian makanan melalui esofagostomi', 'pemberian makanan lewat selang', '229916001', 'Esophagostomy feeding', 'Pemberian makanan melalui esophagostomy'),

('Pemberian makanan melalui gastrostomi', 'pemberian makanan lewat selang', '229917005', 'Gastrostomy feeding', 'Pemberian makanan melalui gastrostomy'),

('Terapi diet untuk penyakit/gangguan', 'diet terapi', '284071006', 'Dietary treatment for disorder', 'Terapi diet untuk suatu penyakit atau gangguan'),

('Pemberian makanan melalui balloon gastrostomy', 'pemberian makanan lewat selang', '289133003', 'Balloon gastrostomy feeding', 'Pemberian makanan melalui balloon gastrostomy'),

('Pemberian makanan nasojejunal', 'pemberian makanan lewat selang', '310244003', 'Nasojejunal feeding', 'Pemberian makanan melalui nasojejunal tube'),

('Asupan diet yang diresepkan', 'diet resep', '361231003', 'Prescribed dietary intake', 'Asupan diet yang diresepkan untuk pasien'),

('Tahapan diet', 'tahapan diet', '386261001', 'Diet staging', 'Tahapan diet'),

('Diet bebas gandum', 'diet bebas gandum', '404919001', 'Wheat-free diet', 'Diet bebas gandum'),

('Diet dinaikkan sesuai toleransi', 'tahapan diet', '422972009', 'Advance diet as tolerated', 'Diet dinaikkan bertahap sesuai toleransi pasien'),

('Diet bebas laktosa', 'diet bebas laktosa', '425458000', 'Lactose-free diet', 'Diet bebas laktosa'),

('Diet DASH untuk hipertensi', 'diet hipertensi', '1151000175103', 'Dietary Approaches to Stop Hypertension diet', 'Dietary Approaches to Stop Hypertension / diet untuk hipertensi');

CREATE TABLE IF NOT EXISTS satusehat_nutrient_code_mapping (
    id SERIAL PRIMARY KEY,

    local_name VARCHAR(255) NOT NULL,
    local_category VARCHAR(100),

    fhir_valueset_url VARCHAR(255) NOT NULL DEFAULT 'http://hl7.org/fhir/ValueSet/nutrient-code',
    coding_system VARCHAR(255) NOT NULL DEFAULT 'http://snomed.info/sct',
    code VARCHAR(50) NOT NULL,
    display VARCHAR(255) NOT NULL,

    description TEXT,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,

    create_id INTEGER,
    create_time TIMESTAMP WITHOUT TIME ZONE NOT NULL DEFAULT NOW(),
    modify_id INTEGER,
    modify_time TIMESTAMP WITHOUT TIME ZONE NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_satusehat_nutrient_code_mapping_local_name
ON satusehat_nutrient_code_mapping (LOWER(local_name));

CREATE INDEX IF NOT EXISTS idx_satusehat_nutrient_code_mapping_category
ON satusehat_nutrient_code_mapping (local_category);

CREATE INDEX IF NOT EXISTS idx_satusehat_nutrient_code_mapping_code
ON satusehat_nutrient_code_mapping (code);

CREATE INDEX IF NOT EXISTS idx_satusehat_nutrient_code_mapping_active
ON satusehat_nutrient_code_mapping (is_active);

INSERT INTO satusehat_nutrient_code_mapping
(local_name, local_category, code, display, description)
VALUES
('Cairan', 'cairan', '33463005', 'Fluid', 'Cairan / fluid'),
('Natrium', 'elektrolit', '39972003', 'Sodium', 'Natrium / sodium'),
('Kalium', 'elektrolit', '88480006', 'Potassium', 'Kalium / potassium'),

('Garam fosfat', 'mineral', '1057009', 'Phosphate salt', 'Garam fosfat'),
('Sakarida', 'karbohidrat', '2331003', 'Saccharide', 'Sakarida / saccharide'),
('Sukrosa', 'karbohidrat', '11320009', 'Sucrose', 'Sukrosa / gula'),
('Disakarida', 'karbohidrat', '15472007', 'Disaccharide', 'Disakarida'),
('Ribosa', 'karbohidrat', '16850006', 'Ribose', 'Ribosa'),
('D-Xylose', 'karbohidrat', '19160003', 'D-xylose', 'D-Xylose'),
('Sorbitol', 'karbohidrat', '19839007', 'Sorbitol', 'Sorbitol'),
('Glukosa-6-fosfat', 'karbohidrat', '10796004', 'Glucose-6-phosphate', 'Glucose-6-phosphate'),
('Glukosa-1-fosfat', 'karbohidrat', '36816009', 'Glucose-1-phosphate', 'Glucose-1-phosphate'),
('Glikogen', 'karbohidrat', '36998008', 'Glycogen', 'Glycogen'),
('Galaktosa', 'karbohidrat', '38182007', 'Galactose', 'Galactose'),
('Pati', 'karbohidrat', '39360003', 'Starch', 'Starch / pati'),
('Maltosa', 'karbohidrat', '43431002', 'Maltose', 'Maltose'),
('Oligosakarida', 'karbohidrat', '46075000', 'Oligosaccharide', 'Oligosaccharide'),
('Laktosa', 'karbohidrat', '47703008', 'Lactose', 'Lactose'),
('Fruktosa', 'karbohidrat', '58202007', 'Fructose', 'Fructose'),

('Karbohidrat kompleks', 'karbohidrat', '226374001', 'Complex carbohydrate', 'Complex carbohydrate'),
('Karbohidrat rafinasi', 'karbohidrat', '226375000', 'Refined carbohydrate', 'Refined carbohydrate'),
('Makanan sumber karbohidrat', 'karbohidrat', '227991002', 'Carbohydrate food', 'Carbohydrate food'),
('Makanan tinggi karbohidrat', 'karbohidrat', '227992009', 'High carbohydrate food', 'High carbohydrate food'),
('Makanan rendah karbohidrat', 'karbohidrat', '227993004', 'Low carbohydrate food', 'Low carbohydrate food'),
('Makanan karbohidrat kompleks', 'karbohidrat', '227994005', 'Complex carbohydrate food', 'Complex carbohydrate food'),
('Makanan karbohidrat rafinasi', 'karbohidrat', '227995006', 'Refined carbohydrate food', 'Refined carbohydrate food'),
('Makanan karbohidrat sederhana', 'karbohidrat', '227996007', 'Simple carbohydrate food', 'Simple carbohydrate food'),

('Protein kedelai', 'protein', '7791007', 'Soy protein', 'Soy protein'),
('Protein dan turunannya', 'protein', '226356005', 'Protein and protein derivatives - dietary', 'Protein dan derivatif protein untuk diet'),
('Kompleks protein kedelai-besi', 'protein', '50479000', 'Soya protein-iron complex', 'Soya protein-iron complex'),

('Lemak', 'lemak', '226358006', 'Fat - dietary', 'Fat dietary'),
('Vitamin larut lemak', 'vitamin', '35733004', 'Fat soluble vitamin', 'Fat soluble vitamin'),
('Vitamin larut air', 'vitamin', '40924008', 'Water soluble vitamin', 'Water soluble vitamin'),

('Biotin', 'vitamin', '8919000', 'Biotin', 'Biotin'),
('Vitamin B2', 'vitamin', '13235001', 'Vitamin B2', 'Vitamin B2'),
('Vitamin D - Kolekalsiferol', 'vitamin', '18414002', 'VITD - Cholecalciferol', 'Vitamin D / cholecalciferol'),
('Vitamin K2', 'vitamin', '22606007', 'Vitamin K>2<', 'Vitamin K2'),
('Kalsiferol', 'vitamin', '23433006', 'Calciferol', 'Calciferol'),
('Vitamin D', 'vitamin', '30178006', 'Vitamin D', 'Vitamin D'),
('Vitamin E - Tokoferol', 'vitamin', '37237003', 'VITE - Tocopherol', 'Vitamin E / tocopherol'),
('Vitamin C - Asam askorbat', 'vitamin', '43706004', 'VITC - Ascorbic acid', 'Vitamin C / ascorbic acid'),
('Vitamin B6', 'vitamin', '430469009', 'Vitamin B6', 'Vitamin B6'),

('Fosfor', 'mineral', '30820000', 'Phosphorus', 'Phosphorus'),
('Selenium', 'mineral', '22038003', 'Se - Selenium', 'Selenium'),
('Yodium', 'mineral', '44588005', 'Iodine', 'Iodine'),
('Iodida', 'mineral', '42146005', 'I - Iodide', 'Iodide'),
('Besi', 'mineral', '3829006', 'Fe - Iron', 'Iron'),
('Seng', 'mineral', '41503000', 'Zinc compound', 'Zinc compound'),
('Oksida seng', 'mineral', '42841002', 'Zinc oxide', 'Zinc oxide'),
('Timah', 'mineral', '12597001', 'Sn - Tin', 'Tin'),
('Nikel', 'mineral', '33396006', 'Ni - Nickel', 'Nickel'),
('Kobalt', 'mineral', '54808007', 'Co - Cobalt', 'Cobalt'),
('Mangan', 'mineral', '11202003', 'Manganese salt', 'Manganese salt'),

('Kalsium fosfat dibasik', 'mineral', '10767000', 'Calcium phosphate dibasic', 'Calcium phosphate dibasic'),
('Kalsium hidrogen fosfat anhidrat', 'mineral', '22362000', 'Calcium hydrogen phosphate anhydrous', 'Calcium hydrogen phosphate anhydrous'),
('Kalsium fosfat tribasik', 'mineral', '23692005', 'Tribasic calcium phosphate', 'Tribasic calcium phosphate'),
('Magnesium fosfat', 'mineral', '31731008', 'Magnesium phosphate', 'Magnesium phosphate'),
('Produk kalsium fosfat', 'mineral', '44044007', 'Calcium phosphate product', 'Calcium phosphate product'),

('Glutamin', 'asam amino', '25761002', 'Gln - Glutamine', 'Glutamine'),
('Serin', 'asam amino', '14125007', 'Serine', 'Serine'),
('Isoleusin', 'asam amino', '14971004', 'Ile - Isoleucine', 'Isoleucine'),
('Glisin', 'asam amino', '15331006', 'Glycine - amino acid', 'Glycine'),
('L-Homosistin', 'asam amino', '26645004', 'L-Homocystine', 'L-Homocystine'),
('L-Tirosin', 'asam amino', '27378009', 'L-Tyrosine', 'L-Tyrosine'),
('Asam L-aspartat', 'asam amino', '44970006', 'L-Aspartic acid', 'L-Aspartic acid'),
('L-Arginin', 'asam amino', '52625008', 'L-Arginine', 'L-Arginine'),
('L-Treonin', 'asam amino', '52736009', 'L-Threonine', 'L-Threonine'),
('L-Triptofan', 'asam amino', '54821000', 'L-Tryptophan', 'L-Tryptophan'),
('Asam amino esensial', 'asam amino', '112000000', 'Essential amino acid', 'Essential amino acid'),

('Pektin', 'serat', '55946005', 'Pectin', 'Pectin'),
('Hemiselulosa', 'serat', '53834009', 'Hemicellulose', 'Hemicellulose'),
('Dekstrin gandum', 'serat', '669361000168106', 'Wheat dextrin', 'Wheat dextrin'),

('Inositol bebas', 'lainnya', '706938001', 'Free inositol', 'Free inositol'),
('Yodium bebas', 'lainnya', '706936002', 'Free iodine', 'Free iodine'),
('Tiamin bebas', 'vitamin', '706929003', 'Free thiamine', 'Free thiamine'),
('Retinol bebas', 'vitamin', '706930008', 'Free retinol', 'Free retinol');


-- =====================================================================
-- Tabel ini menggantikan kolom mst_menu.paket_item (serialize) sebagai
-- sumber kebenaran untuk daftar item per menu. Setelah migrasi:
--   - sub_manage_menu_act_add / sub_manage_menu_act_edit menulis ke sini
--   - semua read site di-refactor pakai helper _load_paket_items()
--   - kolom paket_item tetap di-update double-write untuk safety rollback
--
-- CATATAN: Tabel ini sekarang reference ke mst_paket_item.mpiid
-- (bukan nama string). mst_paket_item harus sudah dibuat dulu.
-- =====================================================================
CREATE TABLE IF NOT EXISTS mst_menu_item (
    mmiid       BIGSERIAL PRIMARY KEY,
    mid         INTEGER     NOT NULL,
    item_idx    INTEGER     NOT NULL,
    mpiid       INTEGER     NOT NULL,
    create_id   INTEGER,
    create_time TIMESTAMP   DEFAULT NOW(),
    CONSTRAINT mst_menu_item_uq UNIQUE (mid, item_idx)
);

CREATE INDEX IF NOT EXISTS idx_mst_menu_item_mid
    ON mst_menu_item (mid);

CREATE INDEX IF NOT EXISTS idx_mst_menu_item_mpiid
    ON mst_menu_item (mpiid);

COMMENT ON TABLE  mst_menu_item             IS 'Item paket per menu — referensi ke mst_paket_item.mpiid';
COMMENT ON COLUMN mst_menu_item.mid         IS 'Ref mst_menu.mid';
COMMENT ON COLUMN mst_menu_item.item_idx    IS 'Urutan item dalam paket (0..N)';
COMMENT ON COLUMN mst_menu_item.mpiid       IS 'Ref mst_paket_item.mpiid (master nama item)';

-- =====================================================================
-- Satu nama_item global = satu mapping. Kalau "NASI KUNING" muncul di N menu,
-- semuanya pakai mapping yang sama (lebih efisien data entry).
-- =====================================================================
CREATE TABLE IF NOT EXISTS satusehat_paket_item_map (
    id               BIGSERIAL PRIMARY KEY,
    nama_item        VARCHAR(255) NOT NULL UNIQUE,
    food_type_id     INTEGER,
    nutrient_code_id INTEGER,
    create_id        INTEGER,
    create_time      TIMESTAMP DEFAULT NOW(),
    modify_id        INTEGER,
    modify_time      TIMESTAMP DEFAULT NOW(),
    CONSTRAINT fk_paket_item_food_type
        FOREIGN KEY (food_type_id)     REFERENCES satusehat_food_type_mapping(id)     ON DELETE SET NULL,
    CONSTRAINT fk_paket_item_nutrient
        FOREIGN KEY (nutrient_code_id) REFERENCES satusehat_nutrient_code_mapping(id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_satusehat_paket_item_map_food
    ON satusehat_paket_item_map (food_type_id);

CREATE INDEX IF NOT EXISTS idx_satusehat_paket_item_map_nutrient
    ON satusehat_paket_item_map (nutrient_code_id);

COMMENT ON TABLE satusehat_paket_item_map  IS 'Mapping nama item paket makanan -> kode SNOMED FHIR (food_type & nutrient_code), dedup global per nama';

-- =====================================================================
-- =====================================================================
CREATE TABLE IF NOT EXISTS satusehat_diet_map (
    id           BIGSERIAL PRIMARY KEY,
    mdid         INTEGER NOT NULL UNIQUE,
    diet_type_id INTEGER,
    create_id    INTEGER,
    create_time  TIMESTAMP DEFAULT NOW(),
    modify_id    INTEGER,
    modify_time  TIMESTAMP DEFAULT NOW(),
    CONSTRAINT fk_diet_map_diet_type
        FOREIGN KEY (diet_type_id) REFERENCES satusehat_diet_type_mapping(id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_satusehat_diet_map_type
    ON satusehat_diet_map (diet_type_id);

COMMENT ON TABLE satusehat_diet_map IS 'Mapping mst_diet.mdid -> kode SNOMED FHIR diet_type Satu Sehat';

-- =====================================================================
-- Source utama Select2 di form add/edit menu. Item bisa di-CRUD lewat
-- menu Setup > Master Item Paket. Initial seed dari distinct nama_item
-- yang sudah ada di mst_menu_item (idempotent via ON CONFLICT).
-- =====================================================================
CREATE TABLE IF NOT EXISTS mst_paket_item (
    mpiid       BIGSERIAL PRIMARY KEY,
    nama_item   VARCHAR(255) NOT NULL UNIQUE,
    kategori    VARCHAR(100),
    is_aktif    BOOLEAN     DEFAULT TRUE,
    create_id   INTEGER,
    create_time TIMESTAMP   DEFAULT NOW(),
    modify_id   INTEGER,
    modify_time TIMESTAMP   DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_mst_paket_item_aktif
    ON mst_paket_item (is_aktif);

CREATE INDEX IF NOT EXISTS idx_mst_paket_item_nama_lower
    ON mst_paket_item (LOWER(nama_item));

COMMENT ON TABLE  mst_paket_item              IS 'Master nama item paket makanan. Dipakai Select2 di form add/edit menu (mst_menu).';
COMMENT ON COLUMN mst_paket_item.nama_item    IS 'Nama item — unique global (NASI KUNING, TEMPE OREK, dst)';
COMMENT ON COLUMN mst_paket_item.kategori     IS 'Kategori opsional (mis. nasi, sayur, lauk)';

-- Master mst_paket_item TIDAK di-seed di SQL.
-- Gunakan menu "Setup > Migrasi Paket Item Menu" untuk auto-isi master:
-- script PHP akan unserialize mst_menu.paket_item, INSERT nama unik ke
-- mst_paket_item (skip kalau sudah ada), lalu INSERT mst_menu_item