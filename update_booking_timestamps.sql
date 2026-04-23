-- ============================================
-- Update Script: Add checked_in_at and checked_out_at columns to bookings table
-- Run this script to add the timestamp columns to an existing database
-- ============================================

-- Add checked_in_at column if it doesn't exist
ALTER TABLE bookings 
ADD COLUMN checked_in_at TIMESTAMP NULL AFTER updated_at;

-- Add checked_out_at column if it doesn't exist
ALTER TABLE bookings 
ADD COLUMN checked_out_at TIMESTAMP NULL AFTER checked_in_at;

-- Create indexes for better performance on timestamp queries
CREATE INDEX idx_bookings_checkin ON bookings(checked_in_at);
CREATE INDEX idx_bookings_checkout ON bookings(checked_out_at);

SELECT 'Booking timestamp columns added successfully!' AS Status;

