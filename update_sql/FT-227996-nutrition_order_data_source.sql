-- =====================================================================
-- FT-227996 - Penyediaan data NutritionOrder untuk aplikasi pengirim
--
-- Scope V5:
--   1. Mapping mst_bentuk_makanan -> oralDiet.texture.modifier,
--      oralDiet.texture.foodType, dan oralDiet.fluidConsistencyType
--   2. Input NutritionOrder.excludeFoodModifier pada order diet pasien
--
-- File ini hanya menyiapkan master, mapping, dan data sumber.
-- Tidak ada proses pengiriman FHIR/SATUSEHAT di V5.
-- =====================================================================

CREATE TABLE IF NOT EXISTS satusehat_texture_modifier_mapping (
    id                  SERIAL PRIMARY KEY,
    fhir_valueset_url   VARCHAR(255) NOT NULL DEFAULT 'http://hl7.org/fhir/ValueSet/texture-code',
    coding_system       VARCHAR(255) NOT NULL,
    code                VARCHAR(50) NOT NULL,
    display             VARCHAR(255) NOT NULL,
    description         TEXT,
    is_active           BOOLEAN NOT NULL DEFAULT TRUE,
    create_id           INTEGER,
    create_time         TIMESTAMP WITHOUT TIME ZONE NOT NULL DEFAULT NOW(),
    modify_id           INTEGER,
    modify_time         TIMESTAMP WITHOUT TIME ZONE NOT NULL DEFAULT NOW(),
    CONSTRAINT satusehat_texture_modifier_mapping_uq UNIQUE (coding_system, code)
);

INSERT INTO satusehat_texture_modifier_mapping
    (coding_system, code, display, description)
SELECT seed.coding_system, seed.code, seed.display, seed.description
FROM (VALUES
    ('http://snomed.info/sct', '228053002', 'Cut-up food', 'Texture Modifier Codes'),
    ('http://snomed.info/sct', '439091000124107', 'Easy to chew food', 'Texture Modifier Codes'),
    ('http://snomed.info/sct', '228049004', 'Chopped food', 'Texture Modifier Codes'),
    ('http://snomed.info/sct', '441881000124103', 'Ground food', 'Texture Modifier Codes'),
    ('http://snomed.info/sct', '441761000124103', 'Minced food', 'Texture Modifier Codes'),
    ('http://snomed.info/sct', '441751000124100', 'Mashed food', 'Texture Modifier Codes'),
    ('http://snomed.info/sct', '228059003', 'Soft food', 'Makanan lunak'),
    ('http://snomed.info/sct', '441791000124106', 'Strained food', 'Makanan saring'),
    ('http://snomed.info/sct', '228055009', 'Liquidized food', 'Makanan cair'),
    ('http://snomed.info/sct', '228056005', 'Lumpy food', 'Texture Modifier Codes'),
    ('http://snomed.info/sct', '441771000124105', 'Moist food', 'Texture Modifier Codes'),
    ('http://snomed.info/sct', '228057001', 'Semi-solid food', 'Texture Modifier Codes'),
    ('http://snomed.info/sct', '228058006', 'Single texture food', 'Texture Modifier Codes'),
    ('http://snomed.info/sct', '228060008', 'Solid food', 'Makanan biasa')
) AS seed(coding_system, code, display, description)
WHERE NOT EXISTS (
    SELECT 1
    FROM satusehat_texture_modifier_mapping current_data
    WHERE current_data.coding_system = seed.coding_system
      AND current_data.code = seed.code
);

UPDATE satusehat_texture_modifier_mapping
   SET is_active = FALSE,
       modify_time = NOW()
 WHERE coding_system = 'http://terminology.kemkes.go.id/CodeSystem/clinical-term'
   AND code = 'OV000368';

CREATE TABLE IF NOT EXISTS satusehat_texture_food_type_mapping (
    id                  SERIAL PRIMARY KEY,
    fhir_valueset_url   VARCHAR(255) NOT NULL DEFAULT 'http://hl7.org/fhir/ValueSet/modified-foodtype',
    coding_system       VARCHAR(255) NOT NULL DEFAULT 'http://snomed.info/sct',
    code                VARCHAR(50) NOT NULL,
    display             VARCHAR(255) NOT NULL,
    is_active           BOOLEAN NOT NULL DEFAULT TRUE,
    create_id           INTEGER,
    create_time         TIMESTAMP WITHOUT TIME ZONE NOT NULL DEFAULT NOW(),
    modify_id           INTEGER,
    modify_time         TIMESTAMP WITHOUT TIME ZONE NOT NULL DEFAULT NOW(),
    CONSTRAINT satusehat_texture_food_type_mapping_uq UNIQUE (coding_system, code)
);

