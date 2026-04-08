ALTER TABLE perjanjian
ADD COLUMN is_rujuk BOOLEAN default(false);

ALTER TABLE perjanjian_for_backup
ADD COLUMN is_rujuk BOOLEAN default(false);

ALTER TABLE regpatient
ADD COLUMN is_rujuk BOOLEAN default(false);