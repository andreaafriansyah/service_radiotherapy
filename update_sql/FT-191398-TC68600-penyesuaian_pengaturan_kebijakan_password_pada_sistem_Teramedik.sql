-- add table password history by man - sentra
CREATE TABLE password_history (
    id SERIAL PRIMARY KEY,
    pid INT NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pid) REFERENCES person(pid) ON DELETE CASCADE
);

-- insert data sebelum nya ke table password_history
INSERT INTO password_history (pid, password, created_at)
SELECT 
    pid, 
    password, 
    COALESCE(change_time_pass, create_time)
FROM web_users;

-- insert config nya
INSERT INTO 
  configs_rs
(
  confname,
  data,
  description,
  data_type,
  is_editable,
  cgid,
  is_show,
  tipe_config
)
VALUES (
  'setting_expired_pass',
  '6',
  'setting_expired_pass',
  'varchar',
  true,
  4,
  true,
  null
);