INSERT INTO satusehat_texture_food_type_mapping (code, display)
SELECT seed.code, seed.display
FROM (VALUES
    ('255620007', 'Foods'),
    ('28647000', 'Meat'),
    ('22836000', 'Vegetables'),
    ('72511004', 'Fruit'),
    ('226760005', 'Dairy foods'),
    ('226887002', 'Dietary Fats and Oils'),
    ('102263004', 'Eggs'),
    ('74242007', 'Food Starch'),
    ('227415002', 'Fruit Nuts and Seeds'),
    ('264331002', 'Grain'),
    ('227518002', 'Sauce seasonings and soups'),
    ('44027008', 'Seafood'),
    ('226529007', 'Starchy food'),
    ('227210005', 'Vegetables plus herbs and spices')
) AS seed(code, display)
WHERE NOT EXISTS (
    SELECT 1
      FROM satusehat_texture_food_type_mapping current_data
     WHERE current_data.coding_system = 'http://snomed.info/sct'
       AND current_data.code = seed.code
);

CREATE TABLE IF NOT EXISTS satusehat_fluid_consistency_mapping (
    id                  SERIAL PRIMARY KEY,
    fhir_valueset_url   VARCHAR(255) NOT NULL DEFAULT 'http://hl7.org/fhir/ValueSet/consistency-type',
    coding_system       VARCHAR(255) NOT NULL DEFAULT 'http://snomed.info/sct',
    code                VARCHAR(50) NOT NULL,
    display             VARCHAR(255) NOT NULL,
    is_active           BOOLEAN NOT NULL DEFAULT TRUE,
    create_id           INTEGER,
    create_time         TIMESTAMP WITHOUT TIME ZONE NOT NULL DEFAULT NOW(),
    modify_id           INTEGER,
    modify_time         TIMESTAMP WITHOUT TIME ZONE NOT NULL DEFAULT NOW(),
    CONSTRAINT satusehat_fluid_consistency_mapping_uq UNIQUE (coding_system, code)
);

INSERT INTO satusehat_fluid_consistency_mapping (code, display)
SELECT seed.code, seed.display
FROM (VALUES
    ('439031000124108', 'honey thick liquid'),
    ('439021000124105', 'nectar thick liquid'),
    ('439041000124103', 'spoon thick liquid'),
    ('439081000124109', 'thin liquid')
) AS seed(code, display)
WHERE NOT EXISTS (
    SELECT 1
      FROM satusehat_fluid_consistency_mapping current_data
     WHERE current_data.coding_system = 'http://snomed.info/sct'
       AND current_data.code = seed.code
);

CREATE TABLE IF NOT EXISTS satusehat_bentuk_makanan_map (
    id                  SERIAL PRIMARY KEY,
    mbmid               INTEGER NOT NULL UNIQUE,
    texture_modifier_id INTEGER,
    texture_food_type_id INTEGER,
    fluid_consistency_id INTEGER,
    create_id           INTEGER,
    create_time         TIMESTAMP WITHOUT TIME ZONE NOT NULL DEFAULT NOW(),
    modify_id           INTEGER,
    modify_time         TIMESTAMP WITHOUT TIME ZONE NOT NULL DEFAULT NOW(),
    CONSTRAINT satusehat_bentuk_makanan_map_texture_fk
        FOREIGN KEY (texture_modifier_id) REFERENCES satusehat_texture_modifier_mapping(id) ON DELETE SET NULL,
    CONSTRAINT satusehat_bentuk_makanan_map_food_type_fk
        FOREIGN KEY (texture_food_type_id) REFERENCES satusehat_texture_food_type_mapping(id) ON DELETE SET NULL,
    CONSTRAINT satusehat_bentuk_makanan_map_fluid_fk
        FOREIGN KEY (fluid_consistency_id) REFERENCES satusehat_fluid_consistency_mapping(id) ON DELETE SET NULL
);

ALTER TABLE satusehat_bentuk_makanan_map
    ADD COLUMN IF NOT EXISTS texture_food_type_id INTEGER REFERENCES satusehat_texture_food_type_mapping(id) ON DELETE SET NULL;
ALTER TABLE satusehat_bentuk_makanan_map
    ADD COLUMN IF NOT EXISTS fluid_consistency_id INTEGER REFERENCES satusehat_fluid_consistency_mapping(id) ON DELETE SET NULL;

CREATE INDEX IF NOT EXISTS idx_satusehat_bentuk_makanan_map_texture
    ON satusehat_bentuk_makanan_map(texture_modifier_id);
CREATE INDEX IF NOT EXISTS idx_satusehat_bentuk_makanan_map_food_type
    ON satusehat_bentuk_makanan_map(texture_food_type_id);
CREATE INDEX IF NOT EXISTS idx_satusehat_bentuk_makanan_map_fluid
    ON satusehat_bentuk_makanan_map(fluid_consistency_id);

