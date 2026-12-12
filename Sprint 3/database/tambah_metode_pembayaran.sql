USE nexus_time;

ALTER TABLE orders
  ADD COLUMN payment_method ENUM('transfer','qris','ewallet','cod') NOT NULL DEFAULT 'transfer'
  AFTER total;
