-- Casa Terra: per-room pricing migration
-- Run this only if you prefer to update the database manually.
-- The updated PHP project also performs this migration automatically.

ALTER TABLE rooms
  ADD COLUMN room_price DECIMAL(10,2) NULL AFTER room_type_id;

UPDATE rooms r
JOIN room_types rt ON rt.room_type_id = r.room_type_id
SET r.room_price = rt.room_price
WHERE r.room_price IS NULL;

ALTER TABLE rooms
  MODIFY room_price DECIMAL(10,2) NOT NULL;

ALTER TABLE bookings
  ADD COLUMN booked_room_price DECIMAL(10,2) NULL AFTER room_id;

UPDATE bookings b
JOIN rooms r ON r.room_id = b.room_id
SET b.booked_room_price = r.room_price
WHERE b.booked_room_price IS NULL;
