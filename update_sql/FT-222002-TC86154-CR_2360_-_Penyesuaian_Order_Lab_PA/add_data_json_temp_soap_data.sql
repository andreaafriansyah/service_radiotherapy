-- FT-222002-TC86154-CR_2360_-_Penyesuaian_Order_Lab_PA[AI] START
ALTER TABLE temp_soap_data ADD COLUMN IF NOT EXISTS data_json jsonb;
-- FT-222002-TC86154-CR_2360_-_Penyesuaian_Order_Lab_PA[AI] END