-- NutritionOrder.excludeFoodModifier adalah CodeableConcept 0..*.
-- Master berikut berisi subset awal kode SNOMED CT aktif yang merupakan
-- turunan Food (substance) pada ValueSet Food Type Codes.
CREATE TABLE IF NOT EXISTS satusehat_exclude_food_modifier_mapping (
    id                  SERIAL PRIMARY KEY,
    fhir_valueset_url   VARCHAR(255) NOT NULL DEFAULT 'http://hl7.org/fhir/ValueSet/food-type',
    coding_system       VARCHAR(255) NOT NULL DEFAULT 'http://snomed.info/sct',
    code                VARCHAR(50) NOT NULL,
    display             VARCHAR(255) NOT NULL,
    description         TEXT,
    is_active           BOOLEAN NOT NULL DEFAULT TRUE,
    create_id           INTEGER,
    create_time         TIMESTAMP WITHOUT TIME ZONE NOT NULL DEFAULT NOW(),
    modify_id           INTEGER,
    modify_time         TIMESTAMP WITHOUT TIME ZONE NOT NULL DEFAULT NOW(),
    CONSTRAINT satusehat_exclude_food_modifier_mapping_uq UNIQUE (coding_system, code)
);

INSERT INTO satusehat_exclude_food_modifier_mapping
    (code, display, description)
SELECT seed.code, seed.display, 'NutritionOrder.excludeFoodModifier'
FROM (VALUES
    ('3718001',   'Cow''s milk'),
    ('7791007',   'Soy protein'),
    ('13577000',  'Nut'),
    ('28647000',  'Meat'),
    ('44027008',  'Seafood'),
    ('70813002',  'Milk'),
    ('89811004',  'Gluten'),
    ('102263004', 'Eggs (edible)'),
    ('226915003', 'Red meat'),
    ('227146005', 'Shellfish')
) AS seed(code, display)
WHERE NOT EXISTS (
    SELECT 1
      FROM satusehat_exclude_food_modifier_mapping current_data
     WHERE current_data.coding_system = 'http://snomed.info/sct'
       AND current_data.code = seed.code
);

-- Kategori makanan generik yang sudah tersedia untuk texture.foodType juga
-- merupakan anggota Food Type Codes dan dapat dipilih sebagai pengecualian.
INSERT INTO satusehat_exclude_food_modifier_mapping
    (coding_system, code, display, description)
SELECT food_type.coding_system,
       food_type.code,
       food_type.display,
       'NutritionOrder.excludeFoodModifier'
  FROM satusehat_texture_food_type_mapping food_type
 WHERE food_type.is_active = TRUE
   AND NOT EXISTS (
       SELECT 1
         FROM satusehat_exclude_food_modifier_mapping current_data
        WHERE current_data.coding_system = food_type.coding_system
          AND current_data.code = food_type.code
   );

CREATE TABLE IF NOT EXISTS makanan_exclude_food_modifier (
    id                       SERIAL PRIMARY KEY,
    idmak                    INTEGER NOT NULL,
    exclude_food_modifier_id INTEGER NOT NULL,
    create_id                INTEGER,
    create_time              TIMESTAMP WITHOUT TIME ZONE NOT NULL DEFAULT NOW(),
    modify_id                INTEGER,
    modify_time              TIMESTAMP WITHOUT TIME ZONE NOT NULL DEFAULT NOW(),
    CONSTRAINT makanan_exclude_food_modifier_uq UNIQUE (idmak, exclude_food_modifier_id),
    CONSTRAINT makanan_exclude_food_modifier_makanan_fk
        FOREIGN KEY (idmak) REFERENCES makanan(idmak) ON DELETE CASCADE,
    CONSTRAINT makanan_exclude_food_modifier_mapping_fk
        FOREIGN KEY (exclude_food_modifier_id)
        REFERENCES satusehat_exclude_food_modifier_mapping(id) ON DELETE RESTRICT
);

CREATE INDEX IF NOT EXISTS idx_makanan_exclude_food_modifier_idmak
    ON makanan_exclude_food_modifier(idmak);
CREATE INDEX IF NOT EXISTS idx_makanan_exclude_food_modifier_mapping
    ON makanan_exclude_food_modifier(exclude_food_modifier_id);

COMMENT ON TABLE satusehat_bentuk_makanan_map IS
    'Mapping bentuk makanan lokal ke oralDiet.texture.modifier, texture.foodType, dan fluidConsistencyType; mbmid tidak memakai FK karena key tabel legacy bukan unique key.';
COMMENT ON TABLE satusehat_exclude_food_modifier_mapping IS
    'Subset Food Type Codes SNOMED CT untuk NutritionOrder.excludeFoodModifier.';
COMMENT ON TABLE makanan_exclude_food_modifier IS
    'Data excludeFoodModifier 0..* untuk setiap order makanan.';