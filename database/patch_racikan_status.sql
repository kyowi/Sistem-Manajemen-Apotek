ALTER TABLE racikan MODIFY COLUMN status ENUM('queue','compounding','ready','completed') DEFAULT 'queue';
